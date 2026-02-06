# API Reference - Hotel Channel Manager

## Traveloka API

### Base URL
```
Production: https://api.traveloka.com/v1
Sandbox: https://api-sandbox.traveloka.com/v1
```

### Authentication
```php
Headers:
  X-API-Key: YOUR_API_KEY
  X-API-Signature: HMAC_SHA256_SIGNATURE
  Content-Type: application/json
```

### Endpoints

#### 1. Test Connection
```
GET /test
```

Response:
```json
{
  "status": "SUCCESS",
  "message": "Connection successful"
}
```

#### 2. Get Hotels
```
GET /hotels
```

Response:
```json
{
  "status": "SUCCESS",
  "data": [
    {
      "id": "HOTEL001",
      "name": "Grand Hotel",
      "address": "Jl. Example No. 123",
      "city": "Jakarta"
    }
  ]
}
```

#### 3. Get Room Types
```
GET /hotels/{hotel_id}/room-types
```

Response:
```json
{
  "status": "SUCCESS",
  "data": [
    {
      "id": "ROOM001",
      "name": "Deluxe Room",
      "max_occupancy": 2,
      "bed_type": "King"
    }
  ]
}
```

#### 4. Update Rates
```
PUT /hotels/{hotel_id}/room-types/{room_id}/rates
```

Request:
```json
{
  "rates": [
    {
      "date": "2024-01-15",
      "rate": 500000,
      "currency": "IDR"
    }
  ]
}
```

#### 5. Update Availability
```
PUT /hotels/{hotel_id}/room-types/{room_id}/availability
```

Request:
```json
{
  "availability": [
    {
      "date": "2024-01-15",
      "available": 10
    }
  ]
}
```

### Webhooks

#### Booking Created
```json
{
  "event_type": "booking.created",
  "booking": {
    "booking_id": "TRV123456",
    "hotel_id": "HOTEL001",
    "room_id": "ROOM001",
    "guest_name": "John Doe",
    "guest_email": "john@example.com",
    "guest_phone": "+6281234567890",
    "check_in": "2024-01-15",
    "check_out": "2024-01-17",
    "num_rooms": 1,
    "num_guests": 2,
    "total_amount": 1000000,
    "currency": "IDR",
    "status": "confirmed"
  }
}
```

---

## Tiket.com API

### Base URL
```
Production: https://api.tiket.com
Sandbox: https://api-sandbox.tiket.com
```

### Authentication
```php
// Step 1: Get Token
POST /apiv1/payexpress
Body: method=getToken&secretkey=YOUR_SECRET&output=json

Response:
{
  "token": "abc123...",
  "expired_time": "2024-01-15 12:00:00"
}

// Step 2: Use Token in requests
All requests: ?token=abc123&output=json
```

### Endpoints

#### 1. Check Token
```
GET /check_token?token=YOUR_TOKEN&output=json
```

Response:
```json
{
  "diagnostic": {
    "status": 200,
    "elapsetime": "0.1234"
  }
}
```

#### 2. Get Hotels
```
GET /partner/hotel/fs/hotels?token=YOUR_TOKEN&output=json&rows=100&page=1
```

Response:
```json
{
  "diagnostic": {
    "status": 200
  },
  "results": {
    "result": [
      {
        "hotel_id": "HOTEL001",
        "hotel_name": "Grand Hotel",
        "address": "Jl. Example No. 123",
        "city": "Jakarta"
      }
    ]
  }
}
```

#### 3. Get Room Types
```
GET /partner/hotel/fs/hotels/{hotel_id}/room-types?token=YOUR_TOKEN&output=json
```

Response:
```json
{
  "diagnostic": {
    "status": 200
  },
  "results": {
    "result": [
      {
        "room_id": "ROOM001",
        "room_name": "Deluxe Room",
        "max_occupancy": 2
      }
    ]
  }
}
```

#### 4. Update Rates
```
POST /partner/hotel/fs/hotels/{hotel_id}/update-rates
```

Request:
```json
{
  "token": "YOUR_TOKEN",
  "room_id": "ROOM001",
  "rates": [
    {
      "date": "2024-01-15",
      "rate": 500000,
      "currency": "IDR"
    }
  ]
}
```

#### 5. Update Availability
```
POST /partner/hotel/fs/hotels/{hotel_id}/update-availability
```

Request:
```json
{
  "token": "YOUR_TOKEN",
  "room_id": "ROOM001",
  "availability": [
    {
      "date": "2024-01-15",
      "available": 10
    }
  ]
}
```

### Webhooks

#### New Booking
```json
{
  "type": "new_booking",
  "data": {
    "booking_id": "TKT123456",
    "hotel_id": "HOTEL001",
    "room_id": "ROOM001",
    "guest_name": "John Doe",
    "guest_email": "john@example.com",
    "check_in": "2024-01-15",
    "check_out": "2024-01-17",
    "num_rooms": 1,
    "num_guests": 2,
    "total_amount": 1000000,
    "currency": "IDR",
    "status": "confirmed"
  }
}
```

---

## Error Codes

### Traveloka
- `400` - Bad Request (invalid parameters)
- `401` - Unauthorized (invalid API key)
- `403` - Forbidden (IP not whitelisted)
- `404` - Not Found (resource doesn't exist)
- `429` - Too Many Requests (rate limit exceeded)
- `500` - Internal Server Error

### Tiket.com
- `200` - Success
- `400` - Bad Request
- `401` - Invalid Token
- `403` - Access Denied
- `404` - Not Found
- `500` - Server Error

---

## Rate Limits

### Traveloka
- 100 requests per minute per API key
- 10,000 requests per day per API key

### Tiket.com
- 60 requests per minute per token
- Token expires after 1 hour

---

## Best Practices

1. **Cache tokens** - Don't request new token for every API call
2. **Batch updates** - Update multiple dates in single request
3. **Handle rate limits** - Implement exponential backoff
4. **Validate data** - Check data before sending to API
5. **Log everything** - Keep detailed logs for debugging
6. **Monitor webhooks** - Set up alerts for webhook failures
7. **Test in sandbox** - Always test in sandbox before production

---

## Support Contacts

### Traveloka
- Email: partner-support@traveloka.com
- Phone: +62 21 xxxx xxxx
- Documentation: https://developers.traveloka.com

### Tiket.com
- Email: partner@tiket.com
- Phone: +62 21 xxxx xxxx
- Documentation: https://api-docs.tiket.com
