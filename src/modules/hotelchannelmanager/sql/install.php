<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

$sql = [];

// Tabel untuk menyimpan channel (Traveloka, Tiket.com, dll)
$sql[] = 'CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'hotel_channel` (
    `id_hotel_channel` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(64) NOT NULL,
    `channel_type` VARCHAR(32) NOT NULL,
    `api_key` VARCHAR(255) DEFAULT NULL,
    `api_secret` VARCHAR(255) DEFAULT NULL,
    `additional_settings` TEXT DEFAULT NULL,
    `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
    `date_add` DATETIME NOT NULL,
    `date_upd` DATETIME NOT NULL,
    PRIMARY KEY (`id_hotel_channel`),
    KEY `channel_type` (`channel_type`),
    KEY `is_active` (`is_active`)
) ENGINE='._MYSQL_ENGINE_.' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabel untuk mapping kamar dengan channel
$sql[] = 'CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'hotel_channel_mapping` (
    `id_hotel_channel_mapping` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_hotel_channel` INT(11) UNSIGNED NOT NULL,
    `id_product` INT(11) UNSIGNED NOT NULL,
    `id_product_attribute` INT(11) UNSIGNED DEFAULT 0,
    `channel_room_id` VARCHAR(64) NOT NULL,
    `channel_room_name` VARCHAR(255) DEFAULT NULL,
    `date_add` DATETIME NOT NULL,
    `date_upd` DATETIME NOT NULL,
    PRIMARY KEY (`id_hotel_channel_mapping`),
    UNIQUE KEY `channel_room` (`id_hotel_channel`, `channel_room_id`),
    KEY `product` (`id_product`, `id_product_attribute`)
) ENGINE='._MYSQL_ENGINE_.' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabel untuk log sinkronisasi
$sql[] = 'CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'hotel_channel_log` (
    `id_hotel_channel_log` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_hotel_channel` INT(11) UNSIGNED DEFAULT NULL,
    `channel_type` VARCHAR(32) DEFAULT NULL,
    `action` VARCHAR(32) NOT NULL,
    `status` VARCHAR(32) NOT NULL,
    `message` TEXT,
    `data` LONGTEXT,
    `date_add` DATETIME NOT NULL,
    PRIMARY KEY (`id_hotel_channel_log`),
    KEY `channel` (`id_hotel_channel`),
    KEY `channel_type` (`channel_type`),
    KEY `action` (`action`),
    KEY `status` (`status`),
    KEY `date_add` (`date_add`)
) ENGINE='._MYSQL_ENGINE_.' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabel untuk room type mapping (lebih detail)
$sql[] = 'CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'hotel_room_mapping` (
    `id_hotel_room_mapping` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_hotel_channel` INT(11) UNSIGNED NOT NULL,
    `id_product` INT(11) UNSIGNED NOT NULL,
    `channel_hotel_id` VARCHAR(128) NOT NULL,
    `channel_room_id` VARCHAR(128) NOT NULL,
    `channel_room_name` VARCHAR(255) DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `date_add` DATETIME NOT NULL,
    `date_upd` DATETIME NOT NULL,
    PRIMARY KEY (`id_hotel_room_mapping`),
    UNIQUE KEY `channel_room` (`id_hotel_channel`, `channel_room_id`),
    KEY `id_hotel_channel` (`id_hotel_channel`),
    KEY `id_product` (`id_product`),
    KEY `is_active` (`is_active`)
) ENGINE='._MYSQL_ENGINE_.' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabel untuk rate plan mapping
$sql[] = 'CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'hotel_rate_mapping` (
    `id_hotel_rate_mapping` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_hotel_room_mapping` INT(11) UNSIGNED NOT NULL,
    `channel_rate_id` VARCHAR(128) NOT NULL,
    `channel_rate_name` VARCHAR(255) DEFAULT NULL,
    `rate_type` VARCHAR(32) DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `date_add` DATETIME NOT NULL,
    `date_upd` DATETIME NOT NULL,
    PRIMARY KEY (`id_hotel_rate_mapping`),
    UNIQUE KEY `channel_rate` (`id_hotel_room_mapping`, `channel_rate_id`),
    KEY `id_hotel_room_mapping` (`id_hotel_room_mapping`),
    KEY `is_active` (`is_active`)
) ENGINE='._MYSQL_ENGINE_.' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabel untuk inventory sync queue
$sql[] = 'CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'hotel_sync_queue` (
    `id_hotel_sync_queue` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_hotel_channel` INT(11) UNSIGNED NOT NULL,
    `id_hotel_room_mapping` INT(11) UNSIGNED DEFAULT NULL,
    `sync_type` VARCHAR(32) NOT NULL,
    `sync_data` TEXT NOT NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT "pending",
    `retry_count` INT(11) NOT NULL DEFAULT 0,
    `error_message` TEXT DEFAULT NULL,
    `date_add` DATETIME NOT NULL,
    `date_upd` DATETIME NOT NULL,
    `date_processed` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_hotel_sync_queue`),
    KEY `id_hotel_channel` (`id_hotel_channel`),
    KEY `status` (`status`),
    KEY `sync_type` (`sync_type`),
    KEY `date_add` (`date_add`)
) ENGINE='._MYSQL_ENGINE_.' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabel untuk channel bookings
$sql[] = 'CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'hotel_channel_booking` (
    `id_hotel_channel_booking` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_hotel_channel` INT(11) UNSIGNED NOT NULL,
    `id_order` INT(11) UNSIGNED DEFAULT NULL,
    `channel_booking_id` VARCHAR(128) NOT NULL,
    `channel_hotel_id` VARCHAR(128) NOT NULL,
    `channel_room_id` VARCHAR(128) NOT NULL,
    `guest_name` VARCHAR(255) NOT NULL,
    `guest_email` VARCHAR(255) DEFAULT NULL,
    `guest_phone` VARCHAR(64) DEFAULT NULL,
    `check_in` DATE NOT NULL,
    `check_out` DATE NOT NULL,
    `num_rooms` INT(11) NOT NULL DEFAULT 1,
    `num_guests` INT(11) NOT NULL DEFAULT 1,
    `total_amount` DECIMAL(20,6) NOT NULL,
    `currency` VARCHAR(3) NOT NULL,
    `booking_status` VARCHAR(32) NOT NULL,
    `booking_data` TEXT DEFAULT NULL,
    `date_add` DATETIME NOT NULL,
    `date_upd` DATETIME NOT NULL,
    PRIMARY KEY (`id_hotel_channel_booking`),
    UNIQUE KEY `channel_booking` (`id_hotel_channel`, `channel_booking_id`),
    KEY `id_hotel_channel` (`id_hotel_channel`),
    KEY `id_order` (`id_order`),
    KEY `booking_status` (`booking_status`),
    KEY `check_in` (`check_in`),
    KEY `check_out` (`check_out`)
) ENGINE='._MYSQL_ENGINE_.' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Menjalankan semua query SQL
foreach ($sql as $query) {
    if (!Db::getInstance()->execute($query)) {
        return false;
    }
}

return true;
