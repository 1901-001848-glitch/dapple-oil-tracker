<?php
/**
 * Google Sheets Helper Class
 * Handles all interactions with Google Sheets API
 */

class GoogleSheetsHelper {
    private $spreadsheetId;
    private $sheetName;
    private $credentialsFile;
    
    public function __construct($spreadsheetId, $sheetName, $credentialsFile) {
        $this->spreadsheetId = $spreadsheetId;
        $this->sheetName = $sheetName;
        $this->credentialsFile = $credentialsFile;
    }
    
    /**
     * Get OAuth2 access token using service account
     */
    private function getAccessToken() {
        if (!file_exists($this->credentialsFile)) {
            throw new Exception("Credentials file not found: " . $this->credentialsFile);
        }
        
        $credentials = json_decode(file_get_contents($this->credentialsFile), true);
        
        // Create JWT
        $now = time();
        $jwt = [
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now
        ];
        
        // Encode JWT
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $payload = $this->base64UrlEncode(json_encode($jwt));
        $signature = '';
        
        openssl_sign(
            $header . '.' . $payload,
            $signature,
            $credentials['private_key'],
            'SHA256'
        );
        
        $signatureEncoded = $this->base64UrlEncode($signature);
        $jwtToken = $header . '.' . $payload . '.' . $signatureEncoded;
        
        // Exchange JWT for access token
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwtToken
        ]));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("Failed to get access token: " . $response);
        }
        
        $tokenData = json_decode($response, true);
        return $tokenData['access_token'];
    }
    
    /**
     * Base64 URL encode
     */
    private function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    /**
     * Make API request to Google Sheets
     */
    private function makeRequest($method, $url, $data = null) {
        $accessToken = $this->getAccessToken();
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ]);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception("cURL Error: " . $curlError);
        }
        
        if ($httpCode >= 400) {
            $errorDetails = json_decode($response, true);
            $errorMessage = "API request failed (HTTP $httpCode): ";
            
            if (isset($errorDetails['error']['message'])) {
                $errorMessage .= $errorDetails['error']['message'];
            } else {
                $errorMessage .= $response;
            }
            
            // Add helpful hints based on error code
            if ($httpCode == 403) {
                $errorMessage .= " | HINT: Make sure you shared the Google Sheet with the service account email and enabled Google Sheets API";
            } elseif ($httpCode == 404) {
                $errorMessage .= " | HINT: Check if Spreadsheet ID is correct and sheet tab name is exactly 'Oil Changes'";
            }
            
            throw new Exception($errorMessage);
        }
        
        return json_decode($response, true);
    }
    
    /**
     * Initialize sheet with headers if empty
     */
    public function initializeSheet() {
        $headers = [
            ['ID', 'Date', 'Station', 'Oil Type', 'Quantity (L)', 'Usage Hours', 'Reason', 'Changed By', 'Created At']
        ];
        
        try {
            $this->appendRows($headers);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get all records from sheet
     */
    public function getAllRecords() {
        try {
            $range = urlencode($this->sheetName . '!A2:I');
            $url = "https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}/values/{$range}";
            
            $response = $this->makeRequest('GET', $url);
            
            if (!isset($response['values'])) {
                return [];
            }
            
            $records = [];
            foreach ($response['values'] as $row) {
                if (count($row) >= 9) {
                    $records[] = [
                        'id' => $row[0] ?? '',
                        'date' => $row[1] ?? '',
                        'station' => $row[2] ?? '',
                        'oil_type' => $row[3] ?? '',
                        'quantity' => $row[4] ?? '',
                        'previous_usage_hours' => $row[5] ?? '',
                        'reason' => $row[6] ?? '',
                        'changed_by' => $row[7] ?? '',
                        'created_at' => $row[8] ?? ''
                    ];
                }
            }
            
            return array_reverse($records); // Most recent first
        } catch (Exception $e) {
            error_log("Error getting records: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Add new record to sheet
     */
    public function addRecord($record) {
        try {
            $values = [[
                $record['id'],
                $record['date'],
                $record['station'],
                $record['oil_type'],
                $record['quantity'],
                $record['previous_usage_hours'],
                $record['reason'],
                $record['changed_by'],
                $record['created_at']
            ]];
            
            return $this->appendRows($values);
        } catch (Exception $e) {
            error_log("Error adding record: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Append rows to sheet
     */
    private function appendRows($values) {
        $range = urlencode($this->sheetName . '!A:I');
        $url = "https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}/values/{$range}:append?valueInputOption=RAW";
        
        $data = [
            'values' => $values
        ];
        
        $this->makeRequest('POST', $url, $data);
        return true;
    }
    
    /**
     * Delete record by ID
     */
    public function deleteRecord($id) {
        try {
            // Get all rows to find the row number
            $range = urlencode($this->sheetName . '!A:A');
            $url = "https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}/values/{$range}";
            $response = $this->makeRequest('GET', $url);
            
            if (!isset($response['values'])) {
                return false;
            }
            
            // Find row with matching ID
            $rowIndex = -1;
            foreach ($response['values'] as $index => $row) {
                if (isset($row[0]) && $row[0] == $id) {
                    $rowIndex = $index;
                    break;
                }
            }
            
            if ($rowIndex === -1) {
                return false;
            }
            
            // Delete the row
            $url = "https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}:batchUpdate";
            $data = [
                'requests' => [
                    [
                        'deleteDimension' => [
                            'range' => [
                                'sheetId' => 0, // First sheet
                                'dimension' => 'ROWS',
                                'startIndex' => $rowIndex,
                                'endIndex' => $rowIndex + 1
                            ]
                        ]
                    ]
                ]
            ];
            
            $this->makeRequest('POST', $url, $data);
            return true;
        } catch (Exception $e) {
            error_log("Error deleting record: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get next ID
     */
    public function getNextId() {
        try {
            $range = urlencode($this->sheetName . '!A:A');
            $url = "https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}/values/{$range}";
            $response = $this->makeRequest('GET', $url);
            
            if (!isset($response['values']) || count($response['values']) <= 1) {
                return 1;
            }
            
            $maxId = 0;
            foreach ($response['values'] as $row) {
                if (isset($row[0]) && is_numeric($row[0])) {
                    $maxId = max($maxId, (int)$row[0]);
                }
            }
            
            return $maxId + 1;
        } catch (Exception $e) {
            return 1;
        }
    }
    
    /**
     * Check if sheet is accessible
     */
    public function testConnection() {
        try {
            $range = urlencode($this->sheetName . '!A1');
            $url = "https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}/values/{$range}";
            $this->makeRequest('GET', $url);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get master data from Master Data sheet
     * Returns arrays of stations, oil types, and staff names
     */
    public function getMasterData() {
        try {
            $range = urlencode('Master Data!A2:C100');
            $url = "https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}/values/{$range}";
            $response = $this->makeRequest('GET', $url);
            
            $stations = [];
            $oilTypes = [];
            $staffNames = [];
            
            if (isset($response['values'])) {
                foreach ($response['values'] as $row) {
                    // Column A: Frying Stations
                    if (isset($row[0]) && !empty(trim($row[0]))) {
                        $station = trim($row[0]);
                        if (!in_array($station, $stations)) {
                            $stations[] = $station;
                        }
                    }
                    
                    // Column B: Oil Types
                    if (isset($row[1]) && !empty(trim($row[1]))) {
                        $oilType = trim($row[1]);
                        if (!in_array($oilType, $oilTypes)) {
                            $oilTypes[] = $oilType;
                        }
                    }
                    
                    // Column C: Staff Names
                    if (isset($row[2]) && !empty(trim($row[2]))) {
                        $staffName = trim($row[2]);
                        if (!in_array($staffName, $staffNames)) {
                            $staffNames[] = $staffName;
                        }
                    }
                }
            }
            
            // Sort arrays
            sort($stations);
            sort($oilTypes);
            sort($staffNames);
            
            return [
                'stations' => $stations,
                'oilTypes' => $oilTypes,
                'staffNames' => $staffNames
            ];
        } catch (Exception $e) {
            // Return default values if Master Data sheet doesn't exist
            return [
                'stations' => ['Station 1', 'Station 2', 'Station 3', 'Station 4', 'Station 5'],
                'oilTypes' => ['Palm Oil', 'Vegetable Oil', 'Canola Oil', 'Sunflower Oil'],
                'staffNames' => []
            ];
        }
    }
}
?>
