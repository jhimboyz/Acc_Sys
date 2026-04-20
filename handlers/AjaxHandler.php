<?php
require_once 'classes/JournalEntry.php';
require_once 'classes/TrialBalance.php';

class AjaxHandler {
    private $journal;
    private $trialBalance;
    
    public function __construct() {
        $this->journal = new JournalEntry();
        $this->trialBalance = new TrialBalance();
    }
    
    public function handleRequest() {
        header('Content-Type: application/json');
        $action = $_POST['action'] ?? '';
        
        switch($action) {
            case 'save_draft':
                echo json_encode($this->saveDraft());
                break;
            case 'post_entry':
                echo json_encode($this->postEntry());
                break;
            case 'edit_posted_entry':
                echo json_encode($this->editPostedEntry());
                break;
            case 'load_entry':
                echo json_encode($this->loadEntry());
                break;
            case 'delete_draft':
                echo json_encode($this->deleteDraft());
                break;
            case 'get_drafts':
                echo json_encode($this->getDrafts());
                break;
            case 'get_posted_entries':
                echo json_encode($this->getPostedEntries());
                break;
            case 'get_trial_balance':
                echo json_encode($this->getTrialBalance());
                break;
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    }
    
    private function saveDraft() {
        $this->journal->id = $_POST['entry_id'] ?? null;
        $this->journal->entry_date = $_POST['entry_date'];
        $this->journal->description = $_POST['description'];
        $this->journal->reference_no = $_POST['reference_no'];
        $this->journal->lines = $this->extractJournalLines();
        
        if($this->journal->id) {
            $this->journal->updateDraft();
            return ['success' => true, 'message' => 'Draft updated', 'id' => $this->journal->id];
        } else {
            $this->journal->createDraft();
            return ['success' => true, 'message' => 'Draft saved', 'id' => $this->journal->id];
        }
    }
    
    private function extractJournalLines() {
        $lines = [];
        $account_ids = $_POST['account_id'] ?? [];
        $debits = $_POST['debit'] ?? [];
        $credits = $_POST['credit'] ?? [];
        $memos = $_POST['memo'] ?? [];
        
        for($i = 0; $i < count($account_ids); $i++) {
            if(!empty($account_ids[$i]) && ($debits[$i] > 0 || $credits[$i] > 0)) {
                $lines[] = [
                    'account_id' => $account_ids[$i],
                    'debit' => $debits[$i] ?? 0,
                    'credit' => $credits[$i] ?? 0,
                    'memo' => $memos[$i] ?? ''
                ];
            }
        }
        return $lines;
    }
    
    private function postEntry() {
        $this->journal->id = $_POST['entry_id'];
        $this->journal->loadDraft($this->journal->id);
        return $this->journal->postEntry();
    }
    
    private function editPostedEntry() {
        $query = "UPDATE journal_entries SET status = 'draft', updated_at = NOW() WHERE id = :id";
        $db = new Database();
        $conn = $db->getConnection();
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $_POST['entry_id']);
        $stmt->execute();
        return ['success' => true, 'message' => 'Entry can now be edited'];
    }
    
    private function loadEntry() {
        $this->journal->loadDraft($_POST['entry_id']);
        return [
            'success' => true,
            'id' => $this->journal->id,
            'entry_date' => $this->journal->entry_date,
            'description' => $this->journal->description,
            'reference_no' => $this->journal->reference_no,
            'status' => $this->journal->status,
            'lines' => $this->journal->lines
        ];
    }
    
    private function deleteDraft() {
        $this->journal->deleteDraft($_POST['entry_id']);
        return ['success' => true];
    }
    
    private function getDrafts() {
        $drafts = $this->journal->getDrafts();
        return ['success' => true, 'drafts' => $drafts];
    }
    
    private function getPostedEntries() {
        $query = "SELECT id, entry_date, description, reference_no, 
                  DATE_FORMAT(updated_at, '%Y-%m-%d %H:%i') as last_updated,
                  (SELECT COUNT(*) FROM journal_entry_lines WHERE entry_id = je.id) as line_count
                  FROM journal_entries je
                  WHERE status = 'posted'
                  ORDER BY entry_date DESC, id DESC";
        $db = new Database();
        $conn = $db->getConnection();
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return ['success' => true, 'entries' => $entries];
    }
    
    private function getTrialBalance() {
        $as_of_date = $_POST['as_of_date'] ?? date('Y-m-d');
        $tb = $this->trialBalance->calculate($as_of_date);
        return ['success' => true, 'trial_balance' => $tb];
    }
}
?>