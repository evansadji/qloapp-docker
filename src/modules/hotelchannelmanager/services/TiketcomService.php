<?php
/**
 * 2023-2025 Your Company
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 */

require_once _PS_MODULE_DIR_ . 'hotelchannelmanager/services/ChannelServiceInterface.php';

class TiketcomService implements ChannelServiceInterface
{
    private $apiKey;
    private $apiSecret;
    private $lastError = '';
    private $apiUrl = 'https://api.tiket.com';
    private $timeout = 30;
    private $token = '';
    private $tokenExpiry = 0;

    /**
     * TiketcomService constructor.
     *
     * @param string $apiKey
     * @param string $apiSecret
     */
    public function __construct($apiKey, $apiSecret)
    {
        $this->apiKey = $apiKey;
        $this->apiSecret = $apiSecret;
    }

    /**
     * @inheritDoc
     */
    public function testConnection()
    {
        try {
            $this->ensureAuthenticated();
            $response = $this->makeRequest('GET', '/check_token');
            return isset($response['diagnostic']['status']) && $response['diagnostic']['status'] === 200;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * @inheritDoc
     */
    public function getHotels()
    {
        try {
            $this->ensureAuthenticated();
            $response = $this->makeRequest('GET', '/partner/hotel/fs/hotels', [
                'rows' => 100, // Max allowed by API
                'page' => 1
            ]);
            
            return $response['results']['result'] ?? [];
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * @inheritDoc
     */
    public function getRoomTypes($hotelId)
    {
        try {
            $this->ensureAuthenticated();
            $response = $this->makeRequest('GET', "/partner/hotel/fs/hotels/{$hotelId}/room-types");
            return $response['results']['result'] ?? [];
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * @inheritDoc
     */
    public function getRoomRatesAndAvailability($hotelId, $roomTypeId, $startDate, $endDate)
    {
        try {
            $this->ensureAuthenticated();
            
            $params = [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'room_id' => $roomTypeId
            ];
            
            $response = $this->makeRequest(
                'GET',
                "/partner/hotel/fs/hotels/{$hotelId}/room-availability",
                $params
            );
            
            return $response['results']['result'] ?? [];
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * @inheritDoc
     */
    public function updateRates($hotelId, $roomTypeId, $rates)
    {
        try {
            $this->ensureAuthenticated();
            
            $data = [
                'room_id' => $roomTypeId,
                'rates' => $rates
            ];
            
            $response = $this->makeRequest(
                'POST',
                "/partner/hotel/fs/hotels/{$hotelId}/update-rates",
                [],
                $data
            );
            
            return isset($response['diagnostic']['status']) && $response['diagnostic']['status'] === 200;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * @inheritDoc
     */
    public function updateAvailability($hotelId, $roomTypeId, $availability)
    {
        try {
            $this->ensureAuthenticated();
            
            $data = [
                'room_id' => $roomTypeId,
                'availability' => $availability
            ];
            
            $response = $this->makeRequest(
                'POST',
                "/partner/hotel/fs/hotels/{$hotelId}/update-availability",
                [],
                $data
            );
            
            return isset($response['diagnostic']['status']) && $response['diagnostic']['status'] === 200;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * @inheritDoc
     */
    public function createBooking($bookingData)
    {
        try {
            $this->ensureAuthenticated();
            
            $response = $this->makeRequest(
                'POST',
                '/partner/hotel/fs/booking/create',
                [],
                $bookingData
            );
            
            return $response['results']['booking_id'] ?? false;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * @inheritDoc
     */
    public function cancelBooking($bookingId)
    {
        try {
            $this->ensureAuthenticated();
            
            $response = $this->makeRequest(
                'POST',
                "/partner/hotel/fs/booking/{$bookingId}/cancel"
            );
            
            return isset($response['diagnostic']['status']) && $response['diagnostic']['status'] === 200;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * @inheritDoc
     */
    public function getBooking($bookingId)
    {
        try {
            $this->ensureAuthenticated();
            
            $response = $this->makeRequest(
                'GET',
                "/partner/hotel/fs/booking/{$bookingId}"
            );
            
            return $response['results']['booking'] ?? false;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * @inheritDoc
     */
    public function getChannelName()
    {
        return 'Tiket.com';
    }

    /**
     * @inheritDoc
     */
    public function getLastError()
    {
        return $this->lastError;
    }

    /**
     * Ensure we have a valid authentication token
     *
     * @throws Exception
     */
    private function ensureAuthenticated()
    {
        if ($this->token && $this->tokenExpiry > time() + 60) {
            return; // Token masih valid
        }

        $ch = curl_init("https://api.tiket.com/apiv1/payexpress");
        
        $params = [
            'method' => 'getToken',
            'secretkey' => $this->apiSecret,
            'output' => 'json'
        ];
        
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($params),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded',
            ],
            CURLOPT_TIMEOUT => $this->timeout,
        ]);

        $response = curl_exec($ch);
        
        if (curl_errno($ch)) {
            throw new Exception('Authentication failed: ' . curl_error($ch));
        }
        
        $result = json_decode($response, true);
        
        if (!isset($result['token'])) {
            throw new Exception('Failed to get authentication token');
        }
        
        $this->token = $result['token'];
        $this->tokenExpiry = time() + 3600; // Token biasanya berlaku 1 jam
    }

    /**
     * Make API request to Tiket.com
     *
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param string $endpoint API endpoint
     * @param array $params Query parameters
     * @param array $data Request body data
     * @return array
     * @throws Exception
     */
    private function makeRequest($method, $endpoint, $params = [], $data = [])
    {
        $this->ensureAuthenticated();
        
        // Tambahkan token ke parameter
        $params['token'] = $this->token;
        $params['output'] = 'json';
        
        $url = rtrim($this->apiUrl, '/') . $endpoint;
        
        // Tambahkan query parameters untuk GET request
        if ($method === 'GET' && !empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $ch = curl_init($url);
        
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
        ];

        // Tambahkan data untuk POST/PUT request
        if (in_array($method, ['POST', 'PUT']) && !empty($data)) {
            $jsonData = json_encode($data);
            $options[CURLOPT_POSTFIELDS] = $jsonData;
            $headers[] = 'Content-Length: ' . strlen($jsonData);
        } elseif ($method === 'GET' && !empty($data)) {
            // Untuk GET, tambahkan data ke URL
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($data);
        }
        
        curl_setopt_array($ch, $options);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            throw new Exception('Curl error: ' . curl_error($ch));
        }

        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($httpCode >= 400) {
            $errorMsg = $result['diagnostic']['error_msgs'] ?? 'Unknown error';
            throw new Exception("API Error ({$httpCode}): " . print_r($errorMsg, true));
        }
        
        return $result;
    }
}
