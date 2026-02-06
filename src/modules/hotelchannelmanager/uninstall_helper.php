<?php
/**
 * Helper script untuk uninstall module via command line
 * 
 * Usage:
 * docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/uninstall_helper.php
 */

// Load PrestaShop
require_once dirname(__FILE__) . '/../../config/config.inc.php';
require_once dirname(__FILE__) . '/../../init.php';

echo "=== Hotel Channel Manager - Uninstall Helper ===\n\n";

$moduleName = 'hotelchannelmanager';
$module = Module::getInstanceByName($moduleName);

if (!$module) {
    echo "❌ ERROR: Module not found!\n";
    exit(1);
}

if (!Module::isInstalled($moduleName)) {
    echo "⚠️  Module is not installed!\n";
    exit(0);
}

echo "⚠️  WARNING: This will remove all data!\n";
echo "  - All channels\n";
echo "  - All room mappings\n";
echo "  - All bookings\n";
echo "  - All logs\n";
echo "  - All sync queue\n\n";

// Confirm (skip in CLI mode)
if (php_sapi_name() === 'cli') {
    echo "Uninstalling module...\n";
    
    if ($module->uninstall()) {
        echo "✓ Module uninstalled successfully!\n\n";
        
        // Verify uninstallation
        echo "Verifying uninstallation...\n";
        
        // Check tables removed
        $tables = [
            'hotel_channel',
            'hotel_room_mapping',
            'hotel_rate_mapping',
            'hotel_sync_queue',
            'hotel_channel_booking',
            'hotel_channel_log',
        ];
        
        foreach ($tables as $table) {
            $exists = Db::getInstance()->executeS("SHOW TABLES LIKE '" . _DB_PREFIX_ . $table . "'");
            if (!$exists) {
                echo "  ✓ Table {$table} removed\n";
            } else {
                echo "  ⚠️  Table {$table} still exists\n";
            }
        }
        
        echo "\n✓ Uninstallation complete!\n";
        
    } else {
        echo "❌ Uninstallation failed!\n";
        exit(1);
    }
}
