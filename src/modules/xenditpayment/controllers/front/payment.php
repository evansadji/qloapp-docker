<?php
/**
 * Xendit Payment Controller
 */

class XenditPaymentPaymentModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        parent::initContent();

        $cart = $this->context->cart;
        
        if (!$this->module->active || $cart->id_customer == 0 || $cart->id_address_delivery == 0 || $cart->id_address_invoice == 0) {
            Tools::redirect('index.php?controller=order&step=1');
        }

        // Check if currency is allowed
        $authorized = false;
        foreach (Module::getPaymentModules() as $module) {
            if ($module['name'] == 'xenditpayment') {
                $authorized = true;
                break;
            }
        }

        if (!$authorized) {
            die($this->module->l('This payment method is not available.', 'payment'));
        }

        // Create Xendit Invoice
        $invoice = $this->module->createInvoice($cart);
        
        if ($invoice && isset($invoice['invoice_url'])) {
            // Redirect to Xendit payment page
            Tools::redirect($invoice['invoice_url']);
        } else {
            $this->errors[] = $this->module->l('Error creating payment. Please try again.', 'payment');
            $this->redirectWithNotifications('index.php?controller=order&step=1');
        }
    }
}
