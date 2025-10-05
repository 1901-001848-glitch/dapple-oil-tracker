<?php
// Load configuration and helper
require_once 'config.php';
require_once 'GoogleSheetsHelper.php';

// Start session for error messages
session_start();

// Initialize Google Sheets Helper
$sheetsHelper = null;
$useGoogleSheets = false;

try {
    // Check if Google Sheets is configured
    if (defined('GOOGLE_SHEETS_SPREADSHEET_ID') && 
        GOOGLE_SHEETS_SPREADSHEET_ID !== 'YOUR_SPREADSHEET_ID_HERE' &&
        file_exists(GOOGLE_SHEETS_CREDENTIALS_FILE)) {
        
        $sheetsHelper = new GoogleSheetsHelper(
            GOOGLE_SHEETS_SPREADSHEET_ID,
            GOOGLE_SHEETS_SHEET_NAME,
            GOOGLE_SHEETS_CREDENTIALS_FILE
        );
        
        // Test connection
        if ($sheetsHelper->testConnection()) {
            $useGoogleSheets = true;
        }
    }
} catch (Exception $e) {
    error_log("Google Sheets initialization error: " . $e->getMessage());
}

// Fallback to session storage if Google Sheets is not available
if (!$useGoogleSheets) {
    if (!isset($_SESSION['oil_records'])) {
        $_SESSION['oil_records'] = [
            [
                'id' => 1,
                'date' => '2025-10-01',
                'station' => 'Frying Station 1',
                'oil_type' => 'Palm Oil',
                'quantity' => '15',
                'previous_usage_hours' => '8',
                'reason' => 'Regular maintenance',
                'changed_by' => 'John Doe',
                'created_at' => '2025-10-01 08:30:00'
            ],
            [
                'id' => 2,
                'date' => '2025-10-02',
                'station' => 'Frying Station 2',
                'oil_type' => 'Vegetable Oil',
                'quantity' => '12',
                'previous_usage_hours' => '6',
                'reason' => 'Oil darkened',
                'changed_by' => 'Jane Smith',
                'created_at' => '2025-10-02 14:15:00'
            ],
        ];
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    try {
        if ($useGoogleSheets) {
            // Save to Google Sheets
            $newRecord = [
                'id' => $sheetsHelper->getNextId(),
                'date' => $_POST['date'] ?? '',
                'station' => $_POST['station'] ?? '',
                'oil_type' => $_POST['oil_type'] ?? '',
                'quantity' => $_POST['quantity'] ?? '',
                'previous_usage_hours' => $_POST['previous_usage_hours'] ?? '',
                'reason' => $_POST['reason'] ?? '',
                'changed_by' => $_POST['changed_by'] ?? '',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            if ($sheetsHelper->addRecord($newRecord)) {
                header('Location: dashboard.php?success=1');
                exit;
            } else {
                header('Location: dashboard.php?error=Failed to save record');
                exit;
            }
        } else {
            // Save to session
            $newRecord = [
                'id' => count($_SESSION['oil_records']) + 1,
                'date' => $_POST['date'] ?? '',
                'station' => $_POST['station'] ?? '',
                'oil_type' => $_POST['oil_type'] ?? '',
                'quantity' => $_POST['quantity'] ?? '',
                'previous_usage_hours' => $_POST['previous_usage_hours'] ?? '',
                'reason' => $_POST['reason'] ?? '',
                'changed_by' => $_POST['changed_by'] ?? '',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            array_unshift($_SESSION['oil_records'], $newRecord);
            header('Location: dashboard.php?success=1');
            exit;
        }
    } catch (Exception $e) {
        error_log("Error creating record: " . $e->getMessage());
        header('Location: dashboard.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    
    try {
        if ($useGoogleSheets) {
            // Delete from Google Sheets
            if ($sheetsHelper->deleteRecord($deleteId)) {
                header('Location: dashboard.php?deleted=1');
                exit;
            } else {
                header('Location: dashboard.php?error=Failed to delete record');
                exit;
            }
        } else {
            // Delete from session
            foreach ($_SESSION['oil_records'] as $key => $record) {
                if ($record['id'] == $deleteId) {
                    unset($_SESSION['oil_records'][$key]);
                    $_SESSION['oil_records'] = array_values($_SESSION['oil_records']);
                    break;
                }
            }
            header('Location: dashboard.php?deleted=1');
            exit;
        }
    } catch (Exception $e) {
        error_log("Error deleting record: " . $e->getMessage());
        header('Location: dashboard.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

// Get all records with error handling
$records = [];
$dataError = false;

if ($useGoogleSheets) {
    try {
        $records = $sheetsHelper->getAllRecords();
    } catch (Exception $e) {
        error_log("Error fetching records: " . $e->getMessage());
        $dataError = true;
        $records = $_SESSION['oil_records'] ?? [];
    }
} else {
    $records = $_SESSION['oil_records'];
}

// Get master data (stations, oil types, staff names)
$masterData = [
    'stations' => ['Frying Station 1', 'Frying Station 2', 'Frying Station 3', 'Frying Station 4'],
    'oilTypes' => ['Palm Oil', 'Vegetable Oil', 'Sunflower Oil', 'Canola Oil', 'Other'],
    'staffNames' => []
];

if ($useGoogleSheets) {
    try {
        $masterData = $sheetsHelper->getMasterData();
    } catch (Exception $e) {
        error_log("Error fetching master data: " . $e->getMessage());
    }
}

// Calculate statistics
$totalRecords = count($records);
$totalLiters = 0;
$totalDays = 0;
$avgLitersPerDay = 0;

if ($totalRecords > 0) {
    // Calculate total liters
    foreach ($records as $record) {
        $totalLiters += floatval($record['quantity']);
    }
    
    // Calculate average liters per day
    $dates = array_column($records, 'date');
    if (!empty($dates)) {
        $minDate = min($dates);
        $maxDate = max($dates);
        $start = new DateTime($minDate);
        $end = new DateTime($maxDate);
        $end->modify('+1 day'); // Include the last day
        $totalDays = $start->diff($end)->days;
        
        if ($totalDays > 0) {
            $avgLitersPerDay = $totalLiters / $totalDays;
        } else {
            $avgLitersPerDay = $totalLiters; // All records on same day
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - D'Apple Fried Chicken Binjai Oil Tracking</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts - Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #dc2626 0%, #fbbf24 100%);
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 50;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }
        
        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        /* Pagination Styles */
        #paginationControls button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Button loading state */
        button:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .animate-spin {
            animation: spin 1s linear infinite;
        }
        
        /* Page loader styles */
        #pageLoader {
            position: fixed;
            inset: 0;
            background: linear-gradient(135deg, #dc2626 0%, #fbbf24 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: opacity 0.3s ease-out;
        }
        
        #pageLoader.hide {
            opacity: 0;
            pointer-events: none;
        }
        
        .loader-content {
            text-align: center;
            color: white;
        }
        
        .loader-spinner {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 20px;
        }
    </style>
</head>
<body class="bg-gray-50">
    
    <!-- Page Loader -->
    <div id="pageLoader">
        <div class="loader-content">
            <div class="loader-spinner"></div>
            <h2 class="text-2xl font-bold mb-2">D'Apple Fried Chicken Binjai</h2>
            <p class="text-lg opacity-90">Loading oil change records...</p>
        </div>
    </div>
    
    <?php include 'toast.php'; ?>
    
    <!-- Header -->
    <header class="gradient-bg shadow-lg">
        <div class="container mx-auto px-4 py-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-white/80 hover:text-white transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                    </a>
                    <div class="flex items-center gap-4">
                        <img src="assets/logo.png" alt="D'Apple Fried Chicken Binjai Logo" class="h-12 md:h-16">
                        <div>
                            <h1 class="text-2xl md:text-3xl font-bold text-white">D'Apple Fried Chicken Binjai</h1>
                            <p class="text-white/80 text-sm">Oil Change Tracking Dashboard</p>
                        </div>
                    </div>
                </div>
                <div class="hidden md:flex items-center space-x-2 bg-white/20 px-4 py-2 rounded-full">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <span class="text-white font-medium"><?php echo date('F d, Y'); ?></span>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8">
        
        <?php if (!$useGoogleSheets): ?>
        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 mb-6 rounded-lg fade-in" role="alert">
            <div class="flex items-center">
                <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div>
                    <p class="font-medium">Using Session Storage</p>
                    <p class="text-sm">Google Sheets is not configured. Data will be stored in session only. Please configure Google Sheets API to save data permanently.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <script>
            // Show toast notifications based on URL parameters
            <?php if (isset($_GET['success'])): ?>
            showSuccess('Oil change record created successfully!');
            // Clean URL
            if (window.history.replaceState) {
                const url = new URL(window.location);
                url.searchParams.delete('success');
                window.history.replaceState({}, '', url);
            }
            <?php endif; ?>
            
            <?php if (isset($_GET['deleted'])): ?>
            showSuccess('Record deleted successfully!');
            // Clean URL
            if (window.history.replaceState) {
                const url = new URL(window.location);
                url.searchParams.delete('deleted');
                window.history.replaceState({}, '', url);
            }
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
            showError('<?php echo addslashes(htmlspecialchars($_GET['error'])); ?>');
            // Clean URL
            if (window.history.replaceState) {
                const url = new URL(window.location);
                url.searchParams.delete('error');
                window.history.replaceState({}, '', url);
            }
            <?php endif; ?>
            
            <?php if ($dataError): ?>
            showError('Could not connect to Google Sheets. Displaying cached data. Please check your connection.');
            <?php endif; ?>
        </script>
        
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
            
            <!-- Total Records -->
            <div class="bg-white rounded-xl shadow-md p-6 fade-in hover:shadow-lg transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium mb-1">Total Records</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $totalRecords; ?></p>
                    </div>
                    <div class="bg-yellow-100 p-4 rounded-full">
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <!-- This Month -->
            <div class="bg-white rounded-xl shadow-md p-6 fade-in hover:shadow-lg transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium mb-1">This Month</p>
                        <p class="text-3xl font-bold text-gray-800">
                            <?php 
                            $thisMonth = date('Y-m');
                            $monthCount = 0;
                            foreach ($records as $record) {
                                if (strpos($record['date'], $thisMonth) === 0) {
                                    $monthCount++;
                                }
                            }
                            echo $monthCount;
                            ?>
                        </p>
                    </div>
                    <div class="bg-blue-100 p-4 rounded-full">
                        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <!-- Today -->
            <div class="bg-white rounded-xl shadow-md p-6 fade-in hover:shadow-lg transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium mb-1">Today</p>
                        <p class="text-3xl font-bold text-gray-800">
                            <?php 
                            $today = date('Y-m-d');
                            $todayCount = 0;
                            foreach ($records as $record) {
                                if ($record['date'] === $today) {
                                    $todayCount++;
                                }
                            }
                            echo $todayCount;
                            ?>
                        </p>
                    </div>
                    <div class="bg-green-100 p-4 rounded-full">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <!-- Total Oil Liters -->
            <div class="bg-white rounded-xl shadow-md p-6 fade-in hover:shadow-lg transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium mb-1">Total Oil Used</p>
                        <p class="text-3xl font-bold text-red-600"><?php echo number_format($totalLiters, 1); ?> L</p>
                    </div>
                    <div class="bg-red-100 p-4 rounded-full">
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <!-- Average Per Day -->
            <div class="bg-white rounded-xl shadow-md p-6 fade-in hover:shadow-lg transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium mb-1">Avg. Per Day</p>
                        <p class="text-3xl font-bold text-yellow-600"><?php echo number_format($avgLitersPerDay, 1); ?> L</p>
                    </div>
                    <div class="bg-yellow-100 p-4 rounded-full">
                        <svg class="w-8 h-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
        </div>
        
        <!-- Action Bar -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
            <div class="flex-1">
                <h2 class="text-2xl font-bold text-gray-800">Oil Change Records</h2>
            </div>
            
            <button onclick="openModal()" class="bg-gradient-to-r from-red-600 to-yellow-500 text-white px-6 py-3 rounded-lg font-semibold hover:from-red-700 hover:to-yellow-600 transition shadow-lg flex items-center space-x-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>New Record</span>
            </button>
        </div>
        
        <!-- Search and Filter Bar -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-6 fade-in">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                
                <!-- Search Input -->
                <div class="lg:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        Search
                    </label>
                    <input type="text" id="searchInput" placeholder="Search by station, oil type, changed by, or reason..." class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                </div>
                
                <!-- Filter by Station -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        Station
                    </label>
                    <select id="filterStation" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                        <option value="">All Stations</option>
                        <?php foreach ($masterData['stations'] as $station): ?>
                        <option value="<?php echo htmlspecialchars($station); ?>"><?php echo htmlspecialchars($station); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Filter by Oil Type -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                        </svg>
                        Oil Type
                    </label>
                    <select id="filterOilType" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                        <option value="">All Types</option>
                        <?php foreach ($masterData['oilTypes'] as $oilType): ?>
                        <option value="<?php echo htmlspecialchars($oilType); ?>"><?php echo htmlspecialchars($oilType); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
            </div>
            
            <!-- Date Range Filter -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        From Date
                    </label>
                    <input type="date" id="filterDateFrom" max="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        To Date
                    </label>
                    <input type="date" id="filterDateTo" max="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                </div>
                
                <div class="flex items-end">
                    <button onclick="clearFilters()" class="w-full px-4 py-2.5 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition font-medium flex items-center justify-center space-x-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        <span>Clear Filters</span>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Records Table -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden fade-in">
            <div id="tableContainer" class="overflow-x-auto">
                <table class="w-full">
                    <colgroup>
                        <col style="width: 15%;">
                        <col style="width: 15%;">
                        <col style="width: 12%;">
                        <col style="width: 10%;">
                        <col style="width: 10%;">
                        <col style="width: 18%;">
                        <col style="width: 10%;">
                    </colgroup>
                    <thead class="bg-gray-50 border-b border-gray-200 sticky top-0 z-10">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider bg-gray-50">Date</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider bg-gray-50">Station</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider bg-gray-50">Oil Type</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider bg-gray-50">Quantity (L)</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider bg-gray-50">Usage Hours</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider bg-gray-50">Changed By</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider bg-gray-50">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody" class="divide-y divide-gray-200">
                        <?php if (empty($records)): ?>
                        <tr class="no-results-row">
                            <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                <svg class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                </svg>
                                <p class="text-lg font-medium">No records found</p>
                                <p class="text-sm mt-1">Click "New Record" to add your first oil change record</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($records as $record): ?>
                            <tr class="data-row hover:bg-gray-50 transition" 
                                data-date="<?php echo htmlspecialchars($record['date']); ?>"
                                data-station="<?php echo htmlspecialchars($record['station']); ?>"
                                data-oil-type="<?php echo htmlspecialchars($record['oil_type']); ?>"
                                data-changed-by="<?php echo htmlspecialchars($record['changed_by']); ?>"
                                data-reason="<?php echo htmlspecialchars($record['reason']); ?>"
                                data-search="<?php echo htmlspecialchars(strtolower($record['date'] . ' ' . $record['station'] . ' ' . $record['oil_type'] . ' ' . $record['changed_by'] . ' ' . $record['reason'])); ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo date('M d, Y', strtotime($record['date'])); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo date('h:i A', strtotime($record['created_at'])); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($record['station']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-amber-100 text-amber-800">
                                        <?php echo htmlspecialchars($record['oil_type']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($record['quantity']); ?> L
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($record['previous_usage_hours']); ?> hrs
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-8 w-8 bg-yellow-100 rounded-full flex items-center justify-center">
                                            <span class="text-red-600 font-semibold text-xs">
                                                <?php echo strtoupper(substr($record['changed_by'], 0, 2)); ?>
                                            </span>
                                        </div>
                                        <div class="ml-3">
                                            <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($record['changed_by']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <button onclick="viewRecord(<?php echo htmlspecialchars(json_encode($record)); ?>)" class="text-blue-600 hover:text-blue-800 mr-3" title="View Details">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </button>
                                    <button onclick="confirmDelete(<?php echo $record['id']; ?>)" class="text-red-600 hover:text-red-800" title="Delete">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- No Results Message (Hidden by default) -->
            <div id="noResultsMessage" class="hidden px-6 py-8 text-center text-gray-500">
                <svg class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <p class="text-lg font-medium">No records match your filters</p>
                <p class="text-sm mt-1">Try adjusting your search or filter criteria</p>
                <button onclick="clearFilters()" class="mt-4 px-6 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-medium">
                    Clear All Filters
                </button>
            </div>
            
            <!-- Pagination Controls -->
            <div id="paginationControls" class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                    <!-- Page Info -->
                    <div class="text-sm text-gray-700">
                        Showing <span id="pageInfo" class="font-semibold">1-10 of 50</span> records
                    </div>
                    
                    <!-- Pagination Buttons -->
                    <div class="flex items-center space-x-2">
                        <button id="firstPageBtn" onclick="goToPage(1)" class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition disabled:opacity-50 disabled:cursor-not-allowed" title="First Page">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
                            </svg>
                        </button>
                        <button id="prevPageBtn" onclick="previousPage()" class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition disabled:opacity-50 disabled:cursor-not-allowed" title="Previous Page">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                            </svg>
                        </button>
                        
                        <div id="pageNumbers" class="flex items-center space-x-1">
                            <!-- Page numbers will be inserted here -->
                        </div>
                        
                        <button id="nextPageBtn" onclick="nextPage()" class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition disabled:opacity-50 disabled:cursor-not-allowed" title="Next Page">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </button>
                        <button id="lastPageBtn" onclick="goToLastPage()" class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition disabled:opacity-50 disabled:cursor-not-allowed" title="Last Page">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
    </main>
    
    <!-- Create Record Modal -->
    <div id="createModal" class="modal">
        <div class="modal-content bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="gradient-bg text-white px-6 py-4 rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-bold">New Oil Change Record</h3>
                    <button onclick="closeModal()" class="text-white hover:text-gray-200 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            <form id="createRecordForm" method="POST" action="dashboard.php" class="p-6">
                <input type="hidden" name="action" value="create">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    
                    <!-- Date -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Date *</label>
                        <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                    </div>
                    
                    <!-- Frying Station -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Frying Station *</label>
                        <select name="station" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                            <option value="">Select Station</option>
                            <?php foreach ($masterData['stations'] as $station): ?>
                            <option value="<?php echo htmlspecialchars($station); ?>"><?php echo htmlspecialchars($station); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Oil Type -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Oil Type *</label>
                        <select name="oil_type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                            <option value="">Select Oil Type</option>
                            <?php foreach ($masterData['oilTypes'] as $oilType): ?>
                            <option value="<?php echo htmlspecialchars($oilType); ?>"><?php echo htmlspecialchars($oilType); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Quantity -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Quantity (Liters) *</label>
                        <input type="number" name="quantity" min="0" step="0.1" required placeholder="e.g., 15" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                    </div>
                    
                    <!-- Previous Usage Hours -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Previous Usage Hours *</label>
                        <input type="number" name="previous_usage_hours" min="0" step="0.5" required placeholder="e.g., 8" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                    </div>
                    
                    <!-- Changed By -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Changed By *</label>
                        <?php if (!empty($masterData['staffNames'])): ?>
                        <select name="changed_by" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                            <option value="">Select Staff</option>
                            <?php foreach ($masterData['staffNames'] as $staffName): ?>
                            <option value="<?php echo htmlspecialchars($staffName); ?>"><?php echo htmlspecialchars($staffName); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php else: ?>
                        <input type="text" name="changed_by" required placeholder="Employee Name" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition">
                        <p class="text-xs text-gray-500 mt-1">💡 Add staff names to Master Data sheet to use dropdown</p>
                        <?php endif; ?>
                    </div>
                    
                </div>
                
                <!-- Reason -->
                <div class="mt-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Reason for Change *</label>
                    <textarea name="reason" rows="3" required placeholder="e.g., Regular maintenance, Oil darkened, Exceeded usage time..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition"></textarea>
                </div>
                
                <!-- Buttons -->
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeModal()" id="cancelButton" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition font-medium">
                        Cancel
                    </button>
                    <button type="submit" id="submitButton" class="px-6 py-2 bg-gradient-to-r from-red-600 to-yellow-500 text-white rounded-lg hover:from-red-700 hover:to-yellow-600 transition font-medium shadow-lg flex items-center justify-center">
                        <span id="buttonText">Create Record</span>
                        <span id="buttonSpinner" class="hidden ml-2">
                            <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </span>
                    </button>
                </div>
                
            </form>
        </div>
    </div>
    
    <!-- View Record Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="gradient-bg text-white px-6 py-4 rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-bold">Oil Change Record Details</h3>
                    <button onclick="closeViewModal()" class="text-white hover:text-gray-200 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            <div id="viewModalContent" class="p-6">
                <!-- Content will be populated by JavaScript -->
            </div>
        </div>
    </div>
    
    <script>
        // Pagination Configuration
        let currentPage = 1;
        let recordsPerPage = 5;
        let allRows = [];
        let filteredRows = [];
        
        // Search and Filter Functions
        function filterRecords() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const filterStation = document.getElementById('filterStation').value.toLowerCase();
            const filterOilType = document.getElementById('filterOilType').value.toLowerCase();
            const filterDateFrom = document.getElementById('filterDateFrom').value;
            const filterDateTo = document.getElementById('filterDateTo').value;
            
            const rows = document.querySelectorAll('.data-row');
            allRows = Array.from(rows);
            filteredRows = [];
            let visibleCount = 0;
            
            rows.forEach(row => {
                const searchData = row.getAttribute('data-search');
                const rowDate = row.getAttribute('data-date');
                const rowStation = row.getAttribute('data-station').toLowerCase();
                const rowOilType = row.getAttribute('data-oil-type').toLowerCase();
                
                // Check search term
                const matchesSearch = searchTerm === '' || searchData.includes(searchTerm);
                
                // Check station filter
                const matchesStation = filterStation === '' || rowStation === filterStation;
                
                // Check oil type filter
                const matchesOilType = filterOilType === '' || rowOilType === filterOilType;
                
                // Check date range
                let matchesDateRange = true;
                if (filterDateFrom && rowDate < filterDateFrom) {
                    matchesDateRange = false;
                }
                if (filterDateTo && rowDate > filterDateTo) {
                    matchesDateRange = false;
                }
                
                // Filter logic
                if (matchesSearch && matchesStation && matchesOilType && matchesDateRange) {
                    filteredRows.push(row);
                    visibleCount++;
                }
            });
            
            // Reset pagination
            currentPage = 1;
            applyPagination();
            
            // Show/hide no results message
            const noResultsMessage = document.getElementById('noResultsMessage');
            const tableBody = document.getElementById('tableBody');
            
            if (visibleCount === 0 && totalRecords > 0) {
                noResultsMessage.classList.remove('hidden');
                tableBody.style.display = 'none';
            } else {
                noResultsMessage.classList.add('hidden');
                tableBody.style.display = '';
            }
        }
        
        // Apply pagination display
        function applyPagination() {
            // Hide all rows first
            allRows.forEach(row => {
                row.style.display = 'none';
            });
            
            // Calculate pagination
            const totalRecords = filteredRows.length;
            let totalPages = 1;
            let startIndex = 0;
            let endIndex = totalRecords;
            
            if (recordsPerPage !== 'all') {
                const perPage = parseInt(recordsPerPage);
                totalPages = Math.ceil(totalRecords / perPage);
                
                // Ensure current page is within bounds
                if (currentPage > totalPages) currentPage = totalPages;
                if (currentPage < 1) currentPage = 1;
                
                startIndex = (currentPage - 1) * perPage;
                endIndex = Math.min(startIndex + perPage, totalRecords);
            }
            
            // Show only current page rows
            const rowsToShow = filteredRows.slice(startIndex, endIndex);
            rowsToShow.forEach(row => {
                row.style.display = '';
            });
            
            // Update UI
            updatePaginationControls(totalPages, startIndex, endIndex, totalRecords);
        }
        
        // Update pagination controls
        function updatePaginationControls(totalPages, startIndex, endIndex, totalRecords) {
            const paginationControls = document.getElementById('paginationControls');
            const pageInfo = document.getElementById('pageInfo');
            const pageNumbers = document.getElementById('pageNumbers');
            const firstPageBtn = document.getElementById('firstPageBtn');
            const prevPageBtn = document.getElementById('prevPageBtn');
            const nextPageBtn = document.getElementById('nextPageBtn');
            const lastPageBtn = document.getElementById('lastPageBtn');
            
            // Hide pagination if showing all records or no records
            if (recordsPerPage === 'all' || totalRecords === 0) {
                paginationControls.style.display = 'none';
                return;
            }
            
            paginationControls.style.display = 'block';
            
            // Update page info
            const start = totalRecords > 0 ? startIndex + 1 : 0;
            pageInfo.textContent = `${start}-${endIndex} of ${totalRecords}`;
            
            // Update button states
            firstPageBtn.disabled = currentPage === 1;
            prevPageBtn.disabled = currentPage === 1;
            nextPageBtn.disabled = currentPage === totalPages;
            lastPageBtn.disabled = currentPage === totalPages;
            
            // Generate page numbers
            pageNumbers.innerHTML = '';
            const maxVisiblePages = 5;
            let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
            let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
            
            // Adjust if we're near the end
            if (endPage - startPage < maxVisiblePages - 1) {
                startPage = Math.max(1, endPage - maxVisiblePages + 1);
            }
            
            for (let i = startPage; i <= endPage; i++) {
                const pageBtn = document.createElement('button');
                pageBtn.textContent = i;
                pageBtn.className = i === currentPage 
                    ? 'px-3 py-2 bg-red-600 text-white rounded-lg font-semibold'
                    : 'px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition';
                pageBtn.onclick = () => goToPage(i);
                pageNumbers.appendChild(pageBtn);
            }
        }
        
        // Pagination navigation functions
        function goToPage(page) {
            currentPage = page;
            applyPagination();
            scrollToTop();
        }
        
        function nextPage() {
            currentPage++;
            applyPagination();
            scrollToTop();
        }
        
        function previousPage() {
            currentPage--;
            applyPagination();
            scrollToTop();
        }
        
        function goToLastPage() {
            const totalRecords = filteredRows.length;
            const perPage = parseInt(recordsPerPage);
            currentPage = Math.ceil(totalRecords / perPage);
            applyPagination();
            scrollToTop();
        }
        
        function scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        function clearFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('filterStation').value = '';
            document.getElementById('filterOilType').value = '';
            document.getElementById('filterDateFrom').value = '';
            document.getElementById('filterDateTo').value = '';
            filterRecords();
            showInfo('All filters cleared');
        }
        
        // Add event listeners for real-time filtering
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize pagination
            const rows = document.querySelectorAll('.data-row');
            allRows = Array.from(rows);
            filteredRows = Array.from(rows);
            applyPagination();
            
            // Add filter event listeners
            document.getElementById('searchInput').addEventListener('input', filterRecords);
            document.getElementById('filterStation').addEventListener('change', filterRecords);
            document.getElementById('filterOilType').addEventListener('change', filterRecords);
            document.getElementById('filterDateFrom').addEventListener('change', filterRecords);
            document.getElementById('filterDateTo').addEventListener('change', filterRecords);
            
            // Setup form submit handler for loading state
            setupFormSubmitHandler();
            
            // Hide page loader after everything is ready
            setTimeout(function() {
                document.getElementById('pageLoader').classList.add('hide');
            }, 300);
        });
        
        // Also hide loader on window load as fallback
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.getElementById('pageLoader').classList.add('hide');
            }, 500);
        });
        
        function openModal() {
            document.getElementById('createModal').classList.add('active');
            document.body.style.overflow = 'hidden';
            // Reset form and button state when opening
            resetFormState();
        }
        
        function closeModal() {
            document.getElementById('createModal').classList.remove('active');
            document.body.style.overflow = 'auto';
            // Reset form and button state when closing
            resetFormState();
        }
        
        // Form submit handler with loading state
        function setupFormSubmitHandler() {
            const form = document.getElementById('createRecordForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    // Show loading state
                    setButtonLoading(true);
                    
                    // Optional: Validate form before showing loading
                    // If validation fails, prevent submit and reset button
                    if (!form.checkValidity()) {
                        e.preventDefault();
                        setButtonLoading(false);
                        return false;
                    }
                    
                    // Form is valid, let it submit (loading state will show)
                    // The page will redirect, so loading state persists until redirect
                });
            }
        }
        
        // Set button loading state
        function setButtonLoading(isLoading) {
            const submitButton = document.getElementById('submitButton');
            const cancelButton = document.getElementById('cancelButton');
            const buttonText = document.getElementById('buttonText');
            const buttonSpinner = document.getElementById('buttonSpinner');
            
            if (isLoading) {
                // Show loading state
                submitButton.disabled = true;
                cancelButton.disabled = true;
                buttonText.textContent = 'Creating...';
                buttonSpinner.classList.remove('hidden');
                submitButton.classList.add('opacity-75', 'cursor-not-allowed');
            } else {
                // Reset to normal state
                submitButton.disabled = false;
                cancelButton.disabled = false;
                buttonText.textContent = 'Create Record';
                buttonSpinner.classList.add('hidden');
                submitButton.classList.remove('opacity-75', 'cursor-not-allowed');
            }
        }
        
        // Reset form and button state
        function resetFormState() {
            const form = document.getElementById('createRecordForm');
            if (form) {
                form.reset();
                // Reset date to today
                const dateInput = form.querySelector('input[name="date"]');
                if (dateInput) {
                    dateInput.value = '<?php echo date('Y-m-d'); ?>';
                }
            }
            setButtonLoading(false);
        }
        
        function viewRecord(record) {
            const content = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-500 font-medium">Date</p>
                            <p class="text-base text-gray-900 font-semibold mt-1">${new Date(record.date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 font-medium">Time Recorded</p>
                            <p class="text-base text-gray-900 font-semibold mt-1">${new Date(record.created_at).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })}</p>
                        </div>
                    </div>
                    
                    <hr class="border-gray-200">
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-500 font-medium">Frying Station</p>
                            <p class="text-base text-gray-900 font-semibold mt-1">${record.station}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 font-medium">Oil Type</p>
                            <p class="text-base text-gray-900 font-semibold mt-1">
                                <span class="px-3 py-1 bg-amber-100 text-amber-800 rounded-full text-sm">${record.oil_type}</span>
                            </p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-500 font-medium">Quantity</p>
                            <p class="text-base text-gray-900 font-semibold mt-1">${record.quantity} Liters</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 font-medium">Previous Usage Hours</p>
                            <p class="text-base text-gray-900 font-semibold mt-1">${record.previous_usage_hours} Hours</p>
                        </div>
                    </div>
                    
                    <hr class="border-gray-200">
                    
                    <div>
                        <p class="text-sm text-gray-500 font-medium">Reason for Change</p>
                        <p class="text-base text-gray-900 mt-1">${record.reason}</p>
                    </div>
                    
                    <div>
                        <p class="text-sm text-gray-500 font-medium">Changed By</p>
                        <div class="flex items-center mt-2">
                            <div class="flex-shrink-0 h-10 w-10 bg-yellow-100 rounded-full flex items-center justify-center">
                                <span class="text-red-600 font-semibold">${record.changed_by.substring(0, 2).toUpperCase()}</span>
                            </div>
                            <p class="text-base text-gray-900 font-semibold ml-3">${record.changed_by}</p>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end mt-6">
                    <button onclick="closeViewModal()" class="px-6 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition font-medium">
                        Close
                    </button>
                </div>
            `;
            
            document.getElementById('viewModalContent').innerHTML = content;
            document.getElementById('viewModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        function confirmDelete(id) {
            // Create custom delete confirmation modal
            const modal = document.createElement('div');
            modal.id = 'deleteConfirmModal';
            modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4';
            modal.innerHTML = `
                <div class="bg-white rounded-xl shadow-2xl max-w-md w-full p-6 transform transition-all">
                    <div class="flex items-center justify-center w-16 h-16 mx-auto mb-4 bg-red-100 rounded-full">
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 text-center mb-2">Confirm Delete</h3>
                    <p class="text-gray-600 text-center mb-6">Are you sure you want to delete this oil change record? This action cannot be undone.</p>
                    <div class="flex gap-3">
                        <button onclick="closeDeleteModal()" class="flex-1 px-4 py-3 bg-gray-200 text-gray-800 rounded-lg font-semibold hover:bg-gray-300 transition-colors duration-200">
                            Cancel
                        </button>
                        <button id="confirmDeleteBtn" onclick="proceedDelete(${id})" class="flex-1 px-4 py-3 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg font-semibold hover:from-red-700 hover:to-red-800 transition-all duration-200 shadow-lg hover:shadow-xl disabled:opacity-50 disabled:cursor-not-allowed">
                            Delete
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            document.body.style.overflow = 'hidden';
            
            // Add fade-in animation
            setTimeout(() => {
                modal.style.opacity = '1';
            }, 10);
        }
        
        function closeDeleteModal() {
            const modal = document.getElementById('deleteConfirmModal');
            if (modal) {
                modal.style.opacity = '0';
                setTimeout(() => {
                    modal.remove();
                    document.body.style.overflow = 'auto';
                }, 200);
            }
        }
        
        function proceedDelete(id) {
            // Add loading state to delete button
            const deleteBtn = event.target;
            deleteBtn.disabled = true;
            deleteBtn.innerHTML = `
                <svg class="animate-spin h-5 w-5 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            `;
            
            // Proceed with deletion
            window.location.href = 'dashboard.php?delete=' + id;
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const createModal = document.getElementById('createModal');
            const viewModal = document.getElementById('viewModal');
            if (event.target == createModal) {
                closeModal();
            }
            if (event.target == viewModal) {
                closeViewModal();
            }
        }
    </script>
    
</body>
</html>
