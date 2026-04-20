<div class="bg-white rounded-xl shadow-md border border-gray-200 mt-6">
    <div class="p-6">
        <h3 class="font-semibold text-gray-800 text-lg mb-4">📋 Trial Balance</h3>
        <div class="flex gap-3 items-end mb-5">
            <div class="flex-1 max-w-xs">
                <label class="block text-sm font-medium text-gray-700 mb-2">As of Date</label>
                <input type="date" id="tb_date" value="<?php echo date('Y-m-d'); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <button onclick="journalHandler.loadTrialBalance()" 
                    class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg transition-all mb-0.5">
                Calculate
            </button>
            <button onclick="journalHandler.refreshAllData()" 
                    class="bg-gray-600 hover:bg-gray-700 text-white px-5 py-2 rounded-lg transition-all mb-0.5">
                🔄 Refresh
            </button>
        </div>
        <div id="trialBalanceResult"></div>
    </div>
</div>