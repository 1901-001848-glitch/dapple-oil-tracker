<?php
/**
 * Google Sheets Configuration
 * 
 * Instructions to setup:
 * 1. Go to https://console.cloud.google.com/
 * 2. Create a new project or select existing one
 * 3. Enable Google Sheets API
 * 4. Create Service Account credentials
 * 5. Download the JSON key file and save it as 'credentials.json' in this directory
 * 6. Create a Google Sheet and share it with the service account email
 * 7. Copy the Spreadsheet ID from the URL and paste below
 */

// Google Sheets Configuration
define('GOOGLE_SHEETS_SPREADSHEET_ID', '104kpyOxoiMpvUsdtgXmtmRxv_1gH0oLlt1EIlowL5RI');
define('GOOGLE_SHEETS_CREDENTIALS_FILE', __DIR__ . '/credentials.json');
define('GOOGLE_SHEETS_SHEET_NAME', 'Oil Changes'); // The name of the sheet tab

// Application Configuration
define('APP_NAME', "D'Apple Fried Chicken - Oil Change Tracking");
define('TIMEZONE', 'Asia/Jakarta'); // Adjust to your timezone

// Set timezone
date_default_timezone_set(TIMEZONE);
?>
