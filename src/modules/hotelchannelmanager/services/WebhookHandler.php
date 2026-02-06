<?php
/**
 * Webhook Handler untuk menerima notifikasi dari channels
 */

require_once _PS_MODULE_DIR_ . 'hotelchannelmanager/models/Channel.php';

class WebhookHandler
{
    private $channel;
    private $channelType;

    public function __construct($channelType)
    {
        $this->channelType = $channelType;
        $this->channel = HotelChannel::getByType($channelType, false);
    }

    /**
     * Handle incoming webhook
     */
    public function handle($payload, $headers = [])
    {
        try {
            // Validate signature
            if (!$this->validateSignature($payload, $headers)) {
                throw new Exception('Invalid signature');
            }

            // Parse payload
            $data = $this->parsePayload($payload);

            // Log incoming webhook
            $this->logWebhook('incoming', $data);

            // Route to appropriate handler
            $result = $this->routeWebhook($data);

            return [
                'success' => true,
                'message' => 'Webhook processed successfully',
                'data' => $result
            ];

        } catch (Exception $e) {
            $this->logWebhook('error', ['error' => $e->getMessage()]);
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Validate webhook signature
     */
    private function validateSignature($payload, $headers)
    {
        if (!$this->channel || !Validate::isLoadedObject($this->channel)) {
            return false;
        }

        switch ($this->channelType) {
            case 'traveloka':
                return $this->validateTravelokaSignature($payload, $headers);
            
            case 'tiketcom':
                return $this->validateTiketcomSignature($payload, $headers);
            
            default:
                return true; // Skip validation for unknown channels
        }
    }

    /**
     * Validate Traveloka signature
     */
    private function validateTravelokaSignature($payload, $headers)
    {
        $signature = $headers['X-Traveloka-Signature'] ?? '';
        
        if (empty($signature)) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $payload, $this->channel->api_secret);
        
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Validate Tiket.com signature
     */
    private function validateTiketcomSignature($payload, $headers)
    {
        $signature = $headers['X-Tiket-Signature'] ?? '';
        
        if (empty($signature)) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $payload, $this->channel->api_secret);
        
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Parse webhook payload
     */
    private function parsePayload($payload)
    {
        if (is_string($payload)) {
            return json_decode($payload, true);
        }
        
        return $payload;
    }

    /**
     * Route webhook to appropriate handler
     */
    private function routeWebhook($data)
    {
        $eventType = $data['event_type'] ?? $data['type'] ?? 'unknown';

        switch ($eventType) {
            case 'booking.created':
            case 'new_booking':
                return $this->handleNewBooking($data);
            
            case 'booking.cancelled':
            case 'cancel_booking':
                return $this->handleCancelBooking($data);
            
            case 'booking.modified':
            case 'modify_booking':
                return $this->handleModifyBooking($data);
            
            default:
                throw new Exception('Unknown event type: ' . $eventType);
        }
    }

    /**
     * Handle new booking
     */
    private function handleNewBooking($data)
    {
        $bookingData = $data['booking'] ?? $data['data'] ?? [];

        // Validate required fields
        $required = ['booking_id', 'hotel_id', 'room_id', 'check_in', 'check_out', 'guest_name'];
        foreach ($required as $field) {
            if (empty($bookingData[$field])) {
                throw new Exception("Missing required field: {$field}");
            }
        }

        // Check if booking already exists
        $existing = $this->getChannelBooking($bookingData['booking_id']);
        if ($existing) {
            throw new Exception('Booking already exists');
        }

        // Save booking to database
        $idBooking = $this->saveChannelBooking($bookingData);

        // Create order in PrestaShop
        $idOrder = $this->createOrder($bookingData);

        // Update booking with order ID
        if ($idOrder) {
            Db::getInstance()->update(
                'hotel_channel_booking',
                ['id_order' => (int)$idOrder],
                'id_hotel_channel_booking = ' . (int)$idBooking
            );
        }

        return [
            'id_booking' => $idBooking,
            'id_order' => $idOrder
        ];
    }

    /**
     * Handle cancel booking
     */
    private function handleCancelBooking($data)
    {
        $bookingId = $data['booking_id'] ?? $data['data']['booking_id'] ?? null;

        if (!$bookingId) {
            throw new Exception('Missing booking_id');
        }

        $booking = $this->getChannelBooking($bookingId);
        
        if (!$booking) {
            throw new Exception('Booking not found');
        }

        // Update booking status
        Db::getInstance()->update(
            'hotel_channel_booking',
            [
                'booking_status' => 'cancelled',
                'date_upd' => date('Y-m-d H:i:s')
            ],
            'id_hotel_channel_booking = ' . (int)$booking['id_hotel_channel_booking']
        );

        // Cancel order if exists
        if ($booking['id_order']) {
            $this->cancelOrder($booking['id_order']);
        }

        return ['status' => 'cancelled'];
    }

    /**
     * Handle modify booking
     */
    private function handleModifyBooking($data)
    {
        $bookingId = $data['booking_id'] ?? $data['data']['booking_id'] ?? null;

        if (!$bookingId) {
            throw new Exception('Missing booking_id');
        }

        $booking = $this->getChannelBooking($bookingId);
        
        if (!$booking) {
            throw new Exception('Booking not found');
        }

        $updateData = $data['booking'] ?? $data['data'] ?? [];

        // Update booking
        $updates = [
            'date_upd' => date('Y-m-d H:i:s')
        ];

        if (isset($updateData['check_in'])) {
            $updates['check_in'] = pSQL($updateData['check_in']);
        }
        if (isset($updateData['check_out'])) {
            $updates['check_out'] = pSQL($updateData['check_out']);
        }
        if (isset($updateData['num_rooms'])) {
            $updates['num_rooms'] = (int)$updateData['num_rooms'];
        }
        if (isset($updateData['num_guests'])) {
            $updates['num_guests'] = (int)$updateData['num_guests'];
        }

        Db::getInstance()->update(
            'hotel_channel_booking',
            $updates,
            'id_hotel_channel_booking = ' . (int)$booking['id_hotel_channel_booking']
        );

        return ['status' => 'modified'];
    }

    /**
     * Get channel booking by booking ID
     */
    private function getChannelBooking($bookingId)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('hotel_channel_booking');
        $sql->where('channel_booking_id = "' . pSQL($bookingId) . '"');
        $sql->where('id_hotel_channel = ' . (int)$this->channel->id);

        return Db::getInstance()->getRow($sql);
    }

    /**
     * Save channel booking to database
     */
    private function saveChannelBooking($bookingData)
    {
        $data = [
            'id_hotel_channel' => (int)$this->channel->id,
            'channel_booking_id' => pSQL($bookingData['booking_id']),
            'channel_hotel_id' => pSQL($bookingData['hotel_id']),
            'channel_room_id' => pSQL($bookingData['room_id']),
            'guest_name' => pSQL($bookingData['guest_name']),
            'guest_email' => pSQL($bookingData['guest_email'] ?? ''),
            'guest_phone' => pSQL($bookingData['guest_phone'] ?? ''),
            'check_in' => pSQL($bookingData['check_in']),
            'check_out' => pSQL($bookingData['check_out']),
            'num_rooms' => (int)($bookingData['num_rooms'] ?? 1),
            'num_guests' => (int)($bookingData['num_guests'] ?? 1),
            'total_amount' => (float)($bookingData['total_amount'] ?? 0),
            'currency' => pSQL($bookingData['currency'] ?? 'IDR'),
            'booking_status' => pSQL($bookingData['status'] ?? 'confirmed'),
            'booking_data' => pSQL(json_encode($bookingData)),
            'date_add' => date('Y-m-d H:i:s'),
            'date_upd' => date('Y-m-d H:i:s'),
        ];

        Db::getInstance()->insert('hotel_channel_booking', $data);
        
        return Db::getInstance()->Insert_ID();
    }

    /**
     * Create order in PrestaShop
     */
    private function createOrder($bookingData)
    {
        // TODO: Implement order creation logic
        // This is a placeholder - actual implementation depends on your hotel booking system
        return null;
    }

    /**
     * Cancel order
     */
    private function cancelOrder($idOrder)
    {
        // TODO: Implement order cancellation logic
        return true;
    }

    /**
     * Log webhook activity
     */
    private function logWebhook($action, $data)
    {
        if ($this->channel && Validate::isLoadedObject($this->channel)) {
            $this->channel->log(
                'webhook_' . $action,
                'info',
                'Webhook received',
                $data
            );
        }
    }
}
