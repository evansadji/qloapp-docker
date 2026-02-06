# 🏠 Localhost Installation Guide

## Prerequisites ✅
- Docker sudah running (DONE ✓)
- PrestaShop accessible di http://localhost:8080
- phpMyAdmin di http://localhost:8081

---

## 📝 Step-by-Step Installation

### Step 1: Access PrestaShop Admin

1. Buka browser: **http://localhost:8080/admin254xuja5t** (atau cek folder admin Anda)
2. Login dengan credentials admin Anda

### Step 2: Install Module

#### Option A: Via Admin Panel (Recommended)

1. Login ke **Back Office**
2. Go to **Modules > Module Manager**
3. Klik **Upload a module**
4. Atau langsung cari "Hotel Channel Manager" di list modules
5. Klik **Install**

#### Option B: Via Command Line

```bash
# Masuk ke container
docker exec -it qloapps_web bash

# Install module via CLI
cd /var/www/html
php bin/console prestashop:module install hotelchannelmanager

# Atau manual via PHP
php -r "
require_once 'config/config.inc.php';
\$module = Module::getInstanceByName('hotelchannelmanager');
if (\$module->install()) {
    echo 'Module installed successfully!';
} else {
    echo 'Installation failed!';
}
"
```

### Step 3: Verify Installation

Setelah install, cek:

1. **Database Tables Created**
   - Go to phpMyAdmin: http://localhost:8081
   - Check tables:
     - `ps_hotel_channel`
     - `ps_hotel_room_mapping`
     - `ps_hotel_rate_mapping`
     - `ps_hotel_sync_queue`
     - `ps_hotel_channel_booking`
     - `ps_hotel_channel_log`

2. **Admin Menu**
   - Check menu: **Modules > Channel Manager**
   - Should see: Channel Manager & Room Mapping

3. **Module Configuration**
   - Go to **Modules > Module Manager**
   - Find "Hotel Channel Manager"
   - Click **Configure**

---

## 🧪 Testing (Localhost Mode)

### Test 1: Module Configuration

1. Go to **Modules > Module Manager > Hotel Channel Manager > Configure**
2. You should see:
   - Statistics dashboard
   - Webhook URLs
   - Cron job command
   - Settings form

### Test 2: Add Test Channel (Sandbox Mode)

1. Go to **Channel Manager > Add new channel**
2. Fill in:
   ```
   Name: Traveloka Sandbox
   Channel Type: traveloka
   API Key: test_api_key_123
   API Secret: test_secret_456
   Active: Yes
   ```
3. Click **Save**

### Test 3: Test Connection (Will Fail - Expected)

```bash
# Masuk ke container
docker exec -it qloapps_web bash

# Run test
cd /var/www/html/modules/hotelchannelmanager
php tests/TestConnection.php
```

**Expected Output:**
```
=== Channel Connection Test ===

Testing Traveloka Sandbox (traveloka)...
  - Testing connection... ✗ FAILED: Connection error
  
(This is normal - you need real API credentials)
```

### Test 4: Check Database

```sql
-- Via phpMyAdmin (http://localhost:8081)

-- Check channels
SELECT * FROM ps_hotel_channel;

-- Check logs
SELECT * FROM ps_hotel_channel_log ORDER BY date_add DESC LIMIT 10;

-- Check sync queue
SELECT * FROM ps_hotel_sync_queue;
```

---

## 🔧 Troubleshooting

### Issue 1: Module Not Showing in List

**Solution:**
```bash
# Clear cache
docker exec -it qloapps_web bash
cd /var/www/html
rm -rf var/cache/*
php bin/console cache:clear
```

### Issue 2: Installation Failed

**Check:**
1. File permissions
   ```bash
   docker exec -it qloapps_web bash
   chmod -R 755 /var/www/html/modules/hotelchannelmanager
   chmod -R 777 /var/www/html/modules/hotelchannelmanager/logs
   ```

2. Database connection
   ```bash
   # Test database
   docker exec -it qloapps_db mysql -u root -p
   # Enter password from .env
   SHOW DATABASES;
   USE your_database_name;
   SHOW TABLES;
   ```

3. PHP errors
   ```bash
   # Check PHP error log
   docker exec -it qloapps_web tail -f /var/log/apache2/error.log
   ```

### Issue 3: Tables Not Created

**Manual Installation:**
```bash
docker exec -it qloapps_web bash
cd /var/www/html/modules/hotelchannelmanager
php -r "include 'sql/install.php';"
```

Or via phpMyAdmin:
1. Go to http://localhost:8081
2. Select your database
3. Go to SQL tab
4. Copy-paste SQL from `sql/install.php`
5. Execute

---

## 🎯 Next Steps (After Installation)

### 1. Configure for Development

Since you're on localhost, you can't receive real webhooks. Here's what you can do:

#### A. Test with Mock Data

Create test file: `modules/hotelchannelmanager/tests/TestWebhook.php`

```php
<?php
require_once dirname(__FILE__) . '/../../../config/config.inc.php';
require_once dirname(__FILE__) . '/../../../init.php';
require_once dirname(__FILE__) . '/../services/WebhookHandler.php';

// Test booking data
$testBooking = [
    'event_type' => 'booking.created',
    'booking' => [
        'booking_id' => 'TEST' . time(),
        'hotel_id' => 'HOTEL001',
        'room_id' => 'ROOM001',
        'guest_name' => 'John Doe',
        'guest_email' => 'john@example.com',
        'guest_phone' => '+6281234567890',
        'check_in' => date('Y-m-d', strtotime('+7 days')),
        'check_out' => date('Y-m-d', strtotime('+9 days')),
        'num_rooms' => 1,
        'num_guests' => 2,
        'total_amount' => 1000000,
        'currency' => 'IDR',
        'status' => 'confirmed',
    ]
];

$handler = new WebhookHandler('traveloka');
$result = $handler->handle(json_encode($testBooking), []);

echo "Result: " . json_encode($result, JSON_PRETTY_PRINT) . "\n";
```

Run:
```bash
docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/tests/TestWebhook.php
```

#### B. Test Sync Queue

```bash
docker exec -it qloapps_web bash
cd /var/www/html/modules/hotelchannelmanager

# Test cron manually
php cron.php
```

### 2. Create Test Products (Room Types)

1. Go to **Catalog > Products**
2. Add new product:
   ```
   Name: Deluxe Room
   Type: Standard Product
   Price: 500000
   Quantity: 10
   ```
3. Save

### 3. Create Room Mapping

1. Go to **Channel Manager > Room Mapping**
2. Add new mapping:
   ```
   Channel: Traveloka Sandbox
   Product: Deluxe Room
   Channel Hotel ID: HOTEL001
   Channel Room ID: ROOM001
   ```
3. Save

### 4. Test Sync (Will Queue)

1. Update product price or stock
2. Check sync queue:
   ```sql
   SELECT * FROM ps_hotel_sync_queue ORDER BY date_add DESC;
   ```
3. Process queue manually:
   ```bash
   docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/cron.php
   ```

---

## 🌐 For Production Testing

When you're ready to test with real APIs:

### 1. Get Sandbox Credentials

**Traveloka:**
- Contact: partner-support@traveloka.com
- Request sandbox access
- Get sandbox API key & secret

**Tiket.com:**
- Contact: partner@tiket.com
- Request sandbox access
- Get sandbox credentials

### 2. Update Channel Configuration

1. Go to **Channel Manager**
2. Edit your test channel
3. Update with real sandbox credentials
4. Test connection

### 3. Setup Webhook Forwarding (for localhost)

Use ngrok or similar:

```bash
# Install ngrok
brew install ngrok  # macOS
# or download from https://ngrok.com

# Start tunnel
ngrok http 8080

# Copy HTTPS URL (e.g., https://abc123.ngrok.io)
# Register webhook:
# https://abc123.ngrok.io/module/hotelchannelmanager/webhook?channel=traveloka
```

---

## 📊 Monitoring on Localhost

### View Logs

```bash
# Cron logs
docker exec -it qloapps_web tail -f /var/www/html/modules/hotelchannelmanager/logs/cron_*.log

# Apache logs
docker exec -it qloapps_web tail -f /var/log/apache2/error.log
docker exec -it qloapps_web tail -f /var/log/apache2/access.log
```

### Database Monitoring

Via phpMyAdmin (http://localhost:8081):

```sql
-- Recent logs
SELECT * FROM ps_hotel_channel_log 
ORDER BY date_add DESC LIMIT 20;

-- Sync queue status
SELECT status, COUNT(*) as count 
FROM ps_hotel_sync_queue 
GROUP BY status;

-- Recent bookings
SELECT * FROM ps_hotel_channel_booking 
ORDER BY date_add DESC LIMIT 10;
```

---

## ✅ Checklist

After installation, verify:

- [ ] Module installed successfully
- [ ] 6 database tables created
- [ ] Admin menu "Channel Manager" visible
- [ ] Configuration page accessible
- [ ] Can add test channel
- [ ] Can add room mapping
- [ ] Logs directory writable
- [ ] Test scripts executable

---

## 🎓 Learning Path

1. **Day 1**: Install & explore admin interface
2. **Day 2**: Create test channels & room mappings
3. **Day 3**: Test sync queue with mock data
4. **Day 4**: Test webhook handler with mock data
5. **Day 5**: Get sandbox credentials & test real API
6. **Day 6**: Setup ngrok & test real webhooks
7. **Day 7**: Monitor & optimize

---

## 📞 Need Help?

If you encounter issues:

1. Check logs in `modules/hotelchannelmanager/logs/`
2. Check database logs in `ps_hotel_channel_log`
3. Check Apache error log
4. Review INSTALL.md for detailed steps
5. Check COMPLETION_REPORT.md for full feature list

---

**Happy Testing!** 🚀
