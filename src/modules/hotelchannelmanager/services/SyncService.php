<?php
/**
 * Sync Service untuk sinkronisasi inventory dengan channels
 */

require_once _PS_MODULE_DIR_ . 'hotelchannelmanager/services/ChannelServiceFactory.php';
require_once _PS_MODULE_DIR_ . 'hotelchannelmanager/models/Channel.php';

class SyncService
{
    const SYNC_TYPE_RATE = 'rate';
    const SYNC_TYPE_AVAILABILITY = 'availability';
    const SYNC_TYPE_BOTH = 'both';
    
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_SUCCESS = 'success';
    const STATUS_FAILED = 'failed';
    
    const MAX_RETRY = 3;

    /**
     * Queue sync untuk rate update
     */
    public static function queueRateUpdate($idChannel, $idRoomMapping, $rates)
    {
        return self::addToQueue($idChannel, $idRoomMapping, self::SYNC_TYPE_RATE, [
            'rates' => $rates
        ]);
    }

    /**
     * Queue sync untuk availability update
     */
    public static function queueAvailabilityUpdate($idChannel, $idRoomMapping, $availability)
    {
        return self::addToQueue($idChannel, $idRoomMapping, self::SYNC_TYPE_AVAILABILITY, [
            'availability' => $availability
        ]);
    }

    /**
     * Tambah item ke sync queue
     */
    private static function addToQueue($idChannel, $idRoomMapping, $syncType, $data)
    {
        return Db::getInstance()->insert('hotel_sync_queue', [
            'id_hotel_channel' => (int)$idChannel,
            'id_hotel_room_mapping' => (int)$idRoomMapping,
            'sync_type' => pSQL($syncType),
            'sync_data' => pSQL(json_encode($data)),
            'status' => pSQL(self::STATUS_PENDING),
            'retry_count' => 0,
            'date_add' => date('Y-m-d H:i:s'),
            'date_upd' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Process pending sync queue
     */
    public static function processPendingQueue($limit = 10)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('hotel_sync_queue');
        $sql->where('status = "' . pSQL(self::STATUS_PENDING) . '"');
        $sql->where('retry_count < ' . (int)self::MAX_RETRY);
        $sql->orderBy('date_add ASC');
        $sql->limit($limit);

        $queue = Db::getInstance()->executeS($sql);

        if (!$queue) {
            return ['processed' => 0, 'success' => 0, 'failed' => 0];
        }

        $stats = ['processed' => 0, 'success' => 0, 'failed' => 0];

        foreach ($queue as $item) {
            $result = self::processQueueItem($item);
            $stats['processed']++;
            
            if ($result) {
                $stats['success']++;
            } else {
                $stats['failed']++;
            }
        }

        return $stats;
    }

    /**
     * Process single queue item
     */
    private static function processQueueItem($item)
    {
        // Update status ke processing
        self::updateQueueStatus($item['id_hotel_sync_queue'], self::STATUS_PROCESSING);

        try {
            // Get channel
            $channel = new HotelChannel($item['id_hotel_channel']);
            if (!Validate::isLoadedObject($channel) || !$channel->is_active) {
                throw new Exception('Channel not found or inactive');
            }

            // Get room mapping
            $roomMapping = self::getRoomMapping($item['id_hotel_room_mapping']);
            if (!$roomMapping) {
                throw new Exception('Room mapping not found');
            }

            // Create service
            $service = ChannelServiceFactory::createFromChannel($channel);
            
            // Parse sync data
            $syncData = json_decode($item['sync_data'], true);
            
            // Execute sync based on type
            $success = false;
            switch ($item['sync_type']) {
                case self::SYNC_TYPE_RATE:
                    $success = $service->updateRates(
                        $roomMapping['channel_hotel_id'],
                        $roomMapping['channel_room_id'],
                        $syncData['rates']
                    );
                    break;
                    
                case self::SYNC_TYPE_AVAILABILITY:
                    $success = $service->updateAvailability(
                        $roomMapping['channel_hotel_id'],
                        $roomMapping['channel_room_id'],
                        $syncData['availability']
                    );
                    break;
            }

            if ($success) {
                self::updateQueueStatus(
                    $item['id_hotel_sync_queue'],
                    self::STATUS_SUCCESS,
                    null,
                    date('Y-m-d H:i:s')
                );
                
                // Log success
                $channel->log(
                    'sync_' . $item['sync_type'],
                    'success',
                    'Successfully synced ' . $item['sync_type']
                );
                
                return true;
            } else {
                throw new Exception($service->getLastError() ?: 'Unknown error');
            }
            
        } catch (Exception $e) {
            // Increment retry count
            $retryCount = (int)$item['retry_count'] + 1;
            $status = $retryCount >= self::MAX_RETRY ? self::STATUS_FAILED : self::STATUS_PENDING;
            
            self::updateQueueStatus(
                $item['id_hotel_sync_queue'],
                $status,
                $e->getMessage(),
                null,
                $retryCount
            );
            
            // Log error
            if (isset($channel) && Validate::isLoadedObject($channel)) {
                $channel->log(
                    'sync_' . $item['sync_type'],
                    'error',
                    $e->getMessage(),
                    ['retry_count' => $retryCount]
                );
            }
            
            return false;
        }
    }

    /**
     * Update queue item status
     */
    private static function updateQueueStatus($idQueue, $status, $errorMsg = null, $dateProcessed = null, $retryCount = null)
    {
        $data = [
            'status' => pSQL($status),
            'date_upd' => date('Y-m-d H:i:s'),
        ];

        if ($errorMsg !== null) {
            $data['error_message'] = pSQL($errorMsg);
        }

        if ($dateProcessed !== null) {
            $data['date_processed'] = $dateProcessed;
        }

        if ($retryCount !== null) {
            $data['retry_count'] = (int)$retryCount;
        }

        return Db::getInstance()->update('hotel_sync_queue', $data, 'id_hotel_sync_queue = ' . (int)$idQueue);
    }

    /**
     * Get room mapping by ID
     */
    private static function getRoomMapping($idRoomMapping)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('hotel_room_mapping');
        $sql->where('id_hotel_room_mapping = ' . (int)$idRoomMapping);
        
        return Db::getInstance()->getRow($sql);
    }

    /**
     * Sync all active channels
     */
    public static function syncAllChannels($startDate, $endDate, $syncType = self::SYNC_TYPE_BOTH)
    {
        $channels = HotelChannel::getChannels(true);
        
        if (!$channels) {
            return false;
        }

        foreach ($channels as $channelData) {
            self::syncChannel($channelData['id_hotel_channel'], $startDate, $endDate, $syncType);
        }

        return true;
    }

    /**
     * Sync specific channel
     */
    public static function syncChannel($idChannel, $startDate, $endDate, $syncType = self::SYNC_TYPE_BOTH)
    {
        // Get all room mappings for this channel
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('hotel_room_mapping');
        $sql->where('id_hotel_channel = ' . (int)$idChannel);
        $sql->where('is_active = 1');
        
        $mappings = Db::getInstance()->executeS($sql);
        
        if (!$mappings) {
            return false;
        }

        foreach ($mappings as $mapping) {
            // Get product data
            $product = new Product($mapping['id_product']);
            
            if (!Validate::isLoadedObject($product)) {
                continue;
            }

            // Prepare sync data
            if ($syncType === self::SYNC_TYPE_RATE || $syncType === self::SYNC_TYPE_BOTH) {
                $rates = self::prepareRatesData($product, $startDate, $endDate);
                self::queueRateUpdate($idChannel, $mapping['id_hotel_room_mapping'], $rates);
            }

            if ($syncType === self::SYNC_TYPE_AVAILABILITY || $syncType === self::SYNC_TYPE_BOTH) {
                $availability = self::prepareAvailabilityData($product, $startDate, $endDate);
                self::queueAvailabilityUpdate($idChannel, $mapping['id_hotel_room_mapping'], $availability);
            }
        }

        return true;
    }

    /**
     * Prepare rates data from product
     */
    private static function prepareRatesData($product, $startDate, $endDate)
    {
        $rates = [];
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        
        while ($start <= $end) {
            $date = $start->format('Y-m-d');
            $rates[] = [
                'date' => $date,
                'rate' => $product->price,
                'currency' => Context::getContext()->currency->iso_code,
            ];
            $start->modify('+1 day');
        }

        return $rates;
    }

    /**
     * Prepare availability data from product
     */
    private static function prepareAvailabilityData($product, $startDate, $endDate)
    {
        $availability = [];
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        
        while ($start <= $end) {
            $date = $start->format('Y-m-d');
            $availability[] = [
                'date' => $date,
                'available' => StockAvailable::getQuantityAvailableByProduct($product->id),
            ];
            $start->modify('+1 day');
        }

        return $availability;
    }
}
