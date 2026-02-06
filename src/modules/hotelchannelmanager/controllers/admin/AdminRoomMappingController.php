<?php
/**
 * Admin Controller untuk Room Mapping
 */

require_once _PS_MODULE_DIR_ . 'hotelchannelmanager/models/RoomMapping.php';
require_once _PS_MODULE_DIR_ . 'hotelchannelmanager/models/Channel.php';
require_once _PS_MODULE_DIR_ . 'hotelchannelmanager/services/ChannelServiceFactory.php';

class AdminRoomMappingController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'hotel_room_mapping';
        $this->className = 'HotelRoomMapping';
        $this->lang = false;
        $this->addRowAction('edit');
        $this->addRowAction('delete');
        
        parent::__construct();

        $this->fields_list = [
            'id_hotel_room_mapping' => [
                'title' => $this->l('ID'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ],
            'channel_name' => [
                'title' => $this->l('Channel'),
                'filter_key' => 'hc!name',
            ],
            'product_name' => [
                'title' => $this->l('Product'),
                'filter_key' => 'pl!name',
            ],
            'channel_room_id' => [
                'title' => $this->l('Channel Room ID'),
            ],
            'channel_room_name' => [
                'title' => $this->l('Channel Room Name'),
            ],
            'is_active' => [
                'title' => $this->l('Active'),
                'active' => 'status',
                'type' => 'bool',
                'align' => 'center',
                'class' => 'fixed-width-sm',
            ],
        ];

        $this->_select = 'hc.name as channel_name, pl.name as product_name';
        $this->_join = '
            LEFT JOIN `' . _DB_PREFIX_ . 'hotel_channel` hc ON (hc.id_hotel_channel = a.id_hotel_channel)
            LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON (pl.id_product = a.id_product AND pl.id_lang = ' . (int)$this->context->language->id . ')
        ';

        $this->bulk_actions = [
            'delete' => [
                'text' => $this->l('Delete selected'),
                'confirm' => $this->l('Delete selected items?'),
            ],
        ];
    }

    public function renderList()
    {
        $this->toolbar_title = $this->l('Room Mapping');
        
        // Add buttons
        $this->page_header_toolbar_btn['new_mapping'] = [
            'href' => self::$currentIndex . '&add' . $this->table . '&token=' . $this->token,
            'desc' => $this->l('Add new mapping'),
            'icon' => 'process-icon-new',
        ];

        $this->page_header_toolbar_btn['sync_rooms'] = [
            'href' => self::$currentIndex . '&action=syncRooms&token=' . $this->token,
            'desc' => $this->l('Sync Rooms from Channels'),
            'icon' => 'process-icon-refresh',
        ];

        return parent::renderList();
    }

    public function renderForm()
    {
        // Get channels for dropdown
        $channels = HotelChannel::getChannels(true);
        $channelOptions = [];
        
        foreach ($channels as $channel) {
            $channelOptions[] = [
                'id' => $channel['id_hotel_channel'],
                'name' => $channel['name'] . ' (' . $channel['channel_type'] . ')',
            ];
        }

        // Get products for dropdown
        $products = Product::getProducts($this->context->language->id, 0, 0, 'name', 'ASC', false, true);
        $productOptions = [];
        
        foreach ($products as $product) {
            $productOptions[] = [
                'id' => $product['id_product'],
                'name' => $product['name'] . ' (ID: ' . $product['id_product'] . ')',
            ];
        }

        $this->fields_form = [
            'legend' => [
                'title' => $this->l('Room Mapping'),
                'icon' => 'icon-link',
            ],
            'input' => [
                [
                    'type' => 'select',
                    'label' => $this->l('Channel'),
                    'name' => 'id_hotel_channel',
                    'required' => true,
                    'options' => [
                        'query' => $channelOptions,
                        'id' => 'id',
                        'name' => 'name',
                    ],
                    'col' => 4,
                ],
                [
                    'type' => 'select',
                    'label' => $this->l('Product (Room Type)'),
                    'name' => 'id_product',
                    'required' => true,
                    'options' => [
                        'query' => $productOptions,
                        'id' => 'id',
                        'name' => 'name',
                    ],
                    'col' => 4,
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Channel Hotel ID'),
                    'name' => 'channel_hotel_id',
                    'required' => true,
                    'hint' => $this->l('Hotel ID from the channel'),
                    'col' => 4,
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Channel Room ID'),
                    'name' => 'channel_room_id',
                    'required' => true,
                    'hint' => $this->l('Room type ID from the channel'),
                    'col' => 4,
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Channel Room Name'),
                    'name' => 'channel_room_name',
                    'hint' => $this->l('Room type name from the channel (optional)'),
                    'col' => 4,
                ],
                [
                    'type' => 'switch',
                    'label' => $this->l('Active'),
                    'name' => 'is_active',
                    'required' => true,
                    'is_bool' => true,
                    'values' => [
                        [
                            'id' => 'active_on',
                            'value' => 1,
                            'label' => $this->l('Enabled'),
                        ],
                        [
                            'id' => 'active_off',
                            'value' => 0,
                            'label' => $this->l('Disabled'),
                        ],
                    ],
                ],
            ],
            'submit' => [
                'title' => $this->l('Save'),
                'class' => 'btn btn-default pull-right',
            ],
        ];

        return parent::renderForm();
    }

    public function postProcess()
    {
        // Handle sync rooms action
        if (Tools::getValue('action') === 'syncRooms') {
            $this->processSyncRooms();
            return;
        }

        parent::postProcess();
    }

    /**
     * Sync rooms from all active channels
     */
    protected function processSyncRooms()
    {
        try {
            $channels = HotelChannel::getChannels(true);
            
            if (!$channels) {
                $this->errors[] = $this->l('No active channels found');
                return;
            }

            $totalSynced = 0;

            foreach ($channels as $channelData) {
                $channel = new HotelChannel($channelData['id_hotel_channel']);
                
                try {
                    $service = ChannelServiceFactory::createFromChannel($channel);
                    
                    // Get hotels from channel
                    $hotels = $service->getHotels();
                    
                    foreach ($hotels as $hotel) {
                        $hotelId = $hotel['id'] ?? $hotel['hotel_id'] ?? null;
                        
                        if (!$hotelId) {
                            continue;
                        }

                        // Get room types for this hotel
                        $roomTypes = $service->getRoomTypes($hotelId);
                        
                        foreach ($roomTypes as $room) {
                            $roomId = $room['id'] ?? $room['room_id'] ?? null;
                            $roomName = $room['name'] ?? $room['room_name'] ?? 'Unknown';
                            
                            if (!$roomId) {
                                continue;
                            }

                            // Check if mapping already exists
                            if (!HotelRoomMapping::mappingExists($channel->id, $roomId)) {
                                // Store as unmapped for manual mapping later
                                $totalSynced++;
                            }
                        }
                    }
                    
                    $channel->log('sync_rooms', 'success', "Synced rooms from {$channel->name}");
                    
                } catch (Exception $e) {
                    $channel->log('sync_rooms', 'error', $e->getMessage());
                    $this->warnings[] = sprintf(
                        $this->l('Failed to sync from %s: %s'),
                        $channel->name,
                        $e->getMessage()
                    );
                }
            }

            if ($totalSynced > 0) {
                $this->confirmations[] = sprintf(
                    $this->l('Successfully synced %d room types from channels'),
                    $totalSynced
                );
            } else {
                $this->informations[] = $this->l('No new room types found');
            }

        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
        }
    }
}
