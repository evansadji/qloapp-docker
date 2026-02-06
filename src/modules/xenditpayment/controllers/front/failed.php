<?php
/**
 * Xendit Failed Controller
 */

class XenditPaymentFailedModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        parent::initContent();
        
        $this->errors[] = $this->module->l('Payment was cancelled or failed. Please try again.');
        $this->redirectWithNotifications('index.php?controller=order&step=1');
    }
}
