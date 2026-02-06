<?php
/**
 * Xendit Payment Gateway for QloApps
 * 
 * Supports: Virtual Account, E-Wallet (OVO, Dana, GoPay, ShopeePay), QRIS, Credit Card
 * 
 * @author    QloApps Developer
 * @copyright 2024-2026
 * @license   MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class XenditPayment extends PaymentModule
{
    public $xendit_api_url = 'https://api.xendit.co';
    
    public function __construct()
    {
        $this->name = 'xenditpayment';
        $this->tab = 'payments_gateways';
        $this->version = '1.0.0';
        $this->author = 'QloApps Developer';
        $this->need_instance = 1;
        $this->bootstrap = true;
        $this->currencies = true;
        $this->currencies_mode = 'checkbox';

        parent::__construct();

        $this->displayName = $this->l('Xendit Payment Gateway');
        $this->description = $this->l('Accept payments via Virtual Account, E-Wallet, QRIS, and Credit Card through Xendit');
        $this->ps_versions_compliancy = ['min' => '1.6', 'max' => _PS_VERSION_];
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall Xendit Payment?');
    }

    public function install()
    {
        if (!parent::install() ||
            !$this->registerHook('payment') ||
            !$this->registerHook('paymentReturn') ||
            !$this->registerHook('displayPaymentEU') ||
            !$this->registerHook('displayBackOfficeHeader') ||
            !$this->installConfiguration() ||
            !$this->installDb()
        ) {
            return false;
        }
        return true;
    }

    public function uninstall()
    {
        if (!parent::uninstall() || 
            !$this->deleteConfiguration() ||
            !$this->uninstallDb()
        ) {
            return false;
        }
        return true;
    }

    public function installConfiguration()
    {
        Configuration::updateValue('XENDIT_ENABLED', 0);
        Configuration::updateValue('XENDIT_MODE', 'sandbox'); // sandbox or live
        Configuration::updateValue('XENDIT_SECRET_KEY', '');
        Configuration::updateValue('XENDIT_PUBLIC_KEY', '');
        Configuration::updateValue('XENDIT_CALLBACK_TOKEN', '');
        Configuration::updateValue('XENDIT_VA_ENABLED', 1);
        Configuration::updateValue('XENDIT_VA_BANKS', 'BCA,BNI,BRI,MANDIRI,PERMATA');
        Configuration::updateValue('XENDIT_EWALLET_ENABLED', 1);
        Configuration::updateValue('XENDIT_EWALLET_TYPES', 'OVO,DANA,SHOPEEPAY,LINKAJA');
        Configuration::updateValue('XENDIT_QRIS_ENABLED', 1);
        Configuration::updateValue('XENDIT_CC_ENABLED', 0);
        Configuration::updateValue('XENDIT_INVOICE_DURATION', 86400); // 24 hours
        return true;
    }

    public function deleteConfiguration()
    {
        $keys = [
            'XENDIT_ENABLED', 'XENDIT_MODE', 'XENDIT_SECRET_KEY', 'XENDIT_PUBLIC_KEY',
            'XENDIT_CALLBACK_TOKEN', 'XENDIT_VA_ENABLED', 'XENDIT_VA_BANKS',
            'XENDIT_EWALLET_ENABLED', 'XENDIT_EWALLET_TYPES', 'XENDIT_QRIS_ENABLED',
            'XENDIT_CC_ENABLED', 'XENDIT_INVOICE_DURATION'
        ];
        foreach ($keys as $key) {
            Configuration::deleteByName($key);
        }
        return true;
    }

    public function installDb()
    {
        $sql = 'CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'xendit_transactions` (
            `id_xendit_transaction` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_order` INT(11) UNSIGNED NOT NULL,
            `id_cart` INT(11) UNSIGNED NOT NULL,
            `xendit_id` VARCHAR(128) NOT NULL,
            `xendit_external_id` VARCHAR(128) NOT NULL,
            `payment_method` VARCHAR(64) NOT NULL,
            `payment_channel` VARCHAR(64) DEFAULT NULL,
            `amount` DECIMAL(20,6) NOT NULL,
            `status` VARCHAR(32) NOT NULL,
            `payment_code` VARCHAR(128) DEFAULT NULL,
            `payment_url` VARCHAR(512) DEFAULT NULL,
            `expiry_date` DATETIME DEFAULT NULL,
            `paid_at` DATETIME DEFAULT NULL,
            `raw_response` TEXT,
            `date_add` DATETIME NOT NULL,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_xendit_transaction`),
            KEY `id_order` (`id_order`),
            KEY `id_cart` (`id_cart`),
            KEY `xendit_id` (`xendit_id`),
            KEY `status` (`status`)
        ) ENGINE='._MYSQL_ENGINE_.' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';
        
        return Db::getInstance()->execute($sql);
    }

    public function uninstallDb()
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `'._DB_PREFIX_.'xendit_transactions`');
    }

    /**
     * Hook to add CSS for menu icon in back office
     */
    public function hookDisplayBackOfficeHeader()
    {
        $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
    }

    /**
     * Hook for payment options
     */
    public function hookPayment($params)
    {
        if (!$this->active || !Configuration::get('XENDIT_ENABLED')) {
            return;
        }

        $this->smarty->assign([
            'this_path' => $this->_path,
            'this_path_ssl' => Tools::getShopDomainSsl(true, true) . __PS_BASE_URI__ . 'modules/' . $this->name . '/',
            'va_enabled' => Configuration::get('XENDIT_VA_ENABLED'),
            'ewallet_enabled' => Configuration::get('XENDIT_EWALLET_ENABLED'),
            'qris_enabled' => Configuration::get('XENDIT_QRIS_ENABLED'),
            'cc_enabled' => Configuration::get('XENDIT_CC_ENABLED'),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/payment.tpl');
    }

    public function hookPaymentReturn($params)
    {
        if (!$this->active) {
            return;
        }

        $order = $params['objOrder'];
        $state = $order->getCurrentState();

        if ($state == Configuration::get('PS_OS_PAYMENT_ACCEPTED') || 
            $state == Configuration::get('PS_OS_AWAITING_PAYMENT')
        ) {
            $this->smarty->assign([
                'status' => 'ok',
                'id_order' => $order->id,
                'reference' => $order->reference
            ]);
        } else {
            $this->smarty->assign('status', 'failed');
        }

        return $this->display(__FILE__, 'views/templates/hook/payment_return.tpl');
    }

    /**
     * Create Xendit Invoice
     */
    public function createInvoice($cart, $paymentMethod = 'INVOICE')
    {
        $customer = new Customer($cart->id_customer);
        $currency = new Currency($cart->id_currency);
        $total = (float)$cart->getOrderTotal(true, Cart::BOTH);
        
        $externalId = 'QLOAPP-' . $cart->id . '-' . time();
        $description = 'Booking #' . $cart->id . ' - ' . Configuration::get('PS_SHOP_NAME');
        
        $payload = [
            'external_id' => $externalId,
            'amount' => (int)round($total),
            'payer_email' => $customer->email,
            'description' => $description,
            'invoice_duration' => (int)Configuration::get('XENDIT_INVOICE_DURATION'),
            'currency' => $currency->iso_code,
            'success_redirect_url' => $this->context->link->getModuleLink($this->name, 'success', ['cart_id' => $cart->id]),
            'failure_redirect_url' => $this->context->link->getModuleLink($this->name, 'failed', ['cart_id' => $cart->id]),
        ];

        // Add customer info
        $address = new Address($cart->id_address_invoice);
        $payload['customer'] = [
            'given_names' => $customer->firstname,
            'surname' => $customer->lastname,
            'email' => $customer->email,
            'mobile_number' => $address->phone_mobile ?: $address->phone,
        ];

        // Set payment methods based on config
        $paymentMethods = [];
        if (Configuration::get('XENDIT_VA_ENABLED')) {
            $paymentMethods[] = 'BANK_TRANSFER';
        }
        if (Configuration::get('XENDIT_EWALLET_ENABLED')) {
            $paymentMethods[] = 'EWALLET';
        }
        if (Configuration::get('XENDIT_QRIS_ENABLED')) {
            $paymentMethods[] = 'QR_CODE';
        }
        if (Configuration::get('XENDIT_CC_ENABLED')) {
            $paymentMethods[] = 'CREDIT_CARD';
        }
        $payload['payment_methods'] = $paymentMethods;

        $response = $this->apiRequest('POST', '/v2/invoices', $payload);
        
        if ($response && isset($response['id'])) {
            // Save transaction
            $this->saveTransaction($cart->id, 0, $response);
            return $response;
        }
        
        return false;
    }

    /**
     * Save transaction to database
     */
    private function saveTransaction($cartId, $orderId, $response)
    {
        $now = date('Y-m-d H:i:s');
        
        Db::getInstance()->insert('xendit_transactions', [
            'id_order' => (int)$orderId,
            'id_cart' => (int)$cartId,
            'xendit_id' => pSQL($response['id']),
            'xendit_external_id' => pSQL($response['external_id']),
            'payment_method' => pSQL($response['payment_method'] ?? 'INVOICE'),
            'payment_channel' => pSQL($response['payment_channel'] ?? ''),
            'amount' => (float)$response['amount'],
            'status' => pSQL($response['status']),
            'payment_url' => pSQL($response['invoice_url'] ?? ''),
            'expiry_date' => date('Y-m-d H:i:s', strtotime($response['expiry_date'] ?? '+24 hours')),
            'raw_response' => pSQL(json_encode($response)),
            'date_add' => $now,
            'date_upd' => $now
        ]);
        
        return Db::getInstance()->Insert_ID();
    }

    /**
     * Update transaction status
     */
    public function updateTransactionStatus($xenditId, $status, $paidAt = null, $orderId = null)
    {
        $data = [
            'status' => pSQL($status),
            'date_upd' => date('Y-m-d H:i:s')
        ];
        
        if ($paidAt) {
            $data['paid_at'] = pSQL($paidAt);
        }
        
        if ($orderId) {
            $data['id_order'] = (int)$orderId;
        }
        
        return Db::getInstance()->update(
            'xendit_transactions',
            $data,
            'xendit_id = "' . pSQL($xenditId) . '"'
        );
    }

    /**
     * Get transaction by Xendit ID
     */
    public function getTransactionByXenditId($xenditId)
    {
        return Db::getInstance()->getRow(
            'SELECT * FROM `'._DB_PREFIX_.'xendit_transactions` WHERE xendit_id = "' . pSQL($xenditId) . '"'
        );
    }

    /**
     * Get transaction by Cart ID
     */
    public function getTransactionByCartId($cartId)
    {
        return Db::getInstance()->getRow(
            'SELECT * FROM `'._DB_PREFIX_.'xendit_transactions` WHERE id_cart = ' . (int)$cartId . ' ORDER BY id_xendit_transaction DESC'
        );
    }

    /**
     * API Request to Xendit
     */
    public function apiRequest($method, $endpoint, $data = [])
    {
        $secretKey = Configuration::get('XENDIT_SECRET_KEY');
        
        $curl = curl_init();
        
        $options = [
            CURLOPT_URL => $this->xendit_api_url . $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode($secretKey . ':')
            ]
        ];
        
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = json_encode($data);
        }
        
        curl_setopt_array($curl, $options);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        
        PrestaShopLogger::addLog(
            'Xendit API ' . $method . ' ' . $endpoint . ' - Status: ' . $httpCode,
            1, null, 'XenditPayment'
        );
        
        if ($error) {
            PrestaShopLogger::addLog('Xendit API Error: ' . $error, 3, null, 'XenditPayment');
            return false;
        }
        
        return json_decode($response, true);
    }

    /**
     * Validate callback from Xendit
     */
    public function validateCallback($headers, $body)
    {
        $callbackToken = Configuration::get('XENDIT_CALLBACK_TOKEN');
        
        if (!$callbackToken) {
            return true; // Skip validation if no token set
        }
        
        $receivedToken = isset($headers['X-CALLBACK-TOKEN']) ? $headers['X-CALLBACK-TOKEN'] : 
                        (isset($headers['x-callback-token']) ? $headers['x-callback-token'] : '');
        
        return $receivedToken === $callbackToken;
    }

    /**
     * Module configuration
     */
    public function getContent()
    {
        $output = '';
        
        if (Tools::isSubmit('submitXenditConfig')) {
            Configuration::updateValue('XENDIT_ENABLED', Tools::getValue('XENDIT_ENABLED'));
            Configuration::updateValue('XENDIT_MODE', Tools::getValue('XENDIT_MODE'));
            Configuration::updateValue('XENDIT_SECRET_KEY', Tools::getValue('XENDIT_SECRET_KEY'));
            Configuration::updateValue('XENDIT_PUBLIC_KEY', Tools::getValue('XENDIT_PUBLIC_KEY'));
            Configuration::updateValue('XENDIT_CALLBACK_TOKEN', Tools::getValue('XENDIT_CALLBACK_TOKEN'));
            Configuration::updateValue('XENDIT_VA_ENABLED', Tools::getValue('XENDIT_VA_ENABLED'));
            Configuration::updateValue('XENDIT_VA_BANKS', Tools::getValue('XENDIT_VA_BANKS'));
            Configuration::updateValue('XENDIT_EWALLET_ENABLED', Tools::getValue('XENDIT_EWALLET_ENABLED'));
            Configuration::updateValue('XENDIT_EWALLET_TYPES', Tools::getValue('XENDIT_EWALLET_TYPES'));
            Configuration::updateValue('XENDIT_QRIS_ENABLED', Tools::getValue('XENDIT_QRIS_ENABLED'));
            Configuration::updateValue('XENDIT_CC_ENABLED', Tools::getValue('XENDIT_CC_ENABLED'));
            Configuration::updateValue('XENDIT_INVOICE_DURATION', Tools::getValue('XENDIT_INVOICE_DURATION'));
            
            $output .= $this->displayConfirmation($this->l('Settings saved successfully!'));
        }
        
        // Display callback URL info
        $callbackUrl = $this->context->link->getModuleLink($this->name, 'callback');
        $output .= '<div class="alert alert-info">
            <h4>Xendit Webhook Setup</h4>
            <p>Set this URL as your callback/webhook URL in Xendit Dashboard:</p>
            <code>' . $callbackUrl . '</code>
        </div>';
        
        return $output . $this->displayForm();
    }

    public function displayForm()
    {
        $fields_form = [
            [
                'form' => [
                    'legend' => [
                        'title' => $this->l('Xendit API Settings'),
                        'icon' => 'icon-cogs'
                    ],
                    'input' => [
                        [
                            'type' => 'switch',
                            'label' => $this->l('Enable Xendit Payment'),
                            'name' => 'XENDIT_ENABLED',
                            'is_bool' => true,
                            'values' => [
                                ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Yes')],
                                ['id' => 'active_off', 'value' => 0, 'label' => $this->l('No')]
                            ]
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->l('Mode'),
                            'name' => 'XENDIT_MODE',
                            'options' => [
                                'query' => [
                                    ['id' => 'sandbox', 'name' => 'Sandbox (Testing)'],
                                    ['id' => 'live', 'name' => 'Live (Production)']
                                ],
                                'id' => 'id',
                                'name' => 'name'
                            ]
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->l('Secret API Key'),
                            'name' => 'XENDIT_SECRET_KEY',
                            'desc' => $this->l('Get from Xendit Dashboard > Settings > API Keys'),
                            'size' => 60
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->l('Public API Key'),
                            'name' => 'XENDIT_PUBLIC_KEY',
                            'size' => 60
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->l('Callback Verification Token'),
                            'name' => 'XENDIT_CALLBACK_TOKEN',
                            'desc' => $this->l('Optional: For webhook security verification'),
                            'size' => 60
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->l('Invoice Duration (seconds)'),
                            'name' => 'XENDIT_INVOICE_DURATION',
                            'desc' => $this->l('Default: 86400 (24 hours)'),
                            'class' => 'fixed-width-lg'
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
                        'title' => $this->l('Payment Methods'),
                        'icon' => 'icon-credit-card'
                    ],
                    'input' => [
                        [
                            'type' => 'switch',
                            'label' => $this->l('Enable Virtual Account'),
                            'name' => 'XENDIT_VA_ENABLED',
                            'is_bool' => true,
                            'values' => [
                                ['id' => 'va_on', 'value' => 1, 'label' => $this->l('Yes')],
                                ['id' => 'va_off', 'value' => 0, 'label' => $this->l('No')]
                            ]
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->l('VA Banks'),
                            'name' => 'XENDIT_VA_BANKS',
                            'desc' => $this->l('Comma separated: BCA,BNI,BRI,MANDIRI,PERMATA,BSI,BJB,CIMB,SAHABAT_SAMPOERNA'),
                            'size' => 60
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->l('Enable E-Wallet'),
                            'name' => 'XENDIT_EWALLET_ENABLED',
                            'is_bool' => true,
                            'values' => [
                                ['id' => 'ew_on', 'value' => 1, 'label' => $this->l('Yes')],
                                ['id' => 'ew_off', 'value' => 0, 'label' => $this->l('No')]
                            ]
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->l('E-Wallet Types'),
                            'name' => 'XENDIT_EWALLET_TYPES',
                            'desc' => $this->l('Comma separated: OVO,DANA,SHOPEEPAY,LINKAJA,ASTRAPAY,JENIUSPAY'),
                            'size' => 60
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->l('Enable QRIS'),
                            'name' => 'XENDIT_QRIS_ENABLED',
                            'is_bool' => true,
                            'values' => [
                                ['id' => 'qr_on', 'value' => 1, 'label' => $this->l('Yes')],
                                ['id' => 'qr_off', 'value' => 0, 'label' => $this->l('No')]
                            ]
                        ],
                        [
                            'type' => 'switch',
                            'label' => $this->l('Enable Credit Card'),
                            'name' => 'XENDIT_CC_ENABLED',
                            'is_bool' => true,
                            'values' => [
                                ['id' => 'cc_on', 'value' => 1, 'label' => $this->l('Yes')],
                                ['id' => 'cc_off', 'value' => 0, 'label' => $this->l('No')]
                            ]
                        ],
                    ],
                    'submit' => [
                        'title' => $this->l('Save'),
                        'class' => 'btn btn-default pull-right'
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
        $helper->submit_action = 'submitXenditConfig';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => [
                'XENDIT_ENABLED' => Configuration::get('XENDIT_ENABLED'),
                'XENDIT_MODE' => Configuration::get('XENDIT_MODE'),
                'XENDIT_SECRET_KEY' => Configuration::get('XENDIT_SECRET_KEY'),
                'XENDIT_PUBLIC_KEY' => Configuration::get('XENDIT_PUBLIC_KEY'),
                'XENDIT_CALLBACK_TOKEN' => Configuration::get('XENDIT_CALLBACK_TOKEN'),
                'XENDIT_VA_ENABLED' => Configuration::get('XENDIT_VA_ENABLED'),
                'XENDIT_VA_BANKS' => Configuration::get('XENDIT_VA_BANKS'),
                'XENDIT_EWALLET_ENABLED' => Configuration::get('XENDIT_EWALLET_ENABLED'),
                'XENDIT_EWALLET_TYPES' => Configuration::get('XENDIT_EWALLET_TYPES'),
                'XENDIT_QRIS_ENABLED' => Configuration::get('XENDIT_QRIS_ENABLED'),
                'XENDIT_CC_ENABLED' => Configuration::get('XENDIT_CC_ENABLED'),
                'XENDIT_INVOICE_DURATION' => Configuration::get('XENDIT_INVOICE_DURATION'),
            ],
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm($fields_form);
    }
}
