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
                <button type="button" onclick="journalHandler.addLine()" 
                        class="mt-3 text-blue-600 hover:text-blue-700 text-sm font-medium flex items-center gap-1">
                    + Add Line
                </button>
            </div>
            
            <div id="balanceStatus" class="mb-5"></div>
            
            <div class="flex flex-wrap gap-3 pt-2">
                <button type="button" onclick="journalHandler.saveDraft()" 
                        class="bg-gray-600 hover:bg-gray-700 text-white px-5 py-2 rounded-lg transition-all shadow-sm">
                    💾 Save Draft
                </button>
                <button type="button" onclick="journalHandler.saveAndNew()" 
                        class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg transition-all shadow-sm">
                    💾 Save & New
                </button>
                <button type="button" onclick="journalHandler.postEntry()" 
                        class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg transition-all shadow-sm">
                    ✅ Post Entry
                </button>
            </div>
        </form>
    </div>
</div>