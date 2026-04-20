<?php
require_once 'config/database.php';

class TrialBalance {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    // Calculate trial balance as of a specific date
    public function calculate($as_of_date) {
        $query = "SELECT 
                    a.account_number,
                    a.account_name,
                    a.account_type,
                    COALESCE(SUM(l.debit_amount), 0) AS total_debits,
                    COALESCE(SUM(l.credit_amount), 0) AS total_credits
                  FROM accounts a
                  LEFT JOIN journal_entry_lines l ON a.id = l.account_id
                  LEFT JOIN journal_entries je ON l.entry_id = je.id
                  WHERE je.entry_date <= :as_of_date 
                    AND je.status = 'posted'
                    OR je.status IS NULL
                  GROUP BY a.id, a.account_number, a.account_name, a.account_type
                  ORDER BY a.account_number";
        
        $stmt = $this->conn->prepare($query);
        $as_of_date = $as_of_date ?? date('Y-m-d');
        $stmt->bindParam(':as_of_date', $as_of_date);
        $stmt->execute();
        
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate totals
        $total_debits = 0;
        $total_credits = 0;
        
        foreach($results as &$row) {
            $net = $row['total_debits'] - $row['total_credits'];
            
            // For normal debit accounts, debit balance = net positive
            // For normal credit accounts, credit balance = net negative
            if($row['account_type'] == 'Asset' || $row['account_type'] == 'Expense') {
                if($net > 0) {
                    $row['debit_balance'] = $net;
                    $row['credit_balance'] = 0;
                } else {
                    $row['debit_balance'] = 0;
                    $row['credit_balance'] = abs($net);
                }
            } else {
                if($net < 0) {
                    $row['debit_balance'] = 0;
                    $row['credit_balance'] = abs($net);
                } else {
                    $row['debit_balance'] = $net;
                    $row['credit_balance'] = 0;
                }
            }
            
            $total_debits += $row['debit_balance'];
            $total_credits += $row['credit_balance'];
        }
        
        return [
            'accounts' => $results,
            'total_debits' => $total_debits,
            'total_credits' => $total_credits,
            'is_balanced' => abs($total_debits - $total_credits) < 0.01
        ];
    }
}
?>