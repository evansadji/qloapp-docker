<?php
/**
 * Channel Booking Model
 */

class HotelChannelBooking extends ObjectModel
{
    public $id_hotel_channel_booking;
    public $id_hotel_channel;
    public $id_order;
    public $channel_booking_id;
    public $channel_hotel_id;
    public $channel_room_id;
    public $guest_name;
    public $guest_email;
    public $guest_phone;
    public $check_in;
    public $check_out;
    public $num_rooms = 1;
    public $num_guests = 1;
    public $total_amount;
    public $currency;
    public $booking_status;
    public $booking_data;
    public $date_add;
    public $date_upd;

    public static $definition = [
        'table' => 'hotel_channel_booking',
        'primary' => 'id_hotel_channel_booking',
        'fields' => [
            'id_hotel_channel' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'id_order' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId'],
            'channel_booking_id' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'required' => true, 'size' => 128],
            'channel_hotel_id' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'required' => true, 'size' => 128],
            'channel_room_id' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'required' => true, 'size' => 128],
            'guest_name' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'required' => true, 'size' => 255],
            'guest_email' => ['type' => self::TYPE_STRING, 'validate' => 'isEmail', 'size' => 255],
            'guest_phone' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 64],
            'check_in' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'required' => true],
            'check_out' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'required' => true],
            'num_rooms' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'num_guests' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'total_amount' => ['type' => self::TYPE_FLOAT, 'validate' => 'isPrice', 'required' => true],
            'currency' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'required' => true, 'size' => 3],
            'booking_status' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'required' => true, 'size' => 32],
            'booking_data' => ['type' => self::TYPE_STRING, 'validate' => 'isString'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
        ],
    ];

    /**
     * Get bookings by channel
     */
    public static function getByChannel($idChannel, $status = null, $limit = null)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('hotel_channel_booking');
        $sql->where('id_hotel_channel = ' . (int)$idChannel);
        
        if ($status) {
            $sql->where('booking_status = "' . pSQL($status) . '"');
        }
        
        $sql->orderBy('date_add DESC');
        
        if ($limit) {
            $sql->limit((int)$limit);
        }
        
        return Db::getInstance()->executeS($sql);
    }

    /**
     * Get booking by channel booking ID
     */
    public static function getByChannelBookingId($idChannel, $channelBookingId)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('hotel_channel_booking');
        $sql->where('id_hotel_channel = ' . (int)$idChannel);
        $sql->where('channel_booking_id = "' . pSQL($channelBookingId) . '"');
        
        return Db::getInstance()->getRow($sql);
    }

    /**
     * Get bookings by date range
     */
    public static function getByDateRange($startDate, $endDate, $idChannel = null)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('hotel_channel_booking');
        $sql->where('check_in >= "' . pSQL($startDate) . '"');
        $sql->where('check_out <= "' . pSQL($endDate) . '"');
        
        if ($idChannel) {
            $sql->where('id_hotel_channel = ' . (int)$idChannel);
        }
        
        $sql->orderBy('check_in ASC');
        
        return Db::getInstance()->executeS($sql);
    }

    /**
     * Get booking statistics
     */
    public static function getStatistics($idChannel = null, $startDate = null, $endDate = null)
    {
        $sql = new DbQuery();
        $sql->select('
            COUNT(*) as total_bookings,
            SUM(CASE WHEN booking_status = "confirmed" THEN 1 ELSE 0 END) as confirmed,
            SUM(CASE WHEN booking_status = "cancelled" THEN 1 ELSE 0 END) as cancelled,
            SUM(total_amount) as total_revenue,
            currency
        ');
        $sql->from('hotel_channel_booking');
        
        if ($idChannel) {
            $sql->where('id_hotel_channel = ' . (int)$idChannel);
        }
        
        if ($startDate) {
            $sql->where('check_in >= "' . pSQL($startDate) . '"');
        }
        
        if ($endDate) {
            $sql->where('check_out <= "' . pSQL($endDate) . '"');
        }
        
        $sql->groupBy('currency');
        
        return Db::getInstance()->executeS($sql);
    }

    /**
     * Get booking data as array
     */
    public function getBookingData()
    {
        if (empty($this->booking_data)) {
            return [];
        }
        
        return json_decode($this->booking_data, true) ?: [];
    }
}
