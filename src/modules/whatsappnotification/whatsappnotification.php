<?php
/**
 * WhatsApp Notification Module for QloApps
 * 
 * @author    QloApps Developer
 * @copyright 2024-2026
 * @license   MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class WhatsAppNotification extends Module
{
    public function __construct()
    {
        $this->name = 'whatsappnotification';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'QloApps Developer';
        $this->need_instance = 1;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('WhatsApp Notification');
        $this->description = $this->l('Send booking notifications via WhatsApp using Fonnte/Wablas API');
        $this->ps_versions_compliancy = ['min' => '1.6', 'max' => _PS_VERSION_];
    }

    public function install()
    {
        return parent::install() &&
               $this->registerHook('actionValidateOrder') &&
               $this->registerHook('actionOrderStatusPostUpdate') &&
               $this->registerHook('displayBackOfficeHeader') &&
               $this->installConfiguration();
    }

    public function uninstall()
    {
        return parent::uninstall() && $this->deleteConfiguration();
    }

    public function installConfiguration()
    {
        Configuration::updateValue('WA_NOTIF_ENABLED', 0);
        Configuration::updateValue('WA_API_PROVIDER', 'fonnte'); // fonnte or wablas
        Configuration::updateValue('WA_API_TOKEN', '');
        Configuration::updateValue('WA_ADMIN_PHONE', '');
        Configuration::updateValue('WA_NOTIFY_ADMIN', 1);
        Configuration::updateValue('WA_NOTIFY_CUSTOMER', 1);
        Configuration::updateValue('WA_MSG_NEW_ORDER', 'Halo {customer_name}! Terima kasih telah melakukan booking di {shop_name}. Nomor Order: #{order_id}. Check-in: {check_in}, Check-out: {check_out}. Total: {total}. Kami tunggu kedatangan Anda!');
        Configuration::updateValue('WA_MSG_ORDER_CONFIRMED', 'Booking Anda #{order_id} telah DIKONFIRMASI. Silakan lakukan pembayaran sebelum check-in. Terima kasih!');
        Configuration::updateValue('WA_MSG_ORDER_CANCELLED', 'Mohon maaf, booking #{order_id} telah DIBATALKAN. Hubungi kami jika ada pertanyaan.');
        return true;
    }

    /**
     * Hook to add CSS for menu icon
     */
    public function hookDisplayBackOfficeHeader()
    {
        $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
    }

    public function deleteConfiguration()
    {
        $keys = [
            'WA_NOTIF_ENABLED', 'WA_API_PROVIDER', 'WA_API_TOKEN', 'WA_ADMIN_PHONE',
            'WA_NOTIFY_ADMIN', 'WA_NOTIFY_CUSTOMER', 'WA_MSG_NEW_ORDER',
            'WA_MSG_ORDER_CONFIRMED', 'WA_MSG_ORDER_CANCELLED'
        ];
        foreach ($keys as $key) {
            Configuration::deleteByName($key);
        }
        return true;
    }

    /**
     * Hook when new order is created
     */
    public function hookActionValidateOrder($params)
    {
        if (!Configuration::get('WA_NOTIF_ENABLED')) {
            return;
        }

        $order = $params['order'];
        $customer = new Customer($order->id_customer);
        
        // Get booking details
        $bookingInfo = $this->getBookingInfo($order);
        
        // Send to customer
        if (Configuration::get('WA_NOTIFY_CUSTOMER') && $customer->phone_mobile) {
            $message = $this->parseMessage(
                Configuration::get('WA_MSG_NEW_ORDER'),
                $order,
                $customer,
                $bookingInfo
            );
            $this->sendWhatsApp($customer->phone_mobile, $message);
        }
        
        // Send to admin
        if (Configuration::get('WA_NOTIFY_ADMIN') && Configuration::get('WA_ADMIN_PHONE')) {
            $adminMessage = "📢 BOOKING BARU!\n\n";
            $adminMessage .= "Order ID: #{$order->id}\n";
            $adminMessage .= "Tamu: {$customer->firstname} {$customer->lastname}\n";
            $adminMessage .= "HP: {$customer->phone_mobile}\n";
            $adminMessage .= "Check-in: {$bookingInfo['check_in']}\n";
            $adminMessage .= "Check-out: {$bookingInfo['check_out']}\n";
            $adminMessage .= "Total: " . Tools::displayPrice($order->total_paid);
            
            $this->sendWhatsApp(Configuration::get('WA_ADMIN_PHONE'), $adminMessage);
        }
    }

    /**
     * Hook when order status changes
     */
    public function hookActionOrderStatusPostUpdate($params)
    {
        if (!Configuration::get('WA_NOTIF_ENABLED')) {
            return;
        }

        $order = new Order($params['id_order']);
        $customer = new Customer($order->id_customer);
        $newStatus = $params['newOrderStatus'];
        $bookingInfo = $this->getBookingInfo($order);

        if (!$customer->phone_mobile) {
            return;
        }

        // Order confirmed (Payment Accepted)
        if ($newStatus->id == Configuration::get('PS_OS_PAYMENT_ACCEPTED')) {
            $message = $this->parseMessage(
                Configuration::get('WA_MSG_ORDER_CONFIRMED'),
                $order,
                $customer,
                $bookingInfo
            );
            $this->sendWhatsApp($customer->phone_mobile, $message);
        }
        
        // Order cancelled
        if ($newStatus->id == Configuration::get('PS_OS_CANCELED')) {
            $message = $this->parseMessage(
                Configuration::get('WA_MSG_ORDER_CANCELLED'),
                $order,
                $customer,
                $bookingInfo
            );
            $this->sendWhatsApp($customer->phone_mobile, $message);
        }
    }

    /**
     * Get booking info from order
     */
    private function getBookingInfo($order)
    {
        $info = [
            'check_in' => '-',
            'check_out' => '-',
            'hotel_name' => '-',
            'room_type' => '-'
        ];
        
        if (class_exists('HotelBookingDetail')) {
            $objBooking = new HotelBookingDetail();
            $bookings = $objBooking->getBookingDataByOrderId($order->id);
            
            if ($bookings && count($bookings) > 0) {
                $firstBooking = $bookings[0];
                $info['check_in'] = date('d M Y', strtotime($firstBooking['date_from']));
                $info['check_out'] = date('d M Y', strtotime($firstBooking['date_to']));
                $info['hotel_name'] = $firstBooking['hotel_name'] ?? '-';
                $info['room_type'] = $firstBooking['room_type_name'] ?? '-';
            }
        }
        
        return $info;
    }

    /**
     * Parse message template
     */
    private function parseMessage($template, $order, $customer, $bookingInfo)
    {
        $replacements = [
            '{customer_name}' => $customer->firstname . ' ' . $customer->lastname,
            '{order_id}' => $order->id,
            '{total}' => Tools::displayPrice($order->total_paid),
            '{check_in}' => $bookingInfo['check_in'],
            '{check_out}' => $bookingInfo['check_out'],
            '{hotel_name}' => $bookingInfo['hotel_name'],
            '{room_type}' => $bookingInfo['room_type'],
            '{shop_name}' => Configuration::get('PS_SHOP_NAME')
        ];
        
        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Send WhatsApp message via API
     */
    public function sendWhatsApp($phone, $message)
    {
        $phone = $this->formatPhone($phone);
        $provider = Configuration::get('WA_API_PROVIDER');
        $token = Configuration::get('WA_API_TOKEN');
        
        if (!$token) {
            return false;
        }
        
        if ($provider === 'fonnte') {
            return $this->sendViaFonnte($phone, $message, $token);
        } elseif ($provider === 'wablas') {
            return $this->sendViaWablas($phone, $message, $token);
        }
        
        return false;
    }

    /**
     * Send via Fonnte API
     */
    private function sendViaFonnte($phone, $message, $token)
    {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://api.fonnte.com/send',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                'target' => $phone,
                'message' => $message
            ],
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $token
            ],
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        // Log the response
        PrestaShopLogger::addLog(
            'WhatsApp Fonnte: ' . $phone . ' - Response: ' . $response,
            1,
            null,
            'WhatsAppNotification'
        );
        
        return $httpCode == 200;
    }

    /**
     * Send via Wablas API
     */
    private function sendViaWablas($phone, $message, $token)
    {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://pati.wablas.com/api/send-message',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'phone' => $phone,
                'message' => $message
            ]),
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $token,
                'Content-Type: application/x-www-form-urlencoded'
            ],
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        PrestaShopLogger::addLog(
            'WhatsApp Wablas: ' . $phone . ' - Response: ' . $response,
            1,
            null,
            'WhatsAppNotification'
        );
        
        return $httpCode == 200;
    }

    /**
     * Format phone number to international format
     */
    private function formatPhone($phone)
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        }
        
        return $phone;
    }

    /**
     * Module configuration page
     */
    public function getContent()
    {
        $output = '';
        
        if (Tools::isSubmit('submitWhatsAppConfig')) {
            Configuration::updateValue('WA_NOTIF_ENABLED', Tools::getValue('WA_NOTIF_ENABLED'));
            Configuration::updateValue('WA_API_PROVIDER', Tools::getValue('WA_API_PROVIDER'));
            Configuration::updateValue('WA_API_TOKEN', Tools::getValue('WA_API_TOKEN'));
            Configuration::updateValue('WA_ADMIN_PHONE', Tools::getValue('WA_ADMIN_PHONE'));
            Configuration::updateValue('WA_NOTIFY_ADMIN', Tools::getValue('WA_NOTIFY_ADMIN'));
            Configuration::updateValue('WA_NOTIFY_CUSTOMER', Tools::getValue('WA_NOTIFY_CUSTOMER'));
            Configuration::updateValue('WA_MSG_NEW_ORDER', Tools::getValue('WA_MSG_NEW_ORDER'));
            Configuration::updateValue('WA_MSG_ORDER_CONFIRMED', Tools::getValue('WA_MSG_ORDER_CONFIRMED'));
            Configuration::updateValue('WA_MSG_ORDER_CANCELLED', Tools::getValue('WA_MSG_ORDER_CANCELLED'));
            
            $output .= $this->displayConfirmation($this->l('Settings saved successfully!'));
        }
        
        // Test message
        if (Tools::isSubmit('testWhatsApp')) {
            $testPhone = Tools::getValue('test_phone');
            if ($testPhone) {
                $result = $this->sendWhatsApp($testPhone, '✅ Test WhatsApp dari ' . Configuration::get('PS_SHOP_NAME') . ' berhasil!');
                if ($result) {
                    $output .= $this->displayConfirmation($this->l('Test message sent successfully!'));
                } else {
                    $output .= $this->displayError($this->l('Failed to send test message. Check your API token.'));
                }
            }
        }
        
        return $output . $this->displayForm();
    }

    public function displayForm()
    {
        $fields_form = [
            [
                'form' => [
                    'legend' => [
                        'title' => $this->l('WhatsApp API Settings'),
                        'icon' => 'icon-cogs'
                    ],
                    'input' => [
                        [
                            'type' => 'switch',
                            'label' => $this->l('Enable WhatsApp Notifications'),
                            'name' => 'WA_NOTIF_ENABLED',
                            'is_bool' => true,
                            'values' => [
                                ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Yes')],
                                ['id' => 'active_off', 'value' => 0, 'label' => $this->l('No')]
                            ]
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->l('API Provider'),
                            'name' => 'WA_API_PROVIDER',
                            'options' => [
                                'query' => [
                                    ['id' => 'fonnte', 'name' => 'Fonnte (fonnte.com)'],
                                    ['id' => 'wablas', 'name' => 'Wablas (wablas.com)']
                                ],
                                'id' => 'id',
                                'name' => 'name'
                            ]
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->l('API Token'),
                            'name' => 'WA_API_TOKEN',
                            'desc' => $this->l('Get your token from Fonnte or Wablas dashboard'),
                            'size' => 60
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->l('Admin Phone Number'),
                            'name' => 'WA_ADMIN_PHONE',
                            'desc' => $this->l('Format: 628xxx or 08xxx'),
                            'size' => 20
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->l('Notify Admin on New Booking'),
                            'name' => 'WA_NOTIFY_ADMIN',
                            'is_bool' => true,
                            'values' => [
                                ['id' => 'admin_on', 'value' => 1, 'label' => $this->l('Yes')],
                                ['id' => 'admin_off', 'value' => 0, 'label' => $this->l('No')]
                            ]
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->l('Notify Customer'),
                            'name' => 'WA_NOTIFY_CUSTOMER',
                            'is_bool' => true,
                            'values' => [
                                ['id' => 'cust_on', 'value' => 1, 'label' => $this->l('Yes')],
                                ['id' => 'cust_off', 'value' => 0, 'label' => $this->l('No')]
                            ]
                        ],
                    ],
                    'submit' => [
                        'title' => $this->l('Save'),
                        'class' => 'btn btn-default pull-right'
                    ]
                ]
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->l('Message Templates'),
                        'icon' => 'icon-envelope'
                    ],
                    'description' => $this->l('Available variables: {customer_name}, {order_id}, {total}, {check_in}, {check_out}, {hotel_name}, {room_type}, {shop_name}'),
                    'input' => [
                        [
                            'type' => 'textarea',
                            'label' => $this->l('New Order Message'),
                            'name' => 'WA_MSG_NEW_ORDER',
                            'rows' => 4,
                            'cols' => 60
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $this->l('Order Confirmed Message'),
                            'name' => 'WA_MSG_ORDER_CONFIRMED',
                            'rows' => 3,
                            'cols' => 60
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $this->l('Order Cancelled Message'),
                            'name' => 'WA_MSG_ORDER_CANCELLED',
                            'rows' => 3,
                            'cols' => 60
                        ],
                    ],
                    'submit' => [
                        'title' => $this->l('Save'),
                        'class' => 'btn btn-default pull-right'
                    ]
                ]
            ],
            [
                'form' => [
                    'legend' => [
                        'title' => $this->l('Test WhatsApp'),
                        'icon' => 'icon-phone'
                    ],
                    'input' => [
                        [
                            'type' => 'text',
                            'label' => $this->l('Test Phone Number'),
                            'name' => 'test_phone',
                            'desc' => $this->l('Enter phone number to send test message'),
                            'size' => 20
                        ],
                    ],
                    'submit' => [
                        'title' => $this->l('Send Test'),
                        'name' => 'testWhatsApp',
                        'class' => 'btn btn-success pull-right'
                    ]
                ]
            ]
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitWhatsAppConfig';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => [
                'WA_NOTIF_ENABLED' => Configuration::get('WA_NOTIF_ENABLED'),
                'WA_API_PROVIDER' => Configuration::get('WA_API_PROVIDER'),
                'WA_API_TOKEN' => Configuration::get('WA_API_TOKEN'),
                'WA_ADMIN_PHONE' => Configuration::get('WA_ADMIN_PHONE'),
                'WA_NOTIFY_ADMIN' => Configuration::get('WA_NOTIFY_ADMIN'),
                'WA_NOTIFY_CUSTOMER' => Configuration::get('WA_NOTIFY_CUSTOMER'),
                'WA_MSG_NEW_ORDER' => Configuration::get('WA_MSG_NEW_ORDER'),
                'WA_MSG_ORDER_CONFIRMED' => Configuration::get('WA_MSG_ORDER_CONFIRMED'),
                'WA_MSG_ORDER_CANCELLED' => Configuration::get('WA_MSG_ORDER_CANCELLED'),
                'test_phone' => ''
            ],
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm($fields_form);
    }
}
