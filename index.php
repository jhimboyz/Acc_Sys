<?php
require_once 'classes/JournalEntry.php';
require_once 'classes/TrialBalance.php';

$journal = new JournalEntry();
$trialBalance = new TrialBalance();

// Handle AJAX requests
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    switch($action) {
        case 'save_draft':
            $journal->id = $_POST['entry_id'] ?? null;
            $journal->entry_date = $_POST['entry_date'];
            $journal->description = $_POST['description'];
            $journal->reference_no = $_POST['reference_no'];
            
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
            $journal->lines = $lines;
            
            if($journal->id) {
                $journal->updateDraft();
                echo json_encode(['success' => true, 'message' => 'Draft updated', 'id' => $journal->id]);
            } else {
                $journal->createDraft();
                echo json_encode(['success' => true, 'message' => 'Draft saved', 'id' => $journal->id]);
            }
            break;
            
        case 'post_entry':
            $journal->id = $_POST['entry_id'];
            $journal->loadDraft($journal->id);
            $result = $journal->postEntry();
            echo json_encode($result);
            break;
            
        case 'edit_posted_entry':
            // Convert posted entry back to draft for editing
            $journal->id = $_POST['entry_id'];
            $query = "UPDATE journal_entries SET status = 'draft', updated_at = NOW() WHERE id = :id";
            $db = new Database();
            $conn = $db->getConnection();
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $journal->id);
            $stmt->execute();
            echo json_encode(['success' => true, 'message' => 'Entry can now be edited']);
            break;
            
        case 'load_entry':
            $journal->loadDraft($_POST['entry_id']);
            echo json_encode([
                'success' => true,
                'id' => $journal->id,
                'entry_date' => $journal->entry_date,
                'description' => $journal->description,
                'reference_no' => $journal->reference_no,
                'status' => $journal->status,
                'lines' => $journal->lines
            ]);
            break;
            
        case 'delete_draft':
            $journal->deleteDraft($_POST['entry_id']);
            echo json_encode(['success' => true]);
            break;
            
        case 'get_drafts':
            $drafts = $journal->getDrafts();
            echo json_encode(['success' => true, 'drafts' => $drafts]);
            break;
            
        case 'get_posted_entries':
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
            echo json_encode(['success' => true, 'entries' => $entries]);
            break;
            
        case 'get_trial_balance':
            $as_of_date = $_POST['as_of_date'] ?? date('Y-m-d');
            $tb = $trialBalance->calculate($as_of_date);
            echo json_encode(['success' => true, 'trial_balance' => $tb]);
            break;
    }
    exit;
}

// Get accounts for dropdown
$accounts_query = "SELECT id, account_number, account_name, normal_side FROM accounts WHERE is_active = 1 ORDER BY account_number";
$db = new Database();
$conn = $db->getConnection();
$accounts = $conn->query($accounts_query)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accounting System - Philippines</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        success: '#10b981',
                        warning: '#f59e0b',
                        danger: '#ef4444',
                    }
                }
            }
        }
    </script>
    <style>
        .transition-all { transition: all 0.2s ease; }
        .line-item:hover { background-color: #f9fafb; }
    </style>
</head>
<body class="bg-gray-50 font-sans antialiased">
    <div class="container mx-auto px-4 py-6 max-w-7xl">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-xl shadow-lg mb-6">
            <div class="px-6 py-5">
                <h1 class="text-2xl font-bold">🇵🇭 Accounting System</h1>
                <p class="text-blue-100 text-sm mt-1">Journal Entry Management - Editable After Save</p>
            </div>
        </div>
        
        <div class="flex flex-col lg:flex-row gap-6">
            <!-- Sidebar: Drafts & Posted Entries -->
            <div class="lg:w-80 w-full">
                <div class="bg-white rounded-xl shadow-md border border-gray-200 sticky top-6">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-700 text-lg">📝 Drafts</h3>
                        <p class="text-xs text-gray-500 mt-1">Editable entries in progress</p>
                    </div>
                    <div class="p-4">
                        <button onclick="createNewEntry()" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 px-4 rounded-lg transition-all mb-4 shadow-sm">
                            + New Entry
                        </button>
                        <div id="draftsList" class="space-y-2 max-h-96 overflow-y-auto"></div>
                    </div>
                    
                    <div class="p-5 border-t border-gray-200">
                        <h3 class="font-semibold text-gray-700 text-lg">✅ Posted Entries</h3>
                        <p class="text-xs text-gray-500 mt-1">Can still be edited</p>
                    </div>
                    <div class="p-4">
                        <div id="postedEntriesList" class="space-y-2 max-h-96 overflow-y-auto"></div>
                    </div>
                </div>
            </div>
            
            <!-- Main Form Area -->
            <div class="flex-1">
                <div class="bg-white rounded-xl shadow-md border border-gray-200">
                    <div class="p-6">
                        <form id="journalForm">
                            <input type="hidden" id="entry_id" name="entry_id" value="">
                            <input type="hidden" id="entry_status" name="entry_status" value="">
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">📅 Entry Date</label>
                                    <input type="date" id="entry_date" name="entry_date" required 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">🔖 Reference No</label>
                                    <input type="text" id="reference_no" name="reference_no" 
                                           placeholder="INV-001, CHK-123, etc."
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                </div>
                            </div>
                            
                            <div class="mb-6">
                                <label class="block text-sm font-medium text-gray-700 mb-2">📝 Description</label>
                                <input type="text" id="description" name="description" 
                                       placeholder="What is this entry for?"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            
                            <div id="statusBadge" class="mb-4"></div>
                            
                            <div class="mb-4">
                                <h3 class="font-semibold text-gray-800 text-lg mb-3">💰 Journal Entry Lines</h3>
                                <div class="overflow-x-auto">
                                    <table class="w-full">
                                        <thead class="bg-gray-50 border-b border-gray-200">
                                            <tr>
                                                <th class="text-left py-3 px-3 text-xs font-semibold text-gray-600">Account</th>
                                                <th class="text-left py-3 px-3 text-xs font-semibold text-gray-600 w-28">Debit (₱)</th>
                                                <th class="text-left py-3 px-3 text-xs font-semibold text-gray-600 w-28">Credit (₱)</th>
                                                <th class="text-left py-3 px-3 text-xs font-semibold text-gray-600">Memo</th>
                                                <th class="w-12"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="linesBody"></tbody>
                                    </table>
                                </div>
                                <button type="button" onclick="addLine()" 
                                        class="mt-3 text-blue-600 hover:text-blue-700 text-sm font-medium flex items-center gap-1">
                                    + Add Line
                                </button>
                            </div>
                            
                            <div id="balanceStatus" class="mb-5"></div>
                            
                            <div class="flex flex-wrap gap-3 pt-2">
                                <button type="button" onclick="saveDraft()" 
                                        class="bg-gray-600 hover:bg-gray-700 text-white px-5 py-2 rounded-lg transition-all shadow-sm">
                                    💾 Save Draft
                                </button>
                                <button type="button" onclick="saveAndNew()" 
                                        class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg transition-all shadow-sm">
                                    💾 Save & New
                                </button>
                                <button type="button" onclick="postEntry()" 
                                        class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg transition-all shadow-sm">
                                    ✅ Post Entry
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Trial Balance Section -->
                <div class="bg-white rounded-xl shadow-md border border-gray-200 mt-6">
                    <div class="p-6">
                        <h3 class="font-semibold text-gray-800 text-lg mb-4">📋 Trial Balance</h3>
                        <div class="flex gap-3 items-end mb-5">
                            <div class="flex-1 max-w-xs">
                                <label class="block text-sm font-medium text-gray-700 mb-2">As of Date</label>
                                <input type="date" id="tb_date" value="<?php echo date('Y-m-d'); ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <button onclick="loadTrialBalance()" 
                                    class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg transition-all mb-0.5">
                                Calculate
                            </button>
                            <button onclick="refreshAllData()" 
                                    class="bg-gray-600 hover:bg-gray-700 text-white px-5 py-2 rounded-lg transition-all mb-0.5">
                                🔄 Refresh
                            </button>
                        </div>
                        <div id="trialBalanceResult"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let accounts = <?php echo json_encode($accounts); ?>;
        let lineCounter = 0;

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('entry_date').valueAsDate = new Date();
            addLine();
            loadDrafts();
            loadPostedEntries();
            loadTrialBalance();
        });

        function addLine(data = null) {
            const tbody = document.getElementById('linesBody');
            const row = tbody.insertRow();
            row.className = 'line-item border-b border-gray-100';
            const lineId = lineCounter++;
            
            // Account dropdown
            const accountCell = row.insertCell(0);
            accountCell.className = 'py-2 px-3';
            const select = document.createElement('select');
            select.name = `account_id[]`;
            select.className = 'account-select w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500';
            
            let defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.text = 'Select account';
            defaultOption.className = 'text-gray-500';
            select.appendChild(defaultOption);
            
            accounts.forEach(acc => {
                let option = document.createElement('option');
                option.value = acc.id;
                option.text = `${acc.account_number} - ${acc.account_name}`;
                if(data && data.account_id == acc.id) option.selected = true;
                select.appendChild(option);
            });
            accountCell.appendChild(select);
            
            // Debit input
            const debitCell = row.insertCell(1);
            debitCell.className = 'py-2 px-3';
            const debitInput = document.createElement('input');
            debitInput.type = 'number';
            debitInput.name = 'debit[]';
            debitInput.step = '0.01';
            debitInput.placeholder = '0.00';
            debitInput.value = data ? data.debit_amount : '';
            debitInput.className = 'debit-input w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500';
            debitInput.oninput = function() { checkBalance(); };
            debitCell.appendChild(debitInput);
            
            // Credit input
            const creditCell = row.insertCell(2);
            creditCell.className = 'py-2 px-3';
            const creditInput = document.createElement('input');
            creditInput.type = 'number';
            creditInput.name = 'credit[]';
            creditInput.step = '0.01';
            creditInput.placeholder = '0.00';
            creditInput.value = data ? data.credit_amount : '';
            creditInput.className = 'credit-input w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500';
            creditInput.oninput = function() { checkBalance(); };
            creditCell.appendChild(creditInput);
            
            // Memo
            const memoCell = row.insertCell(3);
            memoCell.className = 'py-2 px-3';
            const memoInput = document.createElement('input');
            memoInput.type = 'text';
            memoInput.name = 'memo[]';
            memoInput.placeholder = 'Optional';
            memoInput.value = data ? data.memo : '';
            memoInput.className = 'w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500';
            memoCell.appendChild(memoInput);
            
            // Actions
            const actionCell = row.insertCell(4);
            actionCell.className = 'py-2 px-2 text-center';
            const removeBtn = document.createElement('button');
            removeBtn.textContent = '✕';
            removeBtn.className = 'text-red-500 hover:text-red-700 text-xl font-bold';
            removeBtn.title = 'Remove line';
            removeBtn.onclick = function() { row.remove(); checkBalance(); };
            actionCell.appendChild(removeBtn);
        }

        function checkBalance() {
            let totalDebits = 0;
            let totalCredits = 0;
            
            document.querySelectorAll('.debit-input').forEach(input => {
                totalDebits += parseFloat(input.value) || 0;
            });
            
            document.querySelectorAll('.credit-input').forEach(input => {
                totalCredits += parseFloat(input.value) || 0;
            });
            
            const diff = Math.abs(totalDebits - totalCredits);
            const isBalanced = diff < 0.01;
            
            let statusDiv = document.getElementById('balanceStatus');
            if(!statusDiv) {
                statusDiv = document.createElement('div');
                statusDiv.id = 'balanceStatus';
                document.querySelector('#journalForm').appendChild(statusDiv);
            }
            
            if(isBalanced) {
                statusDiv.innerHTML = `<div class="bg-green-50 border border-green-200 text-green-700 px-4 py-2 rounded-lg text-sm">
                    ✓ Balanced: ₱${totalDebits.toFixed(2)} Debits = ₱${totalCredits.toFixed(2)} Credits
                </div>`;
            } else {
                statusDiv.innerHTML = `<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-2 rounded-lg text-sm">
                    ✗ Not Balanced: ₱${totalDebits.toFixed(2)} Debits vs ₱${totalCredits.toFixed(2)} Credits (Difference: ₱${diff.toFixed(2)})
                </div>`;
            }
            
            return isBalanced;
        }

        function saveDraft() {
            const formData = new FormData();
            formData.append('action', 'save_draft');
            formData.append('entry_id', document.getElementById('entry_id').value);
            formData.append('entry_date', document.getElementById('entry_date').value);
            formData.append('reference_no', document.getElementById('reference_no').value);
            formData.append('description', document.getElementById('description').value);
            
            const selects = document.querySelectorAll('.account-select');
            const debits = document.querySelectorAll('.debit-input');
            const credits = document.querySelectorAll('.credit-input');
            const memos = document.querySelectorAll('input[name="memo[]"]');
            
            for(let i = 0; i < selects.length; i++) {
                formData.append('account_id[]', selects[i].value);
                formData.append('debit[]', debits[i].value);
                formData.append('credit[]', credits[i].value);
                formData.append('memo[]', memos[i].value);
            }
            
            fetch('', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        showToast(data.message, 'success');
                        if(!document.getElementById('entry_id').value) {
                            document.getElementById('entry_id').value = data.id;
                        }
                        loadDrafts();
                        loadPostedEntries();
                        showStatusBadge('draft');
                    }
                });
        }

        function saveAndNew() {
            const formData = new FormData();
            formData.append('action', 'save_draft');
            formData.append('entry_id', document.getElementById('entry_id').value);
            formData.append('entry_date', document.getElementById('entry_date').value);
            formData.append('reference_no', document.getElementById('reference_no').value);
            formData.append('description', document.getElementById('description').value);
            
            const selects = document.querySelectorAll('.account-select');
            const debits = document.querySelectorAll('.debit-input');
            const credits = document.querySelectorAll('.credit-input');
            const memos = document.querySelectorAll('input[name="memo[]"]');
            
            for(let i = 0; i < selects.length; i++) {
                formData.append('account_id[]', selects[i].value);
                formData.append('debit[]', debits[i].value);
                formData.append('credit[]', credits[i].value);
                formData.append('memo[]', memos[i].value);
            }
            
            fetch('', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        showToast('Entry saved! Creating new blank...', 'success');
                        createNewEntry();
                        loadDrafts();
                        loadPostedEntries();
                    }
                });
        }

        function postEntry() {
            if(!checkBalance()) {
                showToast('Cannot post: Entry is not balanced!', 'error');
                return;
            }
            
            const entryId = document.getElementById('entry_id').value;
            if(!entryId) {
                showToast('Please save draft first before posting', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'post_entry');
            formData.append('entry_id', entryId);
            
            fetch('', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        showToast(data.message, 'success');
                        createNewEntry();
                        loadDrafts();
                        loadPostedEntries();
                        loadTrialBalance();
                    } else {
                        showToast('Error: ' + data.message, 'error');
                    }
                });
        }

        function editPostedEntry(entryId) {
            const formData = new FormData();
            formData.append('action', 'edit_posted_entry');
            formData.append('entry_id', entryId);
            
            fetch('', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        showToast('Entry is now editable. Click Save after making changes.', 'success');
                        loadEntry(entryId);
                        loadDrafts();
                        loadPostedEntries();
                    }
                });
        }

        function loadEntry(entryId) {
            const formData = new FormData();
            formData.append('action', 'load_entry');
            formData.append('entry_id', entryId);
            
            fetch('', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('entry_id').value = data.id;
                        document.getElementById('entry_date').value = data.entry_date;
                        document.getElementById('reference_no').value = data.reference_no || '';
                        document.getElementById('description').value = data.description || '';
                        document.getElementById('linesBody').innerHTML = '';
                        lineCounter = 0;
                        
                        if(data.lines && data.lines.length > 0) {
                            data.lines.forEach(line => {
                                addLine(line);
                            });
                        } else {
                            addLine();
                        }
                        checkBalance();
                        showStatusBadge(data.status);
                    }
                });
        }

        function showStatusBadge(status) {
            const badgeDiv = document.getElementById('statusBadge');
            if(status === 'posted') {
                badgeDiv.innerHTML = `<div class="bg-green-100 text-green-700 px-3 py-1 rounded-lg text-sm inline-block">
                    ✅ Status: Posted (Editable - Click Save to update)
                </div>`;
            } else if(status === 'draft') {
                badgeDiv.innerHTML = `<div class="bg-yellow-100 text-yellow-700 px-3 py-1 rounded-lg text-sm inline-block">
                    📝 Status: Draft
                </div>`;
            } else {
                badgeDiv.innerHTML = '';
            }
        }

        function createNewEntry() {
            document.getElementById('entry_id').value = '';
            document.getElementById('entry_status').value = '';
            document.getElementById('entry_date').valueAsDate = new Date();
            document.getElementById('reference_no').value = '';
            document.getElementById('description').value = '';
            document.getElementById('linesBody').innerHTML = '';
            document.getElementById('statusBadge').innerHTML = '';
            lineCounter = 0;
            addLine();
            checkBalance();
        }

        function loadDrafts() {
            const formData = new FormData();
            formData.append('action', 'get_drafts');
            
            fetch('', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        const draftsList = document.getElementById('draftsList');
                        draftsList.innerHTML = '';
                        
                        if(data.drafts.length === 0) {
                            draftsList.innerHTML = '<div class="text-center text-gray-400 py-6 text-sm">No drafts yet</div>';
                        }
                        
                        data.drafts.forEach(draft => {
                            const div = document.createElement('div');
                            div.className = 'bg-gray-50 hover:bg-gray-100 rounded-lg p-3 transition-all cursor-pointer';
                            div.innerHTML = `
                                <div class="font-medium text-gray-800 text-sm">${draft.description || 'Untitled Entry'}</div>
                                <div class="text-xs text-gray-500 mt-1">📅 ${draft.entry_date} • ${draft.line_count} line(s)</div>
                                <div class="flex gap-2 mt-2">
                                    <button onclick="loadEntry(${draft.id})" class="text-blue-600 hover:text-blue-700 text-xs font-medium">Edit</button>
                                    <button onclick="deleteDraft(${draft.id})" class="text-red-600 hover:text-red-700 text-xs font-medium">Delete</button>
                                </div>
                            `;
                            draftsList.appendChild(div);
                        });
                    }
                });
        }

        function loadPostedEntries() {
            const formData = new FormData();
            formData.append('action', 'get_posted_entries');
            
            fetch('', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        const postedList = document.getElementById('postedEntriesList');
                        postedList.innerHTML = '';
                        
                        if(data.entries.length === 0) {
                            postedList.innerHTML = '<div class="text-center text-gray-400 py-6 text-sm">No posted entries yet</div>';
                        }
                        
                        data.entries.forEach(entry => {
                            const div = document.createElement('div');
                            div.className = 'bg-green-50 hover:bg-green-100 rounded-lg p-3 transition-all cursor-pointer';
                            div.innerHTML = `
                                <div class="font-medium text-gray-800 text-sm">${entry.description || 'Untitled Entry'}</div>
                                <div class="text-xs text-gray-500 mt-1">📅 ${entry.entry_date} • ${entry.line_count} line(s)</div>
                                <div class="flex gap-2 mt-2">
                                    <button onclick="editPostedEntry(${entry.id})" class="text-blue-600 hover:text-blue-700 text-xs font-medium">✏️ Edit</button>
                                    <button onclick="loadEntry(${entry.id})" class="text-gray-600 hover:text-gray-700 text-xs font-medium">👁️ View</button>
                                </div>
                            `;
                            postedList.appendChild(div);
                        });
                    }
                });
        }

        function deleteDraft(entryId) {
            if(confirm('Delete this draft?')) {
                const formData = new FormData();
                formData.append('action', 'delete_draft');
                formData.append('entry_id', entryId);
                
                fetch('', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if(data.success) {
                            loadDrafts();
                            if(document.getElementById('entry_id').value == entryId) {
                                createNewEntry();
                            }
                            showToast('Draft deleted', 'success');
                        }
                    });
            }
        }

        function loadTrialBalance() {
            const asOfDate = document.getElementById('tb_date').value;
            const formData = new FormData();
            formData.append('action', 'get_trial_balance');
            formData.append('as_of_date', asOfDate);
            
            fetch('', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        const tb = data.trial_balance;
                        let html = `
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="bg-gray-50 border-b border-gray-200">
                                            <th class="text-left py-3 px-3 font-semibold text-gray-600">Account</th>
                                            <th class="text-right py-3 px-3 font-semibold text-gray-600">Debit (₱)</th>
                                            <th class="text-right py-3 px-3 font-semibold text-gray-600">Credit (₱)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;
                        
                        tb.accounts.forEach(acc => {
                            if(acc.debit_balance > 0 || acc.credit_balance > 0) {
                                html += `
                                    <tr class="border-b border-gray-100">
                                        <td class="py-2 px-3 text-gray-700">${acc.account_number} - ${acc.account_name}</td>
                                        <td class="py-2 px-3 text-right font-mono">${acc.debit_balance > 0 ? '₱' + acc.debit_balance.toFixed(2) : '-'}</td>
                                        <td class="py-2 px-3 text-right font-mono">${acc.credit_balance > 0 ? '₱' + acc.credit_balance.toFixed(2) : '-'}</td>
                                    </tr>
                                `;
                            }
                        });
                        
                        html += `
                                    </tbody>
                                    <tfoot class="bg-gray-100">
                                        <tr class="font-semibold">
                                            <td class="py-3 px-3">Total</td>
                                            <td class="py-3 px-3 text-right font-mono">₱${tb.total_debits.toFixed(2)}</td>
                                            <td class="py-3 px-3 text-right font-mono">₱${tb.total_credits.toFixed(2)}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div class="mt-4 p-3 rounded-lg ${tb.is_balanced ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'}">
                                ${tb.is_balanced ? '✓ Trial Balance is BALANCED' : '✗ Trial Balance is NOT BALANCED'}
                            </div>
                        `;
                        
                        document.getElementById('trialBalanceResult').innerHTML = html;
                    }
                });
        }

        function refreshAllData() {
            loadDrafts();
            loadPostedEntries();
            loadTrialBalance();
            showToast('Data refreshed', 'success');
        }

        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `fixed bottom-4 right-4 px-5 py-3 rounded-lg shadow-lg text-white text-sm z-50 transition-all ${
                type === 'success' ? 'bg-green-600' : 'bg-red-600'
            }`;
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }
    </script>
</body>
</html>