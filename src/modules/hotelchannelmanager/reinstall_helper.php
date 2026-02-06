<?php
/**
 * Helper script untuk reinstall module via command line
 * 
 * Usage:
 * docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/reinstall_helper.php
 */

// Load PrestaShop
require_once dirname(__FILE__) . '/../../config/config.inc.php';
require_once dirname(__FILE__) . '/../../init.php';

echo "=== Hotel Channel Manager - Reinstall Helper ===\n\n";

$moduleName = 'hotelchannelmanager';
$module = Module::getInstanceByName($moduleName);

if (!$module) {
    echo "❌ ERROR: Module not found!\n";
    exit(1);
}

// Uninstall if installed
if (Module::isInstalled($moduleName)) {
    echo "Step 1: Uninstalling existing module...\n";
    if ($module->uninstall()) {
        echo "✓ Uninstalled successfully\n\n";
    } else {
        echo "❌ Uninstall failed!\n";
        exit(1);
    }
}

// Reinstall
echo "Step 2: Installing module...\n";
if ($module->install()) {
    echo "✓ Installed successfully\n\n";
    
    echo "=== Reinstallation Complete! ===\n\n";
    echo "Module has been reinstalled with fresh data.\n";
    echo "You can now configure it in Back Office.\n\n";
    
} else {
    echo "❌ Installation failed!\n";
    exit(1);
}
