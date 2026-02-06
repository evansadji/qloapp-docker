# Installation Guide - Hotel Channel Manager

## Prerequisites

- PrestaShop 1.7.x atau lebih tinggi
- PHP 7.2 atau lebih tinggi
- MySQL 5.6 atau lebih tinggi
- cURL extension enabled
- SSL certificate (untuk webhook)

## Step-by-Step Installation

### 1. Upload Module

```bash
# Upload folder ke modules directory
cd /path/to/prestashop/modules/
# Pastikan folder bernama 'hotelchannelmanager'
```

### 2. Set Permissions

```bash
chmod 755 hotelchannelmanager
chmod 755 hotelchannelmanager/cron.php
chmod 777 hotelchannelmanager/logs
```

### 3. Install via Back Office

1. Login ke PrestaShop Back Office
2. Go to **Modules > Module Manager**
3. Search "Hotel Channel Manager"
4. Click **Install**
5. Click **Configure**

### 4. Setup Traveloka

#### 4.1 Get API Credentials

1. Login ke [Traveloka Partner Portal](https://partner.traveloka.com)
2. Navigate to **Settings > API Access**
3. Create new API key
4. Copy **API Key** dan **API Secret**

#### 4.2 Configure in PrestaShop

1. Go to **Channel Manager > Add new channel**
2. Fill in:
   - **Name**: Traveloka Production
   - **Channel Type**: traveloka
   - **API Key**: [paste your API key]
   - **API Secret**: [paste your API secret]
   - **Active**: Yes
3. Click **Save**

#### 4.3 Setup Webhook

1. Copy webhook URL dari configuration page:
   ```
   https://yourdomain.com/module/hotelchannelmanager/webhook?channel=traveloka
   ```
2. Paste di Traveloka Partner Portal > **Settings > Webhooks**
3. Select events:
   - Booking Created
   - Booking Cancelled
   - Booking Modified

### 5. Setup Tiket.com

#### 5.1 Get API Credentials

1. Login ke [Tiket.com Partner](https://partner.tiket.com)
2. Request API access dari account manager
3. Receive **API Key** dan **Secret Key**

#### 5.2 Configure in PrestaShop

1. Go to **Channel Manager > Add new channel**
2. Fill in:
   - **Name**: Tiket.com Production
   - **Channel Type**: tiketcom
   - **API Key**: [paste your API key]
   - **API Secret**: [paste your secret key]
   - **Active**: Yes
3. Click **Save**

#### 5.3 Setup Webhook

1. Copy webhook URL:
   ```
   https://yourdomain.com/module/hotelchannelmanager/webhook?channel=tiketcom
   ```
2. Provide URL to Tiket.com account manager
3. They will configure webhook on their side

### 6. Map Room Types

#### 6.1 Auto-Sync Rooms

1. Go to **Channel Manager > Room Mapping**
2. Click **Sync Rooms from Channels**
3. Wait for sync to complete

#### 6.2 Manual Mapping

1. Click **Add new mapping**
2. Select:
   - **Channel**: Choose channel
   - **Product**: Choose your room type product
   - **Channel Hotel ID**: Your hotel ID from channel
   - **Channel Room ID**: Room type ID from channel
3. Click **Save**
4. Repeat for all room types

### 7. Setup Cron Job

#### Option A: Via Crontab (Recommended)

```bash
# Edit crontab
crontab -e

# Add this line (runs every 15 minutes)
*/15 * * * * php /path/to/prestashop/modules/hotelchannelmanager/cron.php >> /path/to/prestashop/modules/hotelchannelmanager/logs/cron.log 2>&1
```

#### Option B: Via URL

```bash
# Get cron token from configuration page
# Add to crontab:
*/15 * * * * curl "https://yourdomain.com/modules/hotelchannelmanager/cron.php?token=YOUR_TOKEN" >> /path/to/logs/cron.log 2>&1
```

#### Option C: Via Hosting Control Panel

If using cPanel, Plesk, or similar:

1. Go to **Cron Jobs** section
2. Add new cron job:
   - **Command**: `php /path/to/prestashop/modules/hotelchannelmanager/cron.php`
   - **Frequency**: Every 15 minutes
   - **Email**: Your email for notifications

### 8. Test Connection

```bash
cd /path/to/prestashop/modules/hotelchannelmanager
php tests/TestConnection.php
```

Expected output:
```
=== Channel Connection Test ===

Testing Traveloka Production (traveloka)...
  - Testing connection... ✓ SUCCESS
  - Fetching hotels... ✓ Found 1 hotels
  - Fetching room types for hotel HOTEL001... ✓ Found 5 room types
    Room types:
      - ROOM001: Deluxe Room
      - ROOM002: Superior Room
      - ROOM003: Suite Room
  ✓ All tests passed for Traveloka Production

=== Test completed ===
```

### 9. Initial Sync

1. Go to **Channel Manager**
2. Check statistics dashboard
3. Verify:
   - Active Channels: 2 (or your number)
   - Room Mappings: [your mapped rooms]
   - Pending Sync: 0

### 10. Monitor Logs

```bash
# View cron logs
tail -f /path/to/prestashop/modules/hotelchannelmanager/logs/cron_*.log

# View channel logs in database
SELECT * FROM ps_hotel_channel_log ORDER BY date_add DESC LIMIT 20;
```

## Troubleshooting

### Connection Failed

1. Check API credentials
2. Verify server IP is whitelisted
3. Check firewall settings
4. Test with curl:
   ```bash
   curl -v https://api.traveloka.com/v1/test
   ```

### Webhook Not Receiving

1. Verify SSL certificate is valid
2. Check webhook URL is accessible:
   ```bash
   curl -X POST https://yourdomain.com/module/hotelchannelmanager/webhook?channel=traveloka
   ```
3. Check server logs for errors
4. Verify webhook is registered in channel dashboard

### Sync Not Working

1. Check cron job is running:
   ```bash
   ps aux | grep cron
   ```
2. Check cron logs for errors
3. Verify room mappings are correct
4. Check sync queue:
   ```sql
   SELECT * FROM ps_hotel_sync_queue WHERE status = 'failed';
   ```

### Database Errors

If tables not created:
```bash
cd /path/to/prestashop/modules/hotelchannelmanager
php -r "include 'sql/install.php';"
```

## Support

For issues or questions:
- Email: support@yourcompany.com
- Documentation: https://docs.yourcompany.com
- GitHub: https://github.com/yourcompany/hotelchannelmanager

## Next Steps

1. ✅ Test booking flow
2. ✅ Monitor sync logs
3. ✅ Setup alerts for failed syncs
4. ✅ Train staff on channel management
5. ✅ Document your specific workflow
