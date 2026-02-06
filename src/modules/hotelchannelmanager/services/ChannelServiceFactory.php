<?php
/**
 * 2023-2025 Your Company
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 */

class ChannelServiceFactory
{
    /**
     * Create channel service instance
     *
     * @param string $channelType Channel type (traveloka, tiketcom, etc.)
     * @param array $config Channel configuration (api_key, api_secret, etc.)
     * @return ChannelServiceInterface
     * @throws Exception If channel type is not supported
     */
    public static function create($channelType, $config = [])
    {
        $channelType = strtolower($channelType);
        $className = ucfirst($channelType) . 'Service';
        $filePath = _PS_MODULE_DIR_ . "hotelchannelmanager/services/{$className}.php";
        
        if (!file_exists($filePath)) {
            throw new Exception("Channel type '{$channelType}' is not supported");
        }
        
        require_once $filePath;
        
        if (!class_exists($className) || !in_array('ChannelServiceInterface', class_implements($className))) {
            throw new Exception("Invalid service class for channel type '{$channelType}'");
        }
        
        // Extract required configuration
        $apiKey = $config['api_key'] ?? '';
        $apiSecret = $config['api_secret'] ?? '';
        
        return new $className($apiKey, $apiSecret);
    }
    
    /**
     * Create channel service from HotelChannel object
     *
     * @param HotelChannel $channel
     * @return ChannelServiceInterface
     * @throws Exception
     */
    public static function createFromChannel(HotelChannel $channel)
    {
        $config = [
            'api_key' => $channel->api_key,
            'api_secret' => $channel->api_secret,
            'additional_settings' => $channel->getAdditionalSettings(),
        ];
        
        return self::create($channel->channel_type, $config);
    }
    
    /**
     * Get list of supported channel types
     *
     * @return array
     */
    public static function getSupportedChannels()
    {
        $channels = [];
        $dir = _PS_MODULE_DIR_ . 'hotelchannelmanager/services/';
        
        if (!file_exists($dir) || !is_dir($dir)) {
            return $channels;
        }
        
        $files = scandir($dir);
        
        foreach ($files as $file) {
            if (preg_match('/([A-Za-z]+)Service\.php$/', $file, $matches)) {
                $channelType = strtolower($matches[1]);
                $channels[$channelType] = $matches[1];
            }
        }
        
        return $channels;
    }
}
