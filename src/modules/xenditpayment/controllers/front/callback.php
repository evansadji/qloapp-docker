<?php
/**
 * Xendit Callback Controller
 * Handles webhook notifications from Xendit
 */

class XenditPaymentCallbackModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    
    public function postProcess()
    {
        // Get raw POST data
        $body = file_get_contents('php://input');
        $data = json_decode($body, true);
        
        // Log callback
        PrestaShopLogger::addLog(
            'Xendit Callback received: ' . $body,
            1, null, 'XenditPayment'
        );
        
        // Validate callback token
        $headers = getallheaders();
        if (!$this->module->validateCallback($headers, $body)) {
            header('HTTP/1.1 401 Unauthorized');
            die('Invalid callback token');
        }
        
        if (!$data || !isset($data['external_id'])) {
            header('HTTP/1.1 400 Bad Request');
            die('Invalid payload');
        }
        
        // Get transaction
        $xenditId = $data['id'];
        $transaction = $this->module->getTransactionByXenditId($xenditId);
        
        if (!$transaction) {
            // Try to find by external_id
            $externalId = $data['external_id'];
            $parts = explode('-', $externalId);
            if (count($parts) >= 2) {
                $cartId = (int)$parts[1];
                $transaction = $this->module->getTransactionByCartId($cartId);
            }
        }
        
        if (!$transaction) {
            header('HTTP/1.1 404 Not Found');
            die('Transaction not found');
        }
        
        $cartId = $transaction['id_cart'];
        $cart = new Cart($cartId);
        $status = strtoupper($data['status']);
        
        // Handle different statuses
        switch ($status) {
            case 'PAID':
            case 'SETTLED':
                // Payment successful
                $paidAt = isset($data['paid_at']) ? date('Y-m-d H:i:s', strtotime($data['paid_at'])) : date('Y-m-d H:i:s');
                
                // Check if order already exists
                $orderId = Order::getOrderByCartId($cartId);
                
                if (!$orderId) {
                    // Validate order (create it)
                    $customer = new Customer($cart->id_customer);
                    $currency = new Currency($cart->id_currency);
                    $total = (float)$cart->getOrderTotal(true, Cart::BOTH);
                    
                    $paymentMethod = 'Xendit';
                    if (isset($data['payment_method'])) {
                        $paymentMethod .= ' - ' . $data['payment_method'];
                    }
                    if (isset($data['payment_channel'])) {
                        $paymentMethod .= ' (' . $data['payment_channel'] . ')';
                    }
                    
                    $this->module->validateOrder(
                        $cartId,
                        Configuration::get('PS_OS_PAYMENT_ACCEPTED'),
                        $total,
                        $paymentMethod,
                        null,
                        ['transaction_id' => $xenditId],
                        (int)$currency->id,
                        false,
                        $customer->secure_key
                    );
                    
                    $orderId = $this->module->currentOrder;
                }
                
                // Update transaction
                $this->module->updateTransactionStatus($xenditId, 'PAID', $paidAt, $orderId);
                break;
                
            case 'EXPIRED':
                $this->module->updateTransactionStatus($xenditId, 'EXPIRED');
                
                // Create order with pending status if not exists
                $orderId = Order::getOrderByCartId($cartId);
                if ($orderId) {
                    $order = new Order($orderId);
                    $order->setCurrentState(Configuration::get('PS_OS_CANCELED'));
                }
                break;
                
            case 'FAILED':
                $this->module->updateTransactionStatus($xenditId, 'FAILED');
                break;
        }
        
        header('HTTP/1.1 200 OK');
        echo json_encode(['success' => true]);
        exit;
    }
}
