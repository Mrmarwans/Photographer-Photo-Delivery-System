# 📮 Postman Testing Guide - Phase 11 Customer Gallery Access

## 🎯 Overview

This guide will help you test the Customer Gallery Access API using Postman with demo data.

---

## 📋 Prerequisites

✅ Backend server running (`php artisan serve`)  
✅ Database seeded with test data  
✅ Postman installed  

---

## Step 1: Seed Test Data

Run this command to create test data:

```bash
cd backend
php artisan db:seed --class=CustomerGalleryTestSeeder
```

**What it creates**:
- ✅ Customer: `customer@test.com`
- ✅ Published Gallery: "Smith Wedding" (ID: 3)
- ✅ 5 Photos in the gallery
- ✅ Active gallery access
- ✅ Draft Gallery: "Summer Portraits" (should be hidden)

**Expected Output**:
```
==========================================
Test Data Created Successfully!
==========================================

📧 Customer Email: customer@test.com
🔑 Password: password (not needed - uses OTP)
🎨 Published Gallery ID: 3
📸 Photos: 5
🚫 Draft Gallery ID: 4 (hidden)
```

---

## Step 2: Import Postman Collection

1. Open Postman
2. Click **Import** button (top left)
3. Select the file: `POSTMAN_CUSTOMER_GALLERY_COLLECTION.json`
4. Collection will appear: "Phase 11 - Customer Gallery Access"

---

## Step 3: Set Environment Variables

The collection uses these variables:

| Variable | Value | Description |
|----------|-------|-------------|
| `base_url` | `http://localhost:8000` | Backend URL |
| `customer_token` | (auto-set) | Auth token after OTP verification |
| `gallery_id` | (auto-set) | Gallery ID from first request |

**Manual setup** (if needed):
1. Click the **Environment** quick look icon (eye icon)
2. Add a new environment called "Local"
3. Add variable: `base_url` = `http://localhost:8000`

---

## Step 4: Testing Flow

### Test Sequence (Follow this order)

---

### 🔐 **1. Authentication Flow**

#### **1.1 Request OTP**

**Endpoint**: `POST /api/customer/auth/request-otp`

**Request Body**:
```json
{
  "email": "customer@test.com"
}
```

**Expected Response** (200 OK):
```json
{
  "success": true,
  "message": "If this email is registered, a verification code has been sent."
}
```

**What to do next**:
- Check database for OTP (see step 1.2)

---

#### **1.2 Get OTP from Database**

Run this SQL query in your MySQL client:

```sql
SELECT * FROM otp_verifications 
WHERE email = 'customer@test.com' 
ORDER BY created_at DESC 
LIMIT 1;
```

**Copy the OTP code** (it's hashed, but you can see when it was created)

**Alternative**: Check `storage/logs/laravel.log` if using `log` mail driver

---

#### **1.3 Verify OTP**

**Endpoint**: `POST /api/customer/auth/verify-otp`

**Request Body**:
```json
{
  "email": "customer@test.com",
  "otp": "123456"
}
```
*(Replace `123456` with actual OTP from database)*

**Expected Response** (200 OK):
```json
{
  "success": true,
  "message": "Authentication successful.",
  "data": {
    "token": "1|abc123def456...",
    "customer": {
      "id": 4,
      "name": "John Smith",
      "email": "customer@test.com"
    }
  }
}
```

**✅ Token is automatically saved to environment variable!**

---

#### **1.4 Get Customer Info**

**Endpoint**: `GET /api/customer/auth/me`

**Headers**:
```
Authorization: Bearer {{customer_token}}
Accept: application/json
```

**Expected Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "customer": {
      "id": 4,
      "name": "John Smith",
      "email": "customer@test.com",
      "phone": "555-1234"
    }
  }
}
```

---

### 🖼️ **2. Gallery Access**

#### **2.1 Get All Galleries**

**Endpoint**: `GET /api/customer/galleries`

**Headers**:
```
Authorization: Bearer {{customer_token}}
Accept: application/json
```

**Expected Response** (200 OK):
```json
{
  "success": true,
  "message": "",
  "data": {
    "galleries": [
      {
        "id": 3,
        "title": "Smith Wedding",
        "description": "Your beautiful wedding day captured in 59 stunning photos.",
        "published_at": "2024-12-21T12:00:00+00:00",
        "expires_at": "2025-01-23T12:00:00+00:00",
        "allow_downloads": true,
        "photo_count": 5,
        "cover_photo": {
          "id": 15,
          "thumbnail_url": "/storage/photos/thumbnails/thumb_DSC_0001.jpg"
        }
      }
    ]
  }
}
```

**Tests**:
- ✅ Status 200
- ✅ Array of galleries returned
- ✅ Only published galleries (no draft)
- ✅ Gallery ID auto-saved for next request

**What to check**:
- Only 1 gallery should appear (the published one)
- Draft gallery (ID: 4) should NOT appear
- Each gallery has cover photo and photo count

---

#### **2.2 Get Specific Gallery**

**Endpoint**: `GET /api/customer/galleries/{{gallery_id}}`

**Headers**:
```
Authorization: Bearer {{customer_token}}
Accept: application/json
```

**Expected Response** (200 OK):
```json
{
  "success": true,
  "message": "",
  "data": {
    "gallery": {
      "id": 3,
      "title": "Smith Wedding",
      "description": "Your beautiful wedding day captured in 59 stunning photos.",
      "published_at": "2024-12-21T12:00:00+00:00",
      "expires_at": "2025-01-23T12:00:00+00:00",
      "allow_downloads": true,
      "photo_count": 5,
      "photos": [
        {
          "id": 15,
          "file_name": "DSC_0001.jpg",
          "file_size": 2456789,
          "thumbnail_url": "/storage/photos/thumbnails/thumb_DSC_0001.jpg",
          "preview_url": "/storage/photos/previews/preview_DSC_0001.jpg"
        },
        {
          "id": 16,
          "file_name": "DSC_0002.jpg",
          "file_size": 2567890,
          "thumbnail_url": "/storage/photos/thumbnails/thumb_DSC_0002.jpg",
          "preview_url": "/storage/photos/previews/preview_DSC_0002.jpg"
        }
        // ... 3 more photos
      ]
    }
  }
}
```

**Tests**:
- ✅ Status 200
- ✅ Gallery object with photos array
- ✅ All 5 photos included

**What to check**:
- Gallery details match
- Photos array has 5 items
- Each photo has thumbnail and preview URLs

---

#### **2.3 Get Gallery Photos Only**

**Endpoint**: `GET /api/customer/galleries/{{gallery_id}}/photos`

**Headers**:
```
Authorization: Bearer {{customer_token}}
Accept: application/json
```

**Expected Response** (200 OK):
```json
{
  "success": true,
  "message": "",
  "data": {
    "photos": [
      {
        "id": 15,
        "file_name": "DSC_0001.jpg",
        "file_size": 2456789,
        "thumbnail_url": "/storage/photos/thumbnails/thumb_DSC_0001.jpg",
        "preview_url": "/storage/photos/previews/preview_DSC_0001.jpg"
      }
      // ... more photos
    ]
  }
}
```

---

### 🔒 **3. Security Tests**

#### **3.1 Access Without Token (401)**

**Endpoint**: `GET /api/customer/galleries`

**Headers**: *(No Authorization header)*

**Expected Response** (401 Unauthorized):
```json
{
  "success": false,
  "message": "Unauthenticated"
}
```

**Test**: ✅ Verifies authentication is required

---

#### **3.2 Access Draft Gallery (404)**

**Endpoint**: `GET /api/customer/galleries/4`

**Headers**:
```
Authorization: Bearer {{customer_token}}
```

**Expected Response** (404 Not Found):
```json
{
  "success": false,
  "message": "Gallery not found or access denied."
}
```

**Test**: ✅ Draft galleries are hidden from customers

---

#### **3.3 Access Non-Existent Gallery (404)**

**Endpoint**: `GET /api/customer/galleries/9999`

**Headers**:
```
Authorization: Bearer {{customer_token}}
```

**Expected Response** (404 Not Found):
```json
{
  "success": false,
  "message": "Gallery not found or access denied."
}
```

**Test**: ✅ Invalid gallery IDs return 404

---

## 🎯 Test Results Checklist

After running all tests, verify:

| Test | Expected Result | Status |
|------|----------------|--------|
| Request OTP | 200 OK, success message | ⬜ |
| Verify OTP | 200 OK, token returned | ⬜ |
| Get Customer Info | 200 OK, customer data | ⬜ |
| Get All Galleries | 200 OK, 1 gallery | ⬜ |
| Get Specific Gallery | 200 OK, 5 photos | ⬜ |
| Get Gallery Photos | 200 OK, photos array | ⬜ |
| No Token | 401 Unauthorized | ⬜ |
| Draft Gallery | 404 Not Found | ⬜ |
| Invalid Gallery ID | 404 Not Found | ⬜ |

---

## 🔍 Troubleshooting

### Issue: "No OTP found"

**Solution**: 
1. Check email was seeded: `SELECT * FROM users WHERE email = 'customer@test.com'`
2. Re-run seeder: `php artisan db:seed --class=CustomerGalleryTestSeeder`

### Issue: "Gallery not found or access denied"

**Possible causes**:
- Gallery not published (`status != 'published'`)
- Gallery expired (`expires_at < NOW()`)
- No gallery_access record
- gallery_access.status = 'revoked'

**Check database**:
```sql
SELECT g.id, g.title, g.status, ga.status as access_status
FROM galleries g
LEFT JOIN gallery_access ga ON g.id = ga.gallery_id
WHERE ga.customer_id = 4;
```

### Issue: "Token expired" or "Unauthenticated"

**Solution**:
1. Request new OTP (step 1.1)
2. Verify OTP (step 1.3)
3. New token will be saved automatically

### Issue: "Photos array is empty"

**Check**:
```sql
SELECT * FROM photos WHERE gallery_id = 3;
```

If empty, re-run seeder.

---

## 📊 Database Verification Queries

### Check Customer
```sql
SELECT u.id, u.name, u.email, c.id as customer_id
FROM users u
JOIN customers c ON u.id = c.user_id
WHERE u.email = 'customer@test.com';
```

### Check Galleries
```sql
SELECT g.id, g.title, g.status, g.published_at, 
       (SELECT COUNT(*) FROM photos WHERE gallery_id = g.id) as photo_count
FROM galleries g
ORDER BY g.id;
```

### Check Gallery Access
```sql
SELECT ga.*, g.title, c.id as customer_id
FROM gallery_access ga
JOIN galleries g ON ga.gallery_id = g.id
JOIN customers c ON ga.customer_id = c.id
WHERE ga.status = 'active';
```

### Check OTP
```sql
SELECT email, expires_at, attempts, verified_at, created_at
FROM otp_verifications
WHERE email = 'customer@test.com'
ORDER BY created_at DESC
LIMIT 1;
```

---

## 🎉 Success Criteria

All tests pass when:

✅ Customer can authenticate with OTP  
✅ Customer sees only their authorized galleries  
✅ Customer can view gallery details and photos  
✅ Draft galleries are hidden  
✅ Unauthorized access returns 401  
✅ Invalid galleries return 404  
✅ Token-based authentication works  

---

## 📚 Additional Resources

- **Backend API**: http://localhost:8000/api
- **Postman Collection**: `POSTMAN_CUSTOMER_GALLERY_COLLECTION.json`
- **Test Data Seeder**: `backend/database/seeders/CustomerGalleryTestSeeder.php`
- **Phase 11 Documentation**: `PHASE_11_EXPLANATION.md`

---

**Happy Testing!** 🚀
