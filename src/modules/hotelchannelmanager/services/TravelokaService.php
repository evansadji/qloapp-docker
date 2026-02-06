<?php
/**
 * 2023-2025 Your Company
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 */

require_once _PS_MODULE_DIR_ . 'hotelchannelmanager/services/ChannelServiceInterface.php';

class TravelokaService implements ChannelServiceInterface
{
    private $apiKey;
    private $apiSecret;
    private $lastError = '';
    private $apiUrl = 'https://api.traveloka.com/v1';
    private $timeout = 30;

    /**
     * TravelokaService constructor.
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
            $response = $this->makeRequest('GET', '/test');
            return isset($response['status']) && $response['status'] === 'SUCCESS';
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
            $response = $this->makeRequest('GET', '/hotels');
            return $response['data'] ?? [];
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
            $response = $this->makeRequest('GET', "/hotels/{$hotelId}/room-types");
            return $response['data'] ?? [];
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
            $params = [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
            
            $response = $this->makeRequest(
                'GET',
                "/hotels/{$hotelId}/room-types/{$roomTypeId}/rates-availability",
                $params
            );
            
            return $response['data'] ?? [];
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
            $data = [
                'rates' => $rates
            ];
            
            $response = $this->makeRequest(
                'PUT',
                "/hotels/{$hotelId}/room-types/{$roomTypeId}/rates",
                [],
                $data
            );
            
            return isset($response['status']) && $response['status'] === 'SUCCESS';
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
            $data = [
                'availability' => $availability
            ];
            
            $response = $this->makeRequest(
                'PUT',
                "/hotels/{$hotelId}/room-types/{$roomTypeId}/availability",
                [],
                $data
            );
            
            return isset($response['status']) && $response['status'] === 'SUCCESS';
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
            $response = $this->makeRequest('POST', '/bookings', [], $bookingData);
            return $response['data']['booking_id'] ?? false;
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
            $response = $this->makeRequest('POST', "/bookings/{$bookingId}/cancel");
            return isset($response['status']) && $response['status'] === 'SUCCESS';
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
            $response = $this->makeRequest('GET', "/bookings/{$bookingId}");
            return $response['data'] ?? false;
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
        return 'Traveloka';
    }

    /**
     * @inheritDoc
     */
    public function getLastError()
    {
        return $this->lastError;
    }

    /**
     * Make API request to Traveloka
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
        $url = rtrim($this->apiUrl, '/') . $endpoint;
        
        // Add query parameters if any
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $ch = curl_init($url);
        
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-API-Key: ' . $this->apiKey,
            'X-API-Signature: ' . $this->generateSignature($method, $endpoint, $data),
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
        ]);

        if (!empty($data)) {
            $jsonData = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            $headers[] = 'Content-Length: ' . strlen($jsonData);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            throw new Exception('Curl error: ' . curl_error($ch));
        }

        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($httpCode >= 400) {
            $errorMsg = $result['message'] ?? 'Unknown error';
            throw new Exception("API Error ({$httpCode}): {$errorMsg}");
        }
        
        return $result;
    }

    /**
     * Generate API signature for authentication
     *
     * @param string $method
     * @param string $endpoint
     * @param array $data
     * @return string
     */
    private function generateSignature($method, $endpoint, $data = [])
    {
        $timestamp = time();
        $message = "{$method}\n{$endpoint}\n{$timestamp}\n";
        
        if (!empty($data)) {
            $message .= json_encode($data);
        }
        
        return hash_hmac('sha256', $message, $this->apiSecret);
    }
}
