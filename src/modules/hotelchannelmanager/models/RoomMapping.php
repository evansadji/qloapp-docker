<?php
/**
 * Room Mapping Model
 */

class HotelRoomMapping extends ObjectModel
{
    public $id_hotel_room_mapping;
    public $id_hotel_channel;
    public $id_product;
    public $channel_hotel_id;
    public $channel_room_id;
    public $channel_room_name;
    public $is_active = true;
    public $date_add;
    public $date_upd;

    public static $definition = [
        'table' => 'hotel_room_mapping',
        'primary' => 'id_hotel_room_mapping',
        'fields' => [
            'id_hotel_channel' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'id_product' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'channel_hotel_id' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'required' => true, 'size' => 128],
            'channel_room_id' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'required' => true, 'size' => 128],
            'channel_room_name' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'is_active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
        ],
    ];

    /**
     * Get mappings by channel
     */
    public static function getByChannel($idChannel, $activeOnly = true)
    {
        $sql = new DbQuery();
        $sql->select('rm.*, p.name as product_name, p.reference');
        $sql->from('hotel_room_mapping', 'rm');
        $sql->leftJoin('product_lang', 'pl', 'pl.id_product = rm.id_product AND pl.id_lang = ' . (int)Context::getContext()->language->id);
        $sql->leftJoin('product', 'p', 'p.id_product = rm.id_product');
        $sql->where('rm.id_hotel_channel = ' . (int)$idChannel);
        
        if ($activeOnly) {
            $sql->where('rm.is_active = 1');
        }
        
        return Db::getInstance()->executeS($sql);
    }

    /**
     * Get mapping by product
     */
    public static function getByProduct($idProduct, $idChannel = null)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('hotel_room_mapping');
        $sql->where('id_product = ' . (int)$idProduct);
        
        if ($idChannel) {
            $sql->where('id_hotel_channel = ' . (int)$idChannel);
        }
        
        $sql->where('is_active = 1');
        
        return Db::getInstance()->executeS($sql);
    }

    /**
     * Get mapping by channel room ID
     */
    public static function getByChannelRoomId($idChannel, $channelRoomId)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('hotel_room_mapping');
        $sql->where('id_hotel_channel = ' . (int)$idChannel);
        $sql->where('channel_room_id = "' . pSQL($channelRoomId) . '"');
        
        return Db::getInstance()->getRow($sql);
    }

    /**
     * Check if mapping exists
     */
    public static function mappingExists($idChannel, $channelRoomId)
    {
        $sql = new DbQuery();
        $sql->select('COUNT(*)');
        $sql->from('hotel_room_mapping');
        $sql->where('id_hotel_channel = ' . (int)$idChannel);
        $sql->where('channel_room_id = "' . pSQL($channelRoomId) . '"');
        
        return (bool)Db::getInstance()->getValue($sql);
    }

    /**
     * Get unmapped products
     */
    public static function getUnmappedProducts($idChannel)
    {
        $sql = 'SELECT p.id_product, pl.name, p.reference
                FROM ' . _DB_PREFIX_ . 'product p
                LEFT JOIN ' . _DB_PREFIX_ . 'product_lang pl ON (p.id_product = pl.id_product AND pl.id_lang = ' . (int)Context::getContext()->language->id . ')
                WHERE p.id_product NOT IN (
                    SELECT id_product 
                    FROM ' . _DB_PREFIX_ . 'hotel_room_mapping 
                    WHERE id_hotel_channel = ' . (int)$idChannel . '
                )
                AND p.active = 1
                ORDER BY pl.name';
        
        return Db::getInstance()->executeS($sql);
    }
}
