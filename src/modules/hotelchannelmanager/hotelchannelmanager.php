<?php
/**
 * Hotel Channel Manager
 * 
 * @category  Module
 * @author    Your Name <your.email@example.com>
 * @copyright 2023 Your Company
 * @license   MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

// Include models
require_once(dirname(__FILE__) . '/models/Channel.php');
require_once(dirname(__FILE__) . '/models/RoomMapping.php');
require_once(dirname(__FILE__) . '/models/ChannelBooking.php');

class HotelChannelManager extends Module
{
    public function __construct()
    {
        $this->name = 'hotelchannelmanager';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Your Name';
        $this->need_instance = 1;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Hotel Channel Manager');
        $this->description = $this->l('Manage connections with OTAs like Traveloka and Tiket.com');
        $this->ps_versions_compliancy = ['min' => '1.6', 'max' => _PS_VERSION_];
    }

    public function install()
    {
        // Install SQL tables first
        try {
            include(dirname(__FILE__) . '/sql/install.php');
        } catch (Exception $e) {
            // Log error but continue
            PrestaShopLogger::addLog('HotelChannelManager SQL install error: ' . $e->getMessage(), 3);
        }
        
        if (!parent::install()) {
            return false;
        }
        
        // Register hooks
        $this->registerHook('actionAdminControllerSetMedia');
        $this->registerHook('actionProductUpdate');
        $this->registerHook('actionUpdateQuantity');
        $this->registerHook('displayBackOfficeHeader');
        
        // Install tabs (ignore errors if already exist)
        $this->installTabs();
        
        // Install configuration
        $this->installConfiguration();
        
        return true;
    }

    public function uninstall()
    {
        // Uninstall tabs first
        $this->uninstallTabs();
        
        // Uninstall SQL tables
        try {
            include(dirname(__FILE__) . '/sql/uninstall.php');
        } catch (Exception $e) {
            PrestaShopLogger::addLog('HotelChannelManager SQL uninstall error: ' . $e->getMessage(), 3);
        }
        
        return parent::uninstall();
    }

    public function installTabs()
    {
        // Check if parent tab already exists
        $existingTabId = Tab::getIdFromClassName('AdminHotelChannelManager');
        if ($existingTabId) {
            return true; // Tab already exists
        }
        
        // Parent tab
        $parentTab = new Tab();
        $parentTab->class_name = 'AdminHotelChannelManager';
        $parentTab->module = $this->name;
        $parentTab->id_parent = 0; // Top level menu
        $parentTab->icon = 'hotel';
        
        $languages = Language::getLanguages(false);
        foreach ($languages as $lang) {
            $parentTab->name[$lang['id_lang']] = $this->l('Channel Manager');
        }
        
        if (!$parentTab->add()) {
            return false;
        }

        // Room Mapping tab
        $mappingTab = new Tab();
        $mappingTab->class_name = 'AdminRoomMapping';
        $mappingTab->module = $this->name;
        $mappingTab->id_parent = $parentTab->id;
        
        foreach ($languages as $lang) {
            $mappingTab->name[$lang['id_lang']] = $this->l('Room Mapping');
        }
        
        if (!$mappingTab->add()) {
            return false;
        }

        return true;
    }

    public function uninstallTabs()
    {
        $tabs = ['AdminRoomMapping', 'AdminHotelChannelManager'];
        
        foreach ($tabs as $tabClass) {
            $id_tab = (int)Tab::getIdFromClassName($tabClass);
            if ($id_tab) {
                $tab = new Tab($id_tab);
                $tab->delete();
            }
        }
        
        return true;
    }

    public function installConfiguration()
    {
        // Generate secure token for cron
        Configuration::updateValue('HOTELCHANNELMANAGER_CRON_TOKEN', Tools::passwdGen(32));
        Configuration::updateValue('HOTELCHANNELMANAGER_AUTO_SYNC', 1);
        Configuration::updateValue('HOTELCHANNELMANAGER_SYNC_DAYS', 30);
        
        return true;
    }

    public function hookActionAdminControllerSetMedia()
    {
        if (Tools::getValue('configure') == $this->name) {
            $this->context->controller->addCSS($this->_path . 'views/css/back.css');
            $this->context->controller->addJS($this->_path . 'views/js/back.js');
        }
    }

    /**
     * Hook to add CSS and JS for back office
     */
    public function hookDisplayBackOfficeHeader()
    {
        $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
        $this->context->controller->addJS($this->_path . 'views/js/admin.js');
    }

    /**
     * Hook when product is updated - auto sync rates
     */
    public function hookActionProductUpdate($params)
    {
        if (!Configuration::get('HOTELCHANNELMANAGER_AUTO_SYNC')) {
            return;
        }

        require_once dirname(__FILE__) . '/services/SyncService.php';
        require_once dirname(__FILE__) . '/models/RoomMapping.php';

        $idProduct = (int)$params['id_product'];
        
        // Get all mappings for this product
        $mappings = HotelRoomMapping::getByProduct($idProduct);
        
        if (!$mappings) {
            return;
        }

        $product = new Product($idProduct);
        $syncDays = (int)Configuration::get('HOTELCHANNELMANAGER_SYNC_DAYS') ?: 30;
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d', strtotime("+{$syncDays} days"));

        foreach ($mappings as $mapping) {
            // Prepare rates data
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

            // Queue rate update
            SyncService::queueRateUpdate(
                $mapping['id_hotel_channel'],
                $mapping['id_hotel_room_mapping'],
                $rates
            );
        }
    }

    /**
     * Hook when stock quantity is updated - auto sync availability
     */
    public function hookActionUpdateQuantity($params)
    {
        if (!Configuration::get('HOTELCHANNELMANAGER_AUTO_SYNC')) {
            return;
        }

        require_once dirname(__FILE__) . '/services/SyncService.php';
        require_once dirname(__FILE__) . '/models/RoomMapping.php';

        $idProduct = (int)$params['id_product'];
        
        // Get all mappings for this product
        $mappings = HotelRoomMapping::getByProduct($idProduct);
        
        if (!$mappings) {
            return;
        }

        $syncDays = (int)Configuration::get('HOTELCHANNELMANAGER_SYNC_DAYS') ?: 30;
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d', strtotime("+{$syncDays} days"));
        $quantity = (int)$params['quantity'];

        foreach ($mappings as $mapping) {
            // Prepare availability data
            $availability = [];
            $start = new DateTime($startDate);
            $end = new DateTime($endDate);
            
            while ($start <= $end) {
                $date = $start->format('Y-m-d');
                $availability[] = [
                    'date' => $date,
                    'available' => $quantity,
                ];
                $start->modify('+1 day');
            }

            // Queue availability update
            SyncService::queueAvailabilityUpdate(
                $mapping['id_hotel_channel'],
                $mapping['id_hotel_room_mapping'],
                $availability
            );
        }
    }

    public function getContent()
    {
        $output = '';
        
        if (Tools::isSubmit('submit' . $this->name)) {
            Configuration::updateValue('HOTELCHANNELMANAGER_AUTO_SYNC', Tools::getValue('HOTELCHANNELMANAGER_AUTO_SYNC'));
            Configuration::updateValue('HOTELCHANNELMANAGER_SYNC_DAYS', Tools::getValue('HOTELCHANNELMANAGER_SYNC_DAYS'));
            
            $output .= $this->displayConfirmation($this->l('Settings updated'));
        }
        
        return $output . $this->renderConfigPage();
    }

    public function renderConfigPage()
    {
        // Get statistics
        $stats = $this->getStatistics();
        
        // Get webhook URLs
        $baseUrl = Tools::getShopDomainSsl(true) . __PS_BASE_URI__;
        
        $this->context->smarty->assign([
            'stats' => $stats,
            'webhook_url_traveloka' => $baseUrl . 'module/hotelchannelmanager/webhook?channel=traveloka',
            'webhook_url_tiketcom' => $baseUrl . 'module/hotelchannelmanager/webhook?channel=tiketcom',
            'cron_path' => _PS_MODULE_DIR_ . 'hotelchannelmanager/cron.php',
            'cron_url' => $baseUrl . 'modules/hotelchannelmanager/cron.php?token=' . Configuration::get('HOTELCHANNELMANAGER_CRON_TOKEN'),
        ]);
        
        return $this->display(__FILE__, 'views/templates/admin/configure.tpl') . $this->displayForm();
    }

    public function getStatistics()
    {
        return [
            'total_channels' => (int)Db::getInstance()->getValue('SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'hotel_channel WHERE is_active = 1'),
            'total_mappings' => (int)Db::getInstance()->getValue('SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'hotel_room_mapping WHERE is_active = 1'),
            'pending_sync' => (int)Db::getInstance()->getValue('SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'hotel_sync_queue WHERE status = "pending"'),
            'total_bookings' => (int)Db::getInstance()->getValue('SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'hotel_channel_booking'),
        ];
    }

    public function displayForm()
    {
        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('General Settings'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable Auto Sync'),
                        'name' => 'HOTELCHANNELMANAGER_AUTO_SYNC',
                        'desc' => $this->l('Automatically sync inventory when product is updated'),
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
                        'type' => 'text',
                        'label' => $this->l('Sync Days Ahead'),
                        'name' => 'HOTELCHANNELMANAGER_SYNC_DAYS',
                        'desc' => $this->l('Number of days to sync ahead (default: 30)'),
                        'class' => 'fixed-width-sm',
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'class' => 'btn btn-default pull-right'
                ]
            ]
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submit' . $this->name;
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => [
                'HOTELCHANNELMANAGER_AUTO_SYNC' => Configuration::get('HOTELCHANNELMANAGER_AUTO_SYNC'),
                'HOTELCHANNELMANAGER_SYNC_DAYS' => Configuration::get('HOTELCHANNELMANAGER_SYNC_DAYS'),
            ],
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$fields_form]);
    }
}
