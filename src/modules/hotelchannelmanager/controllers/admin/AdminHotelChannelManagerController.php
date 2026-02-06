<?php
/**
 * 2023-2025 Your Company
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 */

// Include models
require_once(_PS_MODULE_DIR_ . 'hotelchannelmanager/models/Channel.php');
require_once(_PS_MODULE_DIR_ . 'hotelchannelmanager/models/RoomMapping.php');
require_once(_PS_MODULE_DIR_ . 'hotelchannelmanager/models/ChannelBooking.php');

class AdminHotelChannelManagerController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'hotel_channel';
        $this->className = 'HotelChannel';
        $this->lang = false;
        $this->addRowAction('edit');
        $this->addRowAction('delete');
        $this->bulk_actions = [
            'delete' => [
                'text' => $this->l('Delete selected'),
                'confirm' => $this->l('Delete selected items?'),
            ],
        ];

        parent::__construct();

        $this->fields_list = [
            'id_hotel_channel' => [
                'title' => $this->l('ID'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ],
            'name' => [
                'title' => $this->l('Channel Name'),
            ],
            'channel_type' => [
                'title' => $this->l('Type'),
                'type' => 'select',
                'list' => [
                    'traveloka' => 'Traveloka',
                    'tiketcom' => 'Tiket.com',
                    'other' => 'Other',
                ],
                'filter_key' => 'a!channel_type',
            ],
            'is_active' => [
                'title' => $this->l('Active'),
                'active' => 'status',
                'type' => 'bool',
                'align' => 'center',
                'class' => 'fixed-width-sm',
            ],
            'date_add' => [
                'title' => $this->l('Date Added'),
                'type' => 'datetime',
                'class' => 'fixed-width-lg',
            ],
        ];

        $this->fields_form = [
            'legend' => [
                'title' => $this->l('Channel Settings'),
                'icon' => 'icon-cogs',
            ],
            'input' => [
                [
                    'type' => 'text',
                    'label' => $this->l('Channel Name'),
                    'name' => 'name',
                    'required' => true,
                    'col' => 4,
                ],
                [
                    'type' => 'select',
                    'label' => $this->l('Channel Type'),
                    'name' => 'channel_type',
                    'required' => true,
                    'options' => [
                        'query' => [
                            ['id' => 'traveloka', 'name' => 'Traveloka'],
                            ['id' => 'tiketcom', 'name' => 'Tiket.com'],
                            ['id' => 'other', 'name' => 'Other'],
                        ],
                        'id' => 'id',
                        'name' => 'name',
                    ],
                    'col' => 4,
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('API Key'),
                    'name' => 'api_key',
                    'col' => 4,
                ],
                [
                    'type' => 'password',
                    'label' => $this->l('API Secret'),
                    'name' => 'api_secret',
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
                [
                    'type' => 'textarea',
                    'label' => $this->l('Additional Settings (JSON)'),
                    'name' => 'additional_settings',
                    'hint' => $this->l('Enter any additional settings in JSON format'),
                    'rows' => 5,
                    'cols' => 40,
                ],
            ],
            'submit' => [
                'title' => $this->l('Save'),
                'class' => 'btn btn-default pull-right',
            ],
        ];
    }

    public function renderList()
    {
        $this->toolbar_title = $this->l('Channel Manager');
        $this->page_header_toolbar_btn['new_channel'] = [
            'href' => self::$currentIndex . '&add' . $this->table . '&token=' . $this->token,
            'desc' => $this->l('Add new channel'),
            'icon' => 'process-icon-new',
        ];

        return parent::renderList();
    }

    public function postProcess()
    {
        if (Tools::isSubmit('submitAdd' . $this->table)) {
            // Validasi input
            $name = Tools::getValue('name');
            if (empty($name)) {
                $this->errors[] = $this->l('Channel name is required');
            }

            $channelType = Tools::getValue('channel_type');
            if (!in_array($channelType, ['traveloka', 'tiketcom', 'other'])) {
                $this->errors[] = $this->l('Invalid channel type');
            }
        }

        parent::postProcess();
    }

    protected function afterAdd($object)
    {
        $this->logChannelAction($object->id, 'add');
        return true;
    }

    protected function afterUpdate($object)
    {
        $this->logChannelAction($object->id, 'update');
        return true;
    }

    protected function afterDelete($object, $oldId = null)
    {
        $this->logChannelAction($oldId, 'delete');
        return true;
    }

    protected function logChannelAction($idChannel, $action)
    {
        Db::getInstance()->insert('hotel_channel_log', [
            'id_hotel_channel' => (int)$idChannel,
            'channel_type' => pSQL(Tools::getValue('channel_type')),
            'action' => pSQL($action),
            'status' => 'success',
            'message' => pSQL(ucfirst($action) . ' channel ' . Tools::getValue('name')),
            'date_add' => date('Y-m-d H:i:s'),
        ]);
    }
}
