class JournalHandler {
    constructor() {
        this.lineCounter = 0;
        this.init();
    }
    
    init() {
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('entry_date').valueAsDate = new Date();
            this.addLine();
            this.loadDrafts();
            this.loadPostedEntries();
            this.loadTrialBalance();
        });
    }
    
    addLine(data = null) {
        const tbody = document.getElementById('linesBody');
        const row = tbody.insertRow();
        row.className = 'line-item border-b border-gray-100';
        const lineId = this.lineCounter++;
        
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
        debitInput.value = data ? data.debit : '';
        debitInput.className = 'debit-input w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500';
        debitInput.oninput = () => this.checkBalance();
        debitCell.appendChild(debitInput);
        
        // Credit input
        const creditCell = row.insertCell(2);
        creditCell.className = 'py-2 px-3';
        const creditInput = document.createElement('input');
        creditInput.type = 'number';
        creditInput.name = 'credit[]';
        creditInput.step = '0.01';
        creditInput.placeholder = '0.00';
        creditInput.value = data ? data.credit : '';
        creditInput.className = 'credit-input w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500';
        creditInput.oninput = () => this.checkBalance();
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
        removeBtn.onclick = () => { row.remove(); this.checkBalance(); };
        actionCell.appendChild(removeBtn);
    }
    
    checkBalance() {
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
    
    saveDraft() {
        const formData = this.getFormData('save_draft');
        
        fetch('', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    showToast(data.message, 'success');
                    if(!document.getElementById('entry_id').value) {
                        document.getElementById('entry_id').value = data.id;
                    }
                    this.loadDrafts();
                    this.loadPostedEntries();
                    this.showStatusBadge('draft');
                }
            });
    }
    
    saveAndNew() {
        const formData = this.getFormData('save_draft');
        
        fetch('', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    showToast('Entry saved! Creating new blank...', 'success');
                    this.createNewEntry();
                    this.loadDrafts();
                    this.loadPostedEntries();
                }
            });
    }
    
    postEntry() {
        if(!this.checkBalance()) {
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
                    this.createNewEntry();
                    this.loadDrafts();
                    this.loadPostedEntries();
                    this.loadTrialBalance();
                } else {
                    showToast('Error: ' + data.message, 'error');
                }
            });
    }
    
    editPostedEntry(entryId) {
        const formData = new FormData();
        formData.append('action', 'edit_posted_entry');
        formData.append('entry_id', entryId);
        
        fetch('', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    showToast('Entry is now editable. Click Save after making changes.', 'success');
                    this.loadEntry(entryId);
                    this.loadDrafts();
                    this.loadPostedEntries();
                }
            });
    }
    
    loadEntry(entryId) {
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
                    this.lineCounter = 0;
                    
                    if(data.lines && data.lines.length > 0) {
                        data.lines.forEach(line => {
                            this.addLine(line);
                        });
                    } else {
                        this.addLine();
                    }
                    this.checkBalance();
                    this.showStatusBadge(data.status);
                }
            });
    }
    
    showStatusBadge(status) {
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
    
    createNewEntry() {
        document.getElementById('entry_id').value = '';
        document.getElementById('entry_status').value = '';
        document.getElementById('entry_date').valueAsDate = new Date();
        document.getElementById('reference_no').value = '';
        document.getElementById('description').value = '';
        document.getElementById('linesBody').innerHTML = '';
        document.getElementById('statusBadge').innerHTML = '';
        this.lineCounter = 0;
        this.addLine();
        this.checkBalance();
    }
    
    loadDrafts() {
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
                                <button onclick="journalHandler.loadEntry(${draft.id})" class="text-blue-600 hover:text-blue-700 text-xs font-medium">Edit</button>
                                <button onclick="journalHandler.deleteDraft(${draft.id})" class="text-red-600 hover:text-red-700 text-xs font-medium">Delete</button>
                            </div>
                        `;
                        draftsList.appendChild(div);
                    });
                }
            });
    }
    
    loadPostedEntries() {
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
                                <button onclick="journalHandler.editPostedEntry(${entry.id})" class="text-blue-600 hover:text-blue-700 text-xs font-medium">✏️ Edit</button>
                                <button onclick="journalHandler.loadEntry(${entry.id})" class="text-gray-600 hover:text-gray-700 text-xs font-medium">👁️ View</button>
                            </div>
                        `;
                        postedList.appendChild(div);
                    });
                }
            });
    }
    
    deleteDraft(entryId) {
        if(confirm('Delete this draft?')) {
            const formData = new FormData();
            formData.append('action', 'delete_draft');
            formData.append('entry_id', entryId);
            
            fetch('', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        this.loadDrafts();
                        if(document.getElementById('entry_id').value == entryId) {
                            this.createNewEntry();
                        }
                        showToast('Draft deleted', 'success');
                    }
                });
        }
    }
    
    loadTrialBalance() {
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
    
    refreshAllData() {
        this.loadDrafts();
        this.loadPostedEntries();
        this.loadTrialBalance();
        showToast('Data refreshed', 'success');
    }
    
    getFormData(action) {
        const formData = new FormData();
        formData.append('action', action);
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
        
        return formData;
    }
}

// Initialize the handler
const journalHandler = new JournalHandler();