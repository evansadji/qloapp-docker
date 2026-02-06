<?php
/**
 * Test script untuk testing koneksi ke channels
 * 
 * Usage: php tests/TestConnection.php
 */

require_once dirname(__FILE__) . '/../../../config/config.inc.php';
require_once dirname(__FILE__) . '/../../../init.php';
require_once dirname(__FILE__) . '/../services/ChannelServiceFactory.php';
require_once dirname(__FILE__) . '/../models/Channel.php';

class TestConnection
{
    public static function run()
    {
        echo "=== Channel Connection Test ===\n\n";

        // Get all active channels
        $channels = HotelChannel::getChannels(true);

        if (!$channels) {
            echo "No active channels found.\n";
            return;
        }

        foreach ($channels as $channelData) {
            echo "Testing {$channelData['name']} ({$channelData['channel_type']})...\n";
            
            try {
                $channel = new HotelChannel($channelData['id_hotel_channel']);
                $service = ChannelServiceFactory::createFromChannel($channel);

                // Test connection
                echo "  - Testing connection... ";
                if ($service->testConnection()) {
                    echo "✓ SUCCESS\n";
                } else {
                    echo "✗ FAILED: " . $service->getLastError() . "\n";
                    continue;
                }

                // Get hotels
                echo "  - Fetching hotels... ";
                $hotels = $service->getHotels();
                echo "✓ Found " . count($hotels) . " hotels\n";

                // Get room types for first hotel
                if (!empty($hotels)) {
                    $firstHotel = $hotels[0];
                    $hotelId = $firstHotel['id'] ?? $firstHotel['hotel_id'] ?? null;
                    
                    if ($hotelId) {
                        echo "  - Fetching room types for hotel {$hotelId}... ";
                        $rooms = $service->getRoomTypes($hotelId);
                        echo "✓ Found " . count($rooms) . " room types\n";

                        // Display room types
                        if (!empty($rooms)) {
                            echo "    Room types:\n";
                            foreach (array_slice($rooms, 0, 3) as $room) {
                                $roomId = $room['id'] ?? $room['room_id'] ?? 'N/A';
                                $roomName = $room['name'] ?? $room['room_name'] ?? 'Unknown';
                                echo "      - {$roomId}: {$roomName}\n";
                            }
                            if (count($rooms) > 3) {
                                echo "      ... and " . (count($rooms) - 3) . " more\n";
                            }
                        }
                    }
                }

                echo "  ✓ All tests passed for {$channelData['name']}\n\n";

            } catch (Exception $e) {
                echo "  ✗ ERROR: " . $e->getMessage() . "\n\n";
            }
        }

        echo "=== Test completed ===\n";
    }

    public static function testWebhook($channelType, $samplePayload)
    {
        echo "=== Testing Webhook Handler ===\n\n";
        
        require_once dirname(__FILE__) . '/../services/WebhookHandler.php';
        
        $handler = new WebhookHandler($channelType);
        
        echo "Channel: {$channelType}\n";
        echo "Payload: " . json_encode($samplePayload, JSON_PRETTY_PRINT) . "\n\n";
        
        $result = $handler->handle(json_encode($samplePayload), []);
        
        echo "Result: " . json_encode($result, JSON_PRETTY_PRINT) . "\n";
        echo "\n=== Webhook test completed ===\n";
    }
}

// Run tests
if (php_sapi_name() === 'cli') {
    TestConnection::run();
    
    // Uncomment to test webhook
    /*
    $sampleBooking = [
        'event_type' => 'booking.created',
        'booking' => [
            'booking_id' => 'TEST123',
            'hotel_id' => 'HOTEL001',
            'room_id' => 'ROOM001',
            'guest_name' => 'John Doe',
            'guest_email' => 'john@example.com',
            'check_in' => '2024-01-15',
            'check_out' => '2024-01-17',
            'num_rooms' => 1,
            'num_guests' => 2,
            'total_amount' => 1000000,
            'currency' => 'IDR',
            'status' => 'confirmed',
        ]
    ];
    
    TestConnection::testWebhook('traveloka', $sampleBooking);
    */
} else {
    echo "This script must be run from command line.";
}
