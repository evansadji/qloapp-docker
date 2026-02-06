<?php
/**
 * Helper script untuk install module via command line
 * 
 * Usage:
 * docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/install_helper.php
 */

// Load PrestaShop
require_once dirname(__FILE__) . '/../../config/config.inc.php';
require_once dirname(__FILE__) . '/../../init.php';

echo "=== Hotel Channel Manager - Installation Helper ===\n\n";

// Check if module exists
$moduleName = 'hotelchannelmanager';
$module = Module::getInstanceByName($moduleName);

if (!$module) {
    echo "❌ ERROR: Module not found!\n";
    echo "   Make sure the module folder exists in /modules/hotelchannelmanager/\n";
    exit(1);
}

echo "✓ Module found: {$module->displayName}\n";
echo "  Version: {$module->version}\n";
echo "  Author: {$module->author}\n\n";

// Check if already installed
if (Module::isInstalled($moduleName)) {
    echo "⚠️  Module is already installed!\n\n";
    echo "Options:\n";
    echo "1. Uninstall first: php uninstall_helper.php\n";
    echo "2. Or reinstall: php reinstall_helper.php\n";
    exit(0);
}

// Install module
echo "Installing module...\n";

if ($module->install()) {
    echo "✓ Module installed successfully!\n\n";
    
    // Verify installation
    echo "Verifying installation...\n";
    
    // Check tables
    $tables = [
        'hotel_channel',
        'hotel_room_mapping',
        'hotel_rate_mapping',
        'hotel_sync_queue',
        'hotel_channel_booking',
        'hotel_channel_log',
    ];
    
    $allTablesExist = true;
    foreach ($tables as $table) {
        $exists = Db::getInstance()->executeS("SHOW TABLES LIKE '" . _DB_PREFIX_ . $table . "'");
        if ($exists) {
            echo "  ✓ Table {$table} created\n";
        } else {
            echo "  ❌ Table {$table} NOT created\n";
            $allTablesExist = false;
        }
    }
    
    if ($allTablesExist) {
        echo "\n✓ All database tables created successfully!\n";
    } else {
        echo "\n⚠️  Some tables were not created. You may need to run sql/install.php manually.\n";
    }
    
    // Check configuration
    $cronToken = Configuration::get('HOTELCHANNELMANAGER_CRON_TOKEN');
    if ($cronToken) {
        echo "✓ Configuration created\n";
        echo "  Cron Token: {$cronToken}\n";
    }
    
    // Check tabs
    $tabId = Tab::getIdFromClassName('AdminHotelChannelManager');
    if ($tabId) {
        echo "✓ Admin menu created\n";
    }
    
    echo "\n=== Installation Complete! ===\n\n";
    echo "Next steps:\n";
    echo "1. Go to Back Office > Modules > Module Manager\n";
    echo "2. Find 'Hotel Channel Manager'\n";
    echo "3. Click 'Configure'\n";
    echo "4. Add your channels (Traveloka, Tiket.com)\n\n";
    
    echo "Or access directly:\n";
    echo "http://localhost:8080/admin254xuja5t/index.php?controller=AdminModules&configure=hotelchannelmanager\n\n";
    
} else {
    echo "❌ Installation failed!\n\n";
    echo "Errors:\n";
    if (method_exists($module, 'getErrors')) {
        foreach ($module->getErrors() as $error) {
            echo "  - {$error}\n";
        }
    }
    echo "\nCheck logs for more details:\n";
    echo "  - Apache error log: /var/log/apache2/error.log\n";
    echo "  - PrestaShop log: /var/www/html/var/logs/\n";
    exit(1);
}
