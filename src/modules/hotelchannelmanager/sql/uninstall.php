<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

$sql = [];

// Hapus tabel yang dibuat oleh modul (urutan penting karena foreign key)
$sql[] = 'DROP TABLE IF EXISTS `'._DB_PREFIX_.'hotel_channel_booking`';
$sql[] = 'DROP TABLE IF EXISTS `'._DB_PREFIX_.'hotel_sync_queue`';
$sql[] = 'DROP TABLE IF EXISTS `'._DB_PREFIX_.'hotel_rate_mapping`';
$sql[] = 'DROP TABLE IF EXISTS `'._DB_PREFIX_.'hotel_room_mapping`';
$sql[] = 'DROP TABLE IF EXISTS `'._DB_PREFIX_.'hotel_channel_log`';
$sql[] = 'DROP TABLE IF EXISTS `'._DB_PREFIX_.'hotel_channel_mapping`';
$sql[] = 'DROP TABLE IF EXISTS `'._DB_PREFIX_.'hotel_channel`';

// Hapus konfigurasi
$config = [
    'HOTELCHANNELMANAGER_API_KEY',
    // Tambahkan konfigurasi lain yang perlu dihapus
];

foreach ($config as $key) {
    Configuration::deleteByName($key);
}

// Hapus tab admin
$id_tab = (int)Tab::getIdFromClassName('AdminHotelChannelManager');
if ($id_tab) {
    $tab = new Tab($id_tab);
    $tab->delete();
}

// Hapus direktori upload jika ada
$upload_dir = _PS_MODULE_DIR_.'hotelchannelmanager/uploads/';
if (file_exists($upload_dir)) {
    Tools::deleteDirectory($upload_dir, true);
}

// Jalankan query uninstall
foreach ($sql as $query) {
    if (!Db::getInstance()->execute($query)) {
        return false;
    }
}

return true;
