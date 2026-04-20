<?php
require_once 'config/database.php';

class JournalEntry {
    private $conn;
    private $table_entries = "journal_entries";
    private $table_lines = "journal_entry_lines";
    
    public $id;
    public $entry_date;
    public $description;
    public $reference_no;
    public $status;
    public $session_id;
    public $lines = [];
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        session_start();
        $this->session_id = session_id();
    }
    
    // Create a new draft
    public function createDraft() {
        $query = "INSERT INTO " . $this->table_entries . " 
                  SET entry_date = :entry_date, 
                      description = :description, 
                      reference_no = :reference_no,
                      status = 'draft',
                      session_id = :session_id";
        
        $stmt = $this->conn->prepare($query);
        
        $this->entry_date = $this->entry_date ?? date('Y-m-d');
        $this->description = $this->description ?? '';
        $this->reference_no = $this->reference_no ?? '';
        
        $stmt->bindParam(':entry_date', $this->entry_date);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':reference_no', $this->reference_no);
        $stmt->bindParam(':session_id', $this->session_id);
        
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }
    
    // Update draft
    public function updateDraft() {
        $query = "UPDATE " . $this->table_entries . " 
                  SET entry_date = :entry_date,
                      description = :description,
                      reference_no = :reference_no,
                      updated_at = NOW()
                  WHERE id = :id AND status = 'draft'";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':entry_date', $this->entry_date);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':reference_no', $this->reference_no);
        $stmt->bindParam(':id', $this->id);
        
        if($stmt->execute()) {
            // Delete existing lines and re-insert
            $this->deleteLines();
            $this->saveLines();
            return true;
        }
        return false;
    }
    
    // Save lines
    private function saveLines() {
        $query = "INSERT INTO " . $this->table_lines . " 
                  (entry_id, account_id, debit_amount, credit_amount, memo) 
                  VALUES (:entry_id, :account_id, :debit, :credit, :memo)";
        
        $stmt = $this->conn->prepare($query);
        
        foreach($this->lines as $line) {
            $stmt->bindParam(':entry_id', $this->id);
            $stmt->bindParam(':account_id', $line['account_id']);
            $stmt->bindParam(':debit', $line['debit']);
            $stmt->bindParam(':credit', $line['credit']);
            $stmt->bindParam(':memo', $line['memo']);
            $stmt->execute();
        }
    }
    
    private function deleteLines() {
        $query = "DELETE FROM " . $this->table_lines . " WHERE entry_id = :entry_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':entry_id', $this->id);
        $stmt->execute();
    }
    
    // Post entry (save permanently)
    public function postEntry() {
        // Check if balanced
        if(!$this->isBalanced()) {
            return ['success' => false, 'message' => 'Entry is not balanced!'];
        }
        
        // Begin transaction
        $this->conn->beginTransaction();
        
        try {
            // Update status to posted
            $query = "UPDATE " . $this->table_entries . " 
                      SET status = 'posted', updated_at = NOW() 
                      WHERE id = :id AND status = 'draft'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $this->id);
            $stmt->execute();
            
            // Post to ledger
            $this->postToLedger();
            
            $this->conn->commit();
            return ['success' => true, 'message' => 'Entry posted successfully!'];
        } catch(Exception $e) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function isBalanced() {
        $total_debits = 0;
        $total_credits = 0;
        
        foreach($this->lines as $line) {
            $total_debits += $line['debit'];
            $total_credits += $line['credit'];
        }
        
        return abs($total_debits - $total_credits) < 0.01;
    }
    
    private function postToLedger() {
        $year = date('Y', strtotime($this->entry_date));
        $month = date('n', strtotime($this->entry_date));
        
        foreach($this->lines as $line) {
            // Check if ledger entry exists
            $check_query = "SELECT id FROM ledger 
                           WHERE account_id = :account_id 
                           AND fiscal_year = :year 
                           AND period = :month";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(':account_id', $line['account_id']);
            $check_stmt->bindParam(':year', $year);
            $check_stmt->bindParam(':month', $month);
            $check_stmt->execute();
            
            if($check_stmt->rowCount() > 0) {
                // Update existing
                $query = "UPDATE ledger SET 
                         total_debits = total_debits + :debit,
                         total_credits = total_credits + :credit
                         WHERE account_id = :account_id 
                         AND fiscal_year = :year 
                         AND period = :month";
            } else {
                // Insert new
                $query = "INSERT INTO ledger 
                         (account_id, fiscal_year, period, opening_balance, total_debits, total_credits)
                         VALUES (:account_id, :year, :month, 0, :debit, :credit)";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':account_id', $line['account_id']);
            $stmt->bindParam(':year', $year);
            $stmt->bindParam(':month', $month);
            $stmt->bindParam(':debit', $line['debit']);
            $stmt->bindParam(':credit', $line['credit']);
            $stmt->execute();
        }
    }
    
    // Load draft by ID
    public function loadDraft($id) {
        // Load entry header
        $query = "SELECT * FROM " . $this->table_entries . " 
                  WHERE id = :id AND status = 'draft' AND session_id = :session_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':session_id', $this->session_id);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->entry_date = $row['entry_date'];
            $this->description = $row['description'];
            $this->reference_no = $row['reference_no'];
            $this->status = $row['status'];
            
            // Load lines
            $line_query = "SELECT l.*, a.account_name, a.account_number 
                          FROM " . $this->table_lines . " l
                          JOIN accounts a ON l.account_id = a.id
                          WHERE l.entry_id = :entry_id";
            $line_stmt = $this->conn->prepare($line_query);
            $line_stmt->bindParam(':entry_id', $id);
            $line_stmt->execute();
            
            $this->lines = $line_stmt->fetchAll(PDO::FETCH_ASSOC);
            return true;
        }
        return false;
    }
    
    // Get all drafts for current session
    public function getDrafts() {
        $query = "SELECT id, entry_date, description, reference_no, 
                  DATE_FORMAT(updated_at, '%Y-%m-%d %H:%i') as last_updated,
                  (SELECT COUNT(*) FROM " . $this->table_lines . " WHERE entry_id = je.id) as line_count
                  FROM " . $this->table_entries . " je
                  WHERE status = 'draft' AND session_id = :session_id
                  ORDER BY updated_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':session_id', $this->session_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Delete draft
    public function deleteDraft($id) {
        $query = "DELETE FROM " . $this->table_entries . " 
                  WHERE id = :id AND status = 'draft' AND session_id = :session_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':session_id', $this->session_id);
        return $stmt->execute();
    }
}
?>