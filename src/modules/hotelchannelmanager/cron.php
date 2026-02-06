<?php
/**
 * Cron job untuk sinkronisasi otomatis
 * 
 * Cara penggunaan:
 * 1. Via URL: https://yourdomain.com/modules/hotelchannelmanager/cron.php?token=YOUR_SECURE_TOKEN
 * 2. Via CLI: php /path/to/prestashop/modules/hotelchannelmanager/cron.php
 * 
 * Setup crontab (jalankan setiap 15 menit):
 * */15 * * * * php /path/to/prestashop/modules/hotelchannelmanager/cron.php
 */

// Load PrestaShop
require_once dirname(__FILE__) . '/../../config/config.inc.php';
require_once dirname(__FILE__) . '/../../init.php';
require_once dirname(__FILE__) . '/services/SyncService.php';

// Security token
define('CRON_SECURE_TOKEN', Configuration::get('HOTELCHANNELMANAGER_CRON_TOKEN'));

// Validate token if accessed via web
if (php_sapi_name() !== 'cli') {
    $token = Tools::getValue('token');
    
    if (empty(CRON_SECURE_TOKEN) || $token !== CRON_SECURE_TOKEN) {
        http_response_code(403);
        die('Access denied');
    }
}

// Log start
$startTime = microtime(true);
$logFile = dirname(__FILE__) . '/logs/cron_' . date('Y-m-d') . '.log';
$logDir = dirname($logFile);

if (!file_exists($logDir)) {
    mkdir($logDir, 0755, true);
}

function logMessage($message)
{
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[{$timestamp}] {$message}\n", FILE_APPEND);
    
    if (php_sapi_name() === 'cli') {
        echo "[{$timestamp}] {$message}\n";
    }
}

logMessage('=== Cron job started ===');

try {
    // Process pending sync queue
    logMessage('Processing pending sync queue...');
    $stats = SyncService::processPendingQueue(50); // Process max 50 items
    
    logMessage(sprintf(
        'Queue processed: %d items (Success: %d, Failed: %d)',
        $stats['processed'],
        $stats['success'],
        $stats['failed']
    ));

    // Auto-sync for next 30 days (optional - uncomment if needed)
    /*
    logMessage('Starting auto-sync for next 30 days...');
    $startDate = date('Y-m-d');
    $endDate = date('Y-m-d', strtotime('+30 days'));
    
    $syncResult = SyncService::syncAllChannels($startDate, $endDate, SyncService::SYNC_TYPE_BOTH);
    
    if ($syncResult) {
        logMessage('Auto-sync completed successfully');
    } else {
        logMessage('Auto-sync failed or no channels to sync');
    }
    */

    // Clean old logs (older than 30 days)
    logMessage('Cleaning old logs...');
    $oldLogs = glob(dirname($logFile) . '/cron_*.log');
    $cutoffDate = strtotime('-30 days');
    $deletedCount = 0;
    
    foreach ($oldLogs as $log) {
        if (filemtime($log) < $cutoffDate) {
            unlink($log);
            $deletedCount++;
        }
    }
    
    if ($deletedCount > 0) {
        logMessage("Deleted {$deletedCount} old log files");
    }

    // Calculate execution time
    $executionTime = round(microtime(true) - $startTime, 2);
    logMessage("=== Cron job completed in {$executionTime} seconds ===");

    // Return success
    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'stats' => $stats,
            'execution_time' => $executionTime
        ]);
    }

} catch (Exception $e) {
    logMessage('ERROR: ' . $e->getMessage());
    logMessage('Stack trace: ' . $e->getTraceAsString());
    
    if (php_sapi_name() !== 'cli') {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
    
    exit(1);
}
