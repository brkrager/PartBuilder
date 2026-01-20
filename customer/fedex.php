<?php
/**
 * FedEx API Integration for Rates and Transit Times
 */
class FedExAPI {
    private $apiKey;
    private $secretKey;
    private $baseUrl;
    private $accountNumber;
    private $accessToken;
    private $tokenExpiry;
    private $lastRequest = null;
    private $lastResponse = null;
    
    /**
     * Constructor
     * @param string $apiKey FedEx API Key (Client ID)
     * @param string $secretKey FedEx Secret Key (Client Secret)
     * @param string $accountNumber Your FedEx Account Number
     * @param bool $production Use production endpoint (false for test)
     */
    public function __construct($apiKey, $secretKey, $accountNumber, $production = false) {
        $this->apiKey = $apiKey;
        $this->secretKey = $secretKey;
        $this->accountNumber = $accountNumber;
        $this->baseUrl = $production 
            ? 'https://apis.fedex.com' 
            : 'https://apis-sandbox.fedex.com';
    }
    
    /**
     * Get last request for debugging
     * @return string|null Last request JSON
     */
    public function getLastRequest() {
        return $this->lastRequest;
    }
    
    /**
     * Get last response for debugging
     * @return string|null Last response body
     */
    public function getLastResponse() {
        return $this->lastResponse;
    }
    
    /**
     * Get OAuth access token
     * @return string Access token
     */
    private function getAccessToken() {
        // Check if we have a valid cached token
        if ($this->accessToken && time() < $this->tokenExpiry) {
            return $this->accessToken;
        }
        
        $url = $this->baseUrl . '/oauth/token';
        
        $postData = http_build_query([
            'grant_type' => 'client_credentials',
            'client_id' => $this->apiKey,
            'client_secret' => $this->secretKey
        ]);
        
        // Store token request for debugging
        $this->lastRequest = "Token Request:\n" . $postData;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        // Store token response for debugging
        $this->lastResponse = $response;
        
        if ($curlError) {
            throw new Exception("cURL Error getting token: " . $curlError);
        }
        
        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            $errorMsg = "Failed to get access token (HTTP $httpCode)";
            if ($errorData && isset($errorData['errors'])) {
                $errorMsg .= ": " . json_encode($errorData['errors']);
            } elseif ($errorData && isset($errorData['error_description'])) {
                $errorMsg .= ": " . $errorData['error_description'];
            } else {
                $errorMsg .= ": " . $response;
            }
            throw new Exception($errorMsg);
        }
        
        $data = json_decode($response, true);
        
        if (!isset($data['access_token'])) {
            throw new Exception("No access token in response: " . $response);
        }
        
        $this->accessToken = $data['access_token'];
        // Set expiry to 5 minutes before actual expiry for safety
        $this->tokenExpiry = time() + $data['expires_in'] - 300;
        
        return $this->accessToken;
    }
    
    /**
     * Get shipping rates
     * @param array $shipment Shipment details
     * @return array Rate response
     */
    public function getRates($shipment) {
        $token = $this->getAccessToken();
        $url = $this->baseUrl . '/rate/v1/rates/quotes';
        
        $payload = [
            'accountNumber' => [
                'value' => $this->accountNumber
            ],
            'requestedShipment' => [
                'shipper' => [
                    'address' => [
                        'postalCode' => $shipment['origin_zip'],
                        'countryCode' => $shipment['origin_country']
                    ]
                ],
                'recipient' => [
                    'address' => [
                        'postalCode' => $shipment['dest_zip'],
                        'countryCode' => $shipment['dest_country'],
                        'residential' => $shipment['is_residential'] ?? false
                    ]
                ],
                'pickupType' => 'USE_SCHEDULED_PICKUP',
                'rateRequestType' => ['ACCOUNT', 'LIST'],
                'requestedPackageLineItems' => []
            ]
        ];
        
        // Add packages
        foreach ($shipment['packages'] as $package) {
            $payload['requestedShipment']['requestedPackageLineItems'][] = [
                'weight' => [
                    'units' => $package['weight_unit'] ?? 'LB',
                    'value' => $package['weight']
                ],
                'dimensions' => [
                    'length' => $package['length'],
                    'width' => $package['width'],
                    'height' => $package['height'],
                    'units' => $package['dimension_unit'] ?? 'IN'
                ]
            ];
        }
        
        return $this->makeRequest($url, $payload, $token);
    }
    
    /**
     * Get transit times
     * @param array $shipment Shipment details
     * @return array Transit time response
     */
    public function getTransitTimes($shipment) {
        $token = $this->getAccessToken();
        $url = $this->baseUrl . '/rate/v1/rates/quotes';
        
        $payload = [
            'accountNumber' => [
                'value' => $this->accountNumber
            ],
            'requestedShipment' => [
                'shipper' => [
                    'address' => [
                        'postalCode' => $shipment['origin_zip'],
                        'countryCode' => $shipment['origin_country']
                    ]
                ],
                'recipient' => [
                    'address' => [
                        'postalCode' => $shipment['dest_zip'],
                        'countryCode' => $shipment['dest_country']
                    ]
                ],
                'pickupType' => 'USE_SCHEDULED_PICKUP',
                'shipDateStamp' => date('Y-m-d'),
                'requestedPackageLineItems' => [
                    [
                        'weight' => [
                            'units' => 'LB',
                            'value' => $shipment['weight'] ?? 1
                        ]
                    ]
                ]
            ]
        ];
        
        return $this->makeRequest($url, $payload, $token);
    }
    
    /**
     * Make API request
     * @param string $url API endpoint
     * @param array $payload Request payload
     * @param string $token Access token
     * @return array Response data
     */
    private function makeRequest($url, $payload, $token) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
            'X-locale: en_US'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL Error: " . $error);
        }
        
        $data = json_decode($response, true);
        
        if ($httpCode !== 200) {
            throw new Exception("API Error: " . json_encode($data));
        }
        
        return $data;
    }
    
    /**
     * Test connection and credentials
     * @return array Test results
     */
    public function testConnection() {
        $results = [
            'curl_enabled' => false,
            'ssl_enabled' => false,
            'can_connect' => false,
            'token_obtained' => false,
            'errors' => []
        ];
        
        // Test 1: Check if cURL is enabled
        if (function_exists('curl_version')) {
            $results['curl_enabled'] = true;
            $curlVersion = curl_version();
            $results['curl_version'] = $curlVersion['version'];
            $results['ssl_version'] = $curlVersion['ssl_version'];
        } else {
            $results['errors'][] = "cURL extension is not enabled";
            return $results;
        }
        
        // Test 2: Check SSL support
        $curlVersion = curl_version();
        if ($curlVersion['features'] & CURL_VERSION_SSL) {
            $results['ssl_enabled'] = true;
        } else {
            $results['errors'][] = "SSL support is not enabled in cURL";
        }
        
        // Test 3: Test connectivity to FedEx
        try {
            $ch = curl_init($this->baseUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode > 0) {
                $results['can_connect'] = true;
            } else {
                $results['errors'][] = "Cannot connect to FedEx API endpoint";
            }
        } catch (Exception $e) {
            $results['errors'][] = "Connection test failed: " . $e->getMessage();
        }
        
        // Test 4: Try to get access token
        try {
            $token = $this->getAccessToken();
            if (!empty($token)) {
                $results['token_obtained'] = true;
                $results['token_preview'] = substr($token, 0, 20) . "...";
            }
        } catch (Exception $e) {
            $results['errors'][] = "Token request failed: " . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Parse rates from API response
     * @param array $response API response
     * @return array Formatted rates
     */
    public function parseRates($response) {
        $rates = [];
        
        if (isset($response['output']['rateReplyDetails'])) {
            foreach ($response['output']['rateReplyDetails'] as $rate) {
                $serviceType = $rate['serviceType'] ?? 'Unknown';
                $serviceName = $rate['serviceName'] ?? $serviceType;
                
                if (isset($rate['ratedShipmentDetails'][0])) {
                    $details = $rate['ratedShipmentDetails'][0];
                    $totalCharge = $details['totalNetCharge'] ?? 0;
                    $currency = $details['currency'] ?? 'USD';
                    
                    // Get delivery date if available
                    $deliveryDate = null;
                    if (isset($rate['commit']['dateDetail']['dayFormat'])) {
                        $deliveryDate = $rate['commit']['dateDetail']['dayFormat'];
                    }
                    
                    $rates[] = [
                        'service_code' => $serviceType,
                        'service_name' => $serviceName,
                        'total_charge' => $totalCharge,
                        'currency' => $currency,
                        'delivery_date' => $deliveryDate,
                        'delivery_days' => $rate['commit']['businessDays'] ?? null
                    ];
                }
            }
        }
        
        return $rates;
    }
}


class FedExRateCache {
    private $cacheDir;
    private $cacheDuration;
    private $cacheMethod;
    
    /**
     * Constructor
     * @param string $cacheMethod 'file', 'session', 'database', or 'memcached'
     * @param int $cacheDuration Cache duration in seconds (default: 1 hour)
     * @param string $cacheDir Directory for file cache (only used if method is 'file')
     */
    public function __construct($cacheMethod = 'file', $cacheDuration = 3600, $cacheDir = null) {
        $this->cacheMethod = $cacheMethod;
        $this->cacheDuration = $cacheDuration;
        
        if ($cacheMethod === 'file') {
            $this->cacheDir = $cacheDir ?: sys_get_temp_dir() . '/fedex_cache';
            
            // Create cache directory if it doesn't exist
            if (!is_dir($this->cacheDir)) {
                mkdir($this->cacheDir, 0755, true);
            }
        }
        
        if ($cacheMethod === 'session' && session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Generate a unique cache key for a shipment
     * @param array $shipment Shipment details
     * @return string Cache key
     */
    public function generateCacheKey($shipment) {
        // Create a normalized array with only relevant data
        $keyData = [
            'origin_zip' => $shipment['origin_zip'],
            'origin_country' => $shipment['origin_country'],
            'dest_zip' => $shipment['dest_zip'],
            'dest_country' => $shipment['dest_country'],
            'is_residential' => $shipment['is_residential'] ?? false,
            'rate_type' => $shipment['rate_type'] ?? ['LIST'],
            'packages' => $shipment['packages']
        ];
        
        // Sort to ensure consistent keys
        ksort($keyData);
        
        // Create hash of the data
        return 'fedex_rates_' . md5(json_encode($keyData));
    }
    
    /**
     * Get cached rates
     * @param string $cacheKey Cache key
     * @return array|null Cached rates or null if not found/expired
     */
    public function get($cacheKey) {
        switch ($this->cacheMethod) {
            case 'file':
                return $this->getFromFile($cacheKey);
            
            case 'session':
                return $this->getFromSession($cacheKey);
            
            case 'database':
                return $this->getFromDatabase($cacheKey);
            
            case 'memcached':
                return $this->getFromMemcached($cacheKey);
            
            default:
                return null;
        }
    }
    
    /**
     * Store rates in cache
     * @param string $cacheKey Cache key
     * @param array $rates Rates to cache
     * @return bool Success
     */
    public function set($cacheKey, $rates) {
        switch ($this->cacheMethod) {
            case 'file':
                return $this->setToFile($cacheKey, $rates);
            
            case 'session':
                return $this->setToSession($cacheKey, $rates);
            
            case 'database':
                return $this->setToDatabase($cacheKey, $rates);
            
            case 'memcached':
                return $this->setToMemcached($cacheKey, $rates);
            
            default:
                return false;
        }
    }
    
    /**
     * Clear expired cache entries
     * @return int Number of entries cleared
     */
    public function clearExpired() {
        switch ($this->cacheMethod) {
            case 'file':
                return $this->clearExpiredFiles();
            
            case 'session':
                return $this->clearExpiredSession();
            
            case 'database':
                return $this->clearExpiredDatabase();
            
            default:
                return 0;
        }
    }
    
    /**
     * Clear all cache
     * @return bool Success
     */
    public function clearAll() {
        switch ($this->cacheMethod) {
            case 'file':
                return $this->clearAllFiles();
            
            case 'session':
                return $this->clearAllSession();
            
            case 'database':
                return $this->clearAllDatabase();
            
            default:
                return false;
        }
    }
    
    // ==================== FILE CACHE METHODS ====================
    
    private function getFromFile($cacheKey) {
        $cacheFile = $this->cacheDir . '/' . $cacheKey . '.json';
        
        if (!file_exists($cacheFile)) {
            return null;
        }
        
        $cacheData = json_decode(file_get_contents($cacheFile), true);
        
        // Check if expired
        if ($cacheData['expires'] < time()) {
            unlink($cacheFile);
            return null;
        }
        
        return $cacheData['rates'];
    }
    
    private function setToFile($cacheKey, $rates) {
        $cacheFile = $this->cacheDir . '/' . $cacheKey . '.json';
        
        $cacheData = [
            'rates' => $rates,
            'cached_at' => time(),
            'expires' => time() + $this->cacheDuration
        ];
        
        return file_put_contents($cacheFile, json_encode($cacheData)) !== false;
    }
    
    private function clearExpiredFiles() {
        $cleared = 0;
        $files = glob($this->cacheDir . '/fedex_rates_*.json');
        
        foreach ($files as $file) {
            $cacheData = json_decode(file_get_contents($file), true);
            if ($cacheData['expires'] < time()) {
                unlink($file);
                $cleared++;
            }
        }
        
        return $cleared;
    }
    
    private function clearAllFiles() {
        $files = glob($this->cacheDir . '/fedex_rates_*.json');
        foreach ($files as $file) {
            unlink($file);
        }
        return true;
    }
    
    // ==================== SESSION CACHE METHODS ====================
    
    private function getFromSession($cacheKey) {
        if (!isset($_SESSION[$cacheKey])) {
            return null;
        }
        
        $cacheData = $_SESSION[$cacheKey];
        
        // Check if expired
        if ($cacheData['expires'] < time()) {
            unset($_SESSION[$cacheKey]);
            return null;
        }
        
        return $cacheData['rates'];
    }
    
    private function setToSession($cacheKey, $rates) {
        $_SESSION[$cacheKey] = [
            'rates' => $rates,
            'cached_at' => time(),
            'expires' => time() + $this->cacheDuration
        ];
        return true;
    }
    
    private function clearExpiredSession() {
        $cleared = 0;
        foreach ($_SESSION as $key => $data) {
            if (strpos($key, 'fedex_rates_') === 0) {
                if ($data['expires'] < time()) {
                    unset($_SESSION[$key]);
                    $cleared++;
                }
            }
        }
        return $cleared;
    }
    
    private function clearAllSession() {
        foreach ($_SESSION as $key => $data) {
            if (strpos($key, 'fedex_rates_') === 0) {
                unset($_SESSION[$key]);
            }
        }
        return true;
    }
    
    // ==================== DATABASE CACHE METHODS ====================
    
    private function getFromDatabase($cacheKey) {
        // Requires a database connection - implement based on your setup
        // Example for PDO:
        /*
        global $pdo; // Or however you access your database
        
        $stmt = $pdo->prepare("SELECT rates, expires_at FROM fedex_rate_cache WHERE cache_key = ?");
        $stmt->execute([$cacheKey]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$row || strtotime($row['expires_at']) < time()) {
            return null;
        }
        
        return json_decode($row['rates'], true);
        */
        
        return null; // Placeholder
    }
    
    private function setToDatabase($cacheKey, $rates) {
        // Example for PDO:
        /*
        global $pdo;
        
        $expiresAt = date('Y-m-d H:i:s', time() + $this->cacheDuration);
        
        $stmt = $pdo->prepare("
            INSERT INTO fedex_rate_cache (cache_key, rates, created_at, expires_at)
            VALUES (?, ?, NOW(), ?)
            ON DUPLICATE KEY UPDATE rates = ?, expires_at = ?
        ");
        
        $ratesJson = json_encode($rates);
        return $stmt->execute([$cacheKey, $ratesJson, $expiresAt, $ratesJson, $expiresAt]);
        */
        
        return false; // Placeholder
    }
    
    private function clearExpiredDatabase() {
        // Example:
        /*
        global $pdo;
        $stmt = $pdo->prepare("DELETE FROM fedex_rate_cache WHERE expires_at < NOW()");
        $stmt->execute();
        return $stmt->rowCount();
        */
        
        return 0; // Placeholder
    }
    
    private function clearAllDatabase() {
        // Example:
        /*
        global $pdo;
        $stmt = $pdo->prepare("DELETE FROM fedex_rate_cache");
        return $stmt->execute();
        */
        
        return false; // Placeholder
    }
    
    // ==================== MEMCACHED METHODS ====================
    
    private function getFromMemcached($cacheKey) {
        if (!class_exists('Memcached')) {
            return null;
        }
        
        static $memcached = null;
        if ($memcached === null) {
            $memcached = new Memcached();
            $memcached->addServer('localhost', 11211);
        }
        
        $rates = $memcached->get($cacheKey);
        return $rates !== false ? $rates : null;
    }
    
    private function setToMemcached($cacheKey, $rates) {
        if (!class_exists('Memcached')) {
            return false;
        }
        
        static $memcached = null;
        if ($memcached === null) {
            $memcached = new Memcached();
            $memcached->addServer('localhost', 11211);
        }
        
        return $memcached->set($cacheKey, $rates, $this->cacheDuration);
    }
}


?>