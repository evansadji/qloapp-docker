# Hotel Channel Manager Module

Module PrestaShop untuk mengelola koneksi dengan OTA (Online Travel Agent) seperti Traveloka dan Tiket.com.

## Fitur

- ✅ Koneksi ke multiple channels (Traveloka, Tiket.com)
- ✅ Sinkronisasi inventory (rates & availability)
- ✅ Webhook untuk menerima booking dari channels
- ✅ Room mapping management
- ✅ Automatic sync via cron job
- ✅ Logging & error handling
- ✅ Retry mechanism untuk failed sync

## Instalasi

1. Upload folder `hotelchannelmanager` ke `/modules/`
2. Install module dari Back Office > Modules
3. Konfigurasi API credentials untuk setiap channel

## Konfigurasi

### 1. Setup Channel

1. Buka **Modules > Channel Manager**
2. Klik **Add new channel**
3. Isi informasi:
   - **Channel Name**: Nama channel (contoh: "Traveloka Production")
   - **Channel Type**: Pilih traveloka atau tiketcom
   - **API Key**: API key dari channel
   - **API Secret**: API secret dari channel
   - **Active**: Enable/disable channel

### 2. Setup Room Mapping

1. Buka **Channel Manager > Room Mapping**
2. Klik **Add new mapping**
3. Map room type lokal dengan channel room type:
   - **Channel**: Pilih channel
   - **Product**: Pilih product (room type) dari PrestaShop
   - **Channel Hotel ID**: Hotel ID dari channel
   - **Channel Room ID**: Room type ID dari channel

Atau gunakan **Sync Rooms from Channels** untuk auto-fetch room types.

### 3. Setup Webhook

Webhook URL untuk menerima notifikasi booking:

```
https://yourdomain.com/module/hotelchannelmanager/webhook?channel=traveloka
https://yourdomain.com/module/hotelchannelmanager/webhook?channel=tiketcom
```

Daftarkan URL ini di dashboard masing-masing channel.

### 4. Setup Cron Job

Untuk sinkronisasi otomatis, setup cron job:

```bash
# Jalankan setiap 15 menit
*/15 * * * * php /path/to/prestashop/modules/hotelchannelmanager/cron.php
```

Atau via URL (generate token dulu):

```bash
*/15 * * * * curl "https://yourdomain.com/modules/hotelchannelmanager/cron.php?token=YOUR_TOKEN"
```

Generate token:
```php
Configuration::updateValue('HOTELCHANNELMANAGER_CRON_TOKEN', Tools::passwdGen(32));
```

## API Credentials

### Traveloka

1. Daftar di [Traveloka Partner Portal](https://partner.traveloka.com)
2. Buat aplikasi baru
3. Dapatkan API Key dan API Secret
4. Whitelist IP server Anda
5. Setup webhook URL

**API Documentation**: https://developers.traveloka.com/docs/accommodation

### Tiket.com

1. Daftar di [Tiket.com Partner](https://partner.tiket.com)
2. Request API access
3. Dapatkan API Key dan Secret Key
4. Setup webhook URL

**API Documentation**: https://api-docs.tiket.com/

## Penggunaan

### Manual Sync

```php
// Sync specific channel untuk 30 hari ke depan
$startDate = date('Y-m-d');
$endDate = date('Y-m-d', strtotime('+30 days'));

SyncService::syncChannel(
    $idChannel, 
    $startDate, 
    $endDate, 
    SyncService::SYNC_TYPE_BOTH
);
```

### Queue Sync

```php
// Queue rate update
SyncService::queueRateUpdate($idChannel, $idRoomMapping, [
    ['date' => '2024-01-01', 'rate' => 500000, 'currency' => 'IDR'],
    ['date' => '2024-01-02', 'rate' => 550000, 'currency' => 'IDR'],
]);

// Queue availability update
SyncService::queueAvailabilityUpdate($idChannel, $idRoomMapping, [
    ['date' => '2024-01-01', 'available' => 10],
    ['date' => '2024-01-02', 'available' => 8],
]);
```

### Process Queue

```php
// Process pending queue (max 50 items)
$stats = SyncService::processPendingQueue(50);

echo "Processed: {$stats['processed']}\n";
echo "Success: {$stats['success']}\n";
echo "Failed: {$stats['failed']}\n";
```

## Struktur Database

### hotel_channel
Menyimpan konfigurasi channel (API credentials, settings)

### hotel_room_mapping
Mapping antara room type lokal dengan channel room type

### hotel_rate_mapping
Mapping rate plans (optional, untuk advanced usage)

### hotel_sync_queue
Queue untuk sinkronisasi inventory

### hotel_channel_booking
Booking yang diterima dari channels

### hotel_channel_log
Log aktivitas dan error

## Troubleshooting

### Sync Failed

1. Cek log di `modules/hotelchannelmanager/logs/`
2. Cek `hotel_channel_log` table
3. Verify API credentials
4. Cek koneksi internet server
5. Verify room mapping sudah benar

### Webhook Not Working

1. Verify webhook URL accessible dari internet
2. Cek SSL certificate valid
3. Verify signature validation
4. Cek `hotel_channel_log` untuk error details

### API Rate Limiting

Jika terkena rate limit:
1. Kurangi frekuensi cron job
2. Reduce batch size di `processPendingQueue()`
3. Implement exponential backoff

## Support

Untuk bantuan lebih lanjut:
- Email: support@yourcompany.com
- Documentation: https://docs.yourcompany.com

## License

MIT License
