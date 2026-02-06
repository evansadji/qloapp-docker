<?php
/**
 * Admin Controller for Xendit Payment
 */

class AdminXenditPaymentController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
    }

    public function initContent()
    {
        parent::initContent();
        
        // Redirect to module configuration
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminModules') . '&configure=xenditpayment');
    }
}
