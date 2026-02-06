<?php
/**
 * Xendit Success Controller
 */

class XenditPaymentSuccessModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        parent::initContent();
        
        $cartId = (int)Tools::getValue('cart_id');
        
        if (!$cartId) {
            Tools::redirect('index.php');
        }
        
        // Get order by cart id
        $orderId = Order::getOrderByCartId($cartId);
        
        if ($orderId) {
            // Redirect to order confirmation page
            $order = new Order($orderId);
            $customer = new Customer($order->id_customer);
            
            Tools::redirect('index.php?controller=order-confirmation&id_cart=' . $cartId . 
                '&id_module=' . $this->module->id . 
                '&id_order=' . $orderId . 
                '&key=' . $customer->secure_key);
        } else {
            // Order not yet created, show waiting page
            $this->context->smarty->assign([
                'cart_id' => $cartId,
                'check_url' => $this->context->link->getModuleLink($this->module->name, 'check', ['cart_id' => $cartId])
            ]);
            
            $this->setTemplate('module:xenditpayment/views/templates/front/success.tpl');
        }
    }
}
