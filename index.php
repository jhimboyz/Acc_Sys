<?php
require_once 'classes/JournalEntry.php';
require_once 'classes/TrialBalance.php';
require_once 'handlers/AjaxHandler.php';

// Initialize handlers
$ajaxHandler = new AjaxHandler();

// Handle AJAX requests
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ajaxHandler->handleRequest();
    exit;
}

// Get accounts for dropdown
$db = new Database();
$conn = $db->getConnection();
$accounts_query = "SELECT id, account_number, account_name, normal_side FROM accounts WHERE is_active = 1 ORDER BY account_number";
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
                        <button onclick="journalHandler.createNewEntry()" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 px-4 rounded-lg transition-all mb-4 shadow-sm">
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
                <?php include 'includes/journal_form.php'; ?>
                
                <!-- Trial Balance Section -->
                <?php include 'includes/trial_balance_section.php'; ?>
            </div>
        </div>
    </div>

    <script>
        let accounts = <?php echo json_encode($accounts); ?>;
    </script>
    <script src="js/journalHandler.js"></script>
    <script src="js/uiHelpers.js"></script>
</body>
</html>