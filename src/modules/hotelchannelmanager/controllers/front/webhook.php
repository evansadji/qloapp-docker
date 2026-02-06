<?php
/**
 * Front controller untuk menerima webhook dari channels
 */

require_once _PS_MODULE_DIR_ . 'hotelchannelmanager/services/WebhookHandler.php';

class HotelChannelManagerWebhookModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    /**
     * Initialize controller
     */
    public function init()
    {
        parent::init();
        
        // Disable display
        $this->display_header = false;
        $this->display_footer = false;
    }

    /**
     * Post process - handle webhook
     */
    public function postProcess()
    {
        // Get channel type from URL parameter
        $channelType = Tools::getValue('channel');
        
        if (empty($channelType)) {
            $this->sendResponse(400, [
                'success' => false,
                'message' => 'Missing channel parameter'
            ]);
            return;
        }

        // Get raw POST data
        $payload = file_get_contents('php://input');
        
        // Get headers
        $headers = $this->getAllHeaders();

        // Create webhook handler
        $handler = new WebhookHandler($channelType);
        
        // Process webhook
        $result = $handler->handle($payload, $headers);

        // Send response
        $statusCode = $result['success'] ? 200 : 400;
        $this->sendResponse($statusCode, $result);
    }

    /**
     * Get all HTTP headers
     */
    private function getAllHeaders()
    {
        $headers = [];
        
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) == 'HTTP_') {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                $headers[$headerName] = $value;
            }
        }
        
        return $headers;
    }

    /**
     * Send JSON response
     */
    private function sendResponse($statusCode, $data)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
