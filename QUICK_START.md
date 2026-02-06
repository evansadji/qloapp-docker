# 🚀 Quick Start - Hotel Channel Manager

## Langkah Cepat Install Module di Localhost

### 1️⃣ Pastikan Docker Running

```bash
# Cek status
docker-compose ps

# Jika belum running, start:
docker-compose up -d
```

### 2️⃣ Install Module via Command Line

```bash
# Install module
docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/install_helper.php
```

**Expected Output:**
```
=== Hotel Channel Manager - Installation Helper ===

✓ Module found: Hotel Channel Manager
  Version: 1.0.0
  Author: Your Name

Installing module...
✓ Module installed successfully!

Verifying installation...
  ✓ Table hotel_channel created
  ✓ Table hotel_room_mapping created
  ✓ Table hotel_rate_mapping created
  ✓ Table hotel_sync_queue created
  ✓ Table hotel_channel_booking created
  ✓ Table hotel_channel_log created

✓ All database tables created successfully!
✓ Configuration created
✓ Admin menu created

=== Installation Complete! ===
```

### 3️⃣ Access Admin Panel

1. **Open Browser:** http://localhost:8080/admin254xuja5t
2. **Login** dengan credentials admin Anda
3. **Go to:** Modules > Module Manager
4. **Search:** "Hotel Channel Manager"
5. **Click:** Configure

### 4️⃣ Verify Installation

#### Via phpMyAdmin:
1. Open: http://localhost:8081
2. Login (credentials dari .env)
3. Check tables:
   - `ps_hotel_channel`
   - `ps_hotel_room_mapping`
   - `ps_hotel_rate_mapping`
   - `ps_hotel_sync_queue`
   - `ps_hotel_channel_booking`
   - `ps_hotel_channel_log`

#### Via Command Line:
```bash
# Check tables
docker exec -it qloapps_db mysql -u root -p -e "USE your_db_name; SHOW TABLES LIKE 'ps_hotel_%';"
```

---

## 🧪 Testing Module

### Test 1: Add Test Channel

1. Go to **Channel Manager > Add new channel**
2. Fill:
   ```
   Name: Traveloka Test
   Type: traveloka
   API Key: test_key_123
   API Secret: test_secret_456
   Active: Yes
   ```
3. Save

### Test 2: Add Test Product (Room)

1. Go to **Catalog > Products > Add new**
2. Fill:
   ```
   Name: Deluxe Room
   Price: 500000
   Quantity: 10
   ```
3. Save

### Test 3: Create Room Mapping

1. Go to **Channel Manager > Room Mapping > Add new**
2. Fill:
   ```
   Channel: Traveloka Test
   Product: Deluxe Room
   Channel Hotel ID: HOTEL001
   Channel Room ID: ROOM001
   ```
3. Save

### Test 4: Test Sync Queue

```bash
# Update product price di admin panel
# Then check sync queue:

docker exec -it qloapps_db mysql -u root -p -e "
USE your_db_name;
SELECT * FROM ps_hotel_sync_queue ORDER BY date_add DESC LIMIT 5;
"
```

### Test 5: Run Cron Manually

```bash
docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/cron.php
```

---

## 🔧 Troubleshooting

### Module Not Found?

```bash
# Check if folder exists
docker exec -it qloapps_web ls -la /var/www/html/modules/ | grep hotel

# Check permissions
docker exec -it qloapps_web chmod -R 755 /var/www/html/modules/hotelchannelmanager
docker exec -it qloapps_web chmod -R 777 /var/www/html/modules/hotelchannelmanager/logs
```

### Installation Failed?

```bash
# Check PHP errors
docker exec -it qloapps_web tail -f /var/log/apache2/error.log

# Try manual SQL installation
docker exec -it qloapps_web php -r "
require_once '/var/www/html/config/config.inc.php';
include '/var/www/html/modules/hotelchannelmanager/sql/install.php';
"
```

### Clear Cache

```bash
docker exec -it qloapps_web rm -rf /var/www/html/var/cache/*
```

### Reinstall Module

```bash
# Uninstall
docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/uninstall_helper.php

# Reinstall
docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/install_helper.php
```

---

## 📊 Monitoring

### View Logs

```bash
# Module logs
docker exec -it qloapps_web tail -f /var/www/html/modules/hotelchannelmanager/logs/cron_*.log

# Apache logs
docker exec -it qloapps_web tail -f /var/log/apache2/error.log
```

### Check Database

Via phpMyAdmin (http://localhost:8081):

```sql
-- Recent activity
SELECT * FROM ps_hotel_channel_log ORDER BY date_add DESC LIMIT 20;

-- Sync queue status
SELECT status, COUNT(*) FROM ps_hotel_sync_queue GROUP BY status;

-- Channels
SELECT * FROM ps_hotel_channel;

-- Room mappings
SELECT * FROM ps_hotel_room_mapping;
```

---

## 🎯 Next Steps

1. ✅ Module installed
2. ✅ Test channel added
3. ✅ Test product created
4. ✅ Room mapping created
5. ⏭️ Get real API credentials (sandbox)
6. ⏭️ Test with real API
7. ⏭️ Setup ngrok for webhook testing
8. ⏭️ Production deployment

---

## 📚 Documentation

- **LOCALHOST_GUIDE.md** - Detailed localhost guide
- **INSTALL.md** - Full installation guide
- **README.md** - User manual
- **API_REFERENCE.md** - API documentation
- **COMPLETION_REPORT.md** - Feature list

---

## 🆘 Need Help?

### Common Commands

```bash
# Install module
docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/install_helper.php

# Uninstall module
docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/uninstall_helper.php

# Reinstall module
docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/reinstall_helper.php

# Test connection
docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/tests/TestConnection.php

# Run cron
docker exec -it qloapps_web php /var/www/html/modules/hotelchannelmanager/cron.php

# Check logs
docker exec -it qloapps_web tail -f /var/www/html/modules/hotelchannelmanager/logs/cron_*.log
```

### Access URLs

- **PrestaShop:** http://localhost:8080
- **Admin Panel:** http://localhost:8080/admin254xuja5t
- **phpMyAdmin:** http://localhost:8081
- **Module Config:** http://localhost:8080/admin254xuja5t/index.php?controller=AdminModules&configure=hotelchannelmanager

---

**Selamat mencoba!** 🎉
