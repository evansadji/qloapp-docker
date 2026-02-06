<?php
/**
 * 2023-2025 Your Company
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 */

class HotelChannel extends ObjectModel
{
    /** @var int Channel ID */
    public $id_hotel_channel;

    /** @var string Channel name */
    public $name;

    /** @var string Channel type (traveloka, tiketcom, etc.) */
    public $channel_type;

    /** @var string API Key */
    public $api_key;

    /** @var string API Secret */
    public $api_secret;

    /** @var bool Active status */
    public $is_active = true;

    /** @var string Additional settings in JSON format */
    public $additional_settings;

    /** @var string Creation date */
    public $date_add;

    /** @var string Last update date */
    public $date_upd;

    /**
     * @see ObjectModel::$definition
     */
    public static $definition = [
        'table' => 'hotel_channel',
        'primary' => 'id_hotel_channel',
        'fields' => [
            'name' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 64],
            'channel_type' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 32],
            'api_key' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'api_secret' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'is_active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool', 'required' => true],
            'additional_settings' => ['type' => self::TYPE_STRING, 'validate' => 'isJson'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
        ],
    ];

    /**
     * Get all active channels
     *
     * @param bool $activeOnly Whether to return only active channels
     * @return array|false|mysqli_result|PDOStatement|resource|null
     * @throws PrestaShopDatabaseException
     */
    public static function getChannels($activeOnly = true)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from(self::$definition['table']);
        
        if ($activeOnly) {
            $sql->where('is_active = 1');
        }
        
        $sql->orderBy('name ASC');
        
        return Db::getInstance()->executeS($sql);
    }

    /**
     * Get channel by type
     *
     * @param string $type Channel type (traveloka, tiketcom, etc.)
     * @param bool $activeOnly Whether to check if channel is active
     * @return false|self
     */
    public static function getByType($type, $activeOnly = true)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from(self::$definition['table']);
        $sql->where('channel_type = \'' . pSQL($type) . '\'');
        
        if ($activeOnly) {
            $sql->where('is_active = 1');
        }
        
        $result = Db::getInstance()->getRow($sql);
        
        if (!$result) {
            return false;
        }
        
        $channel = new self();
        $channel->hydrate($result);
        
        return $channel;
    }

    /**
     * Get additional settings as array
     *
     * @return array
     */
    public function getAdditionalSettings()
    {
        if (empty($this->additional_settings)) {
            return [];
        }
        
        return json_decode($this->additional_settings, true) ?: [];
    }

    /**
     * Set additional settings from array
     *
     * @param array $settings
     * @return bool
     */
    public function setAdditionalSettings($settings)
    {
        $this->additional_settings = json_encode($settings);
        return $this->update();
    }

    /**
     * Log an action for this channel
     *
     * @param string $action Action name
     * @param string $status Status (success, error, warning, etc.)
     * @param string|null $message Log message
     * @param array|null $data Additional data to log
     * @return bool
     */
    public function log($action, $status = 'info', $message = null, $data = null)
    {
        return Db::getInstance()->insert('hotel_channel_log', [
            'id_hotel_channel' => (int)$this->id,
            'channel_type' => pSQL($this->channel_type),
            'action' => pSQL($action),
            'status' => pSQL($status),
            'message' => $message ? pSQL($message) : null,
            'data' => $data ? pSQL(json_encode($data)) : null,
            'date_add' => date('Y-m-d H:i:s'),
        ]);
    }
}
