# Phase 13 - Backend Testing Guide

## Overview
This guide will help you test all Phase 13 Gallery Management endpoints using Postman.

## Prerequisites

1. **Backend running:**
   ```bash
   cd backend
   php artisan serve
   ```

2. **Database with test data:**
   ```bash
   php artisan db:seed --class=CustomerGalleryTestSeeder
   ```

3. **Postman installed**

## Setup

### Import Postman Collection
1. Open Postman
2. Click "Import" button
3. Select file: `postman/Phase_13_Gallery_Management.postman_collection.json`
4. Collection imported with 20+ requests organized in folders

### Configure Environment Variables
The collection uses these variables (pre-configured):
- `base_url`: `http://localhost:8000/api`
- `gallery_id`: `2` (test gallery)
- `customer_id`: `1` (test customer)
- `photographer_token`: (auto-saved after login)
- `customer_token`: (auto-saved after customer login)

## Test Sequence

### 1️⃣ Authentication

#### Login as Photographer
**Request:** `POST /auth/login`
```json
{
  "email": "photographer@example.com",
  "password": "password123"
}
```

**Expected Response (200):**
```json
{
  "success": true,
  "data": {
    "token": "1|abcd1234...",
    "user": {
      "id": 1,
      "name": "Test Photographer",
      "email": "photographer@example.com"
    }
  }
}
```

✅ **Token auto-saved** to `photographer_token` variable

---

### 2️⃣ Gallery Update

#### Update Gallery Details
**Request:** `PUT /photographer/galleries/2`
```json
{
  "title": "Updated Gallery Title",
  "description": "This is an updated description for testing Phase 13",
  "status": "published",
  "allow_downloads": true,
  "expires_at": "2024-12-31T23:59:59Z"
}
```

**Expected Response (200):**
```json
{
  "success": true,
  "message": "Gallery updated successfully",
  "data": {
    "id": 2,
    "title": "Updated Gallery Title",
    "description": "This is an updated description...",
    "status": "published",
    "allow_downloads": true,
    "expires_at": "2024-12-31T23:59:59.000000Z",
    "photos_count": 9
  }
}
```

✅ **Verify:** Gallery details changed 

---



### 3️⃣ View Gallery Access

#### Get Gallery Access List
**Request:** `GET /photographer/galleries/2/access`

**Expected Response (200):**
```json
{
  "success": true,
  "data": {
    "gallery_id": 2,
    "gallery_name": "Wedding - John & Sarah",
    "total_customers": 1,
    "active_customers": 1,
    "revoked_customers": 0,
    "access_list": [
      {
        "id": 2,
        "customer": {
          "id": 1,
          "name": "Marwan RJ",
          "email": "marwanrj310@gmail.com",
          "phone": "+1234567890"
        },
        "status": "active",
        "granted_at": "2024-01-20T14:45:00.000000Z",
        "revoked_at": null
      }
    ]
  }
}
```

✅ **Verify:** Shows all customers with access

#### Get Available Customers
**Request:** `GET /photographer/galleries/2/access/available`

**Expected Response (200):**
```json
{
  "success": true,
  "data": {
    "gallery_id": 2,
    "gallery_name": "Wedding - John & Sarah",
    "total_available": 5,
    "customers": [
      {
        "id": 3,
        "name": "Jane Smith",
        "email": "jane@example.com",
        "phone": "+1987654321"
      }
    ]
  }
}
```

✅ **Verify:** Shows customers without access

---

### 4️⃣ Grant Access

#### Grant Access to Single Customer
**Request:** `POST /photographer/galleries/2/access`
```json
{
  "customer_id": 3
}
```

**Expected Response (201):**
```json
{
  "success": true,
  "message": "Customer access granted successfully",
  "data": {
    "access_id": 15,
    "gallery_id": 2,
    "gallery_name": "Wedding - John & Sarah",
    "customer": {
      "id": 3,
      "name": "Jane Smith",
      "email": "jane@example.com",
      "phone": "+1987654321"
    },
    "status": "active",
    "granted_at": "2024-02-20T10:30:00.000000Z"
  }
}
```

✅ **Verify:** Customer granted access

**Test Again (Should Show "Already Has Access"):**
```json
{
  "success": false,
  "message": "Customer already has active access to this gallery"
}
```

#### Bulk Grant Access
**Request:** `POST /photographer/galleries/2/access/bulk-grant`
```json
{
  "customer_ids": [4, 5, 6]
}
```

**Expected Response (200):**
```json
{
  "success": true,
  "message": "Bulk access grant completed",
  "data": {
    "gallery_id": 2,
    "summary": {
      "total_requested": 3,
      "newly_granted": 3,
      "reactivated": 0,
      "skipped_already_active": 0
    },
    "granted_customer_ids": [4, 5, 6],
    "reactivated_customer_ids": [],
    "skipped_customer_ids": []
  }
}
```

✅ **Verify:** Multiple customers granted at once

---

### 5️⃣ Revoke Access

#### Revoke Access from Single Customer
**Request:** `DELETE /photographer/galleries/2/access/3`

**Expected Response (200):**
```json
{
  "success": true,
  "message": "Customer access revoked successfully",
  "data": {
    "access_id": 15,
    "gallery_id": 2,
    "gallery_name": "Wedding - John & Sarah",
    "customer": {
      "id": 3,
      "name": "Jane Smith",
      "email": "jane@example.com"
    },
    "status": "revoked",
    "granted_at": "2024-02-20T10:30:00.000000Z",
    "revoked_at": "2024-02-20T11:00:00.000000Z"
  }
}
```

✅ **Verify:** Customer access revoked

**Test Again (Should Show "No Active Access"):**
```json
{
  "success": false,
  "message": "Customer does not have active access to this gallery"
}
```

#### Bulk Revoke Access
**Request:** `POST /photographer/galleries/2/access/bulk-revoke`
```json
{
  "customer_ids": [4, 5]
}
```

**Expected Response (200):**
```json
{
  "success": true,
  "message": "Bulk access revoke completed",
  "data": {
    "gallery_id": 2,
    "summary": {
      "total_requested": 2,
      "revoked_count": 2
    }
  }
}
```

✅ **Verify:** Multiple customers revoked at once

---

### 6️⃣ Customer Access Verification

#### Customer Can View Gallery (With Active Access)
1. **Grant access to customer 1:** `POST /photographer/galleries/2/access` with `customer_id: 1`
2. **Login as customer:** Use customer auth endpoints
3. **Request:** `GET /customer/galleries/2`
4. **Expected Response (200):** Customer sees gallery

✅ **Verify:** Customer with active access can view gallery

#### Customer Cannot View Gallery (After Revoke)
1. **Revoke access:** `DELETE /photographer/galleries/2/access/1`
2. **Customer tries to view:** `GET /customer/galleries/2`
3. **Expected Response (403):**
```json
{
  "success": false,
  "message": "Access denied or revoked"
}
```

✅ **Verify:** Revoked customer gets 403 Forbidden

---

### 7️⃣ Security Tests

#### Test 1: No Token (401 Unauthorized)
**Request:** `GET /photographer/galleries/2/access` (without Authorization header)

**Expected Response (401):**
```json
{
  "message": "Unauthenticated."
}
```

✅ **Verify:** Requires authentication

#### Test 2: Wrong Gallery (403 Forbidden)
**Request:** `GET /photographer/galleries/999/access` (gallery doesn't belong to photographer)

**Expected Response (403):**
```json
{
  "success": false,
  "message": "Unauthorized: This gallery does not belong to you"
}
```

✅ **Verify:** Photographer ownership enforced

#### Test 3: Invalid Customer ID (422 Validation Error)
**Request:** `POST /photographer/galleries/2/access`
```json
{
  "customer_id": 99999
}
```

**Expected Response (422):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "customer_id": ["The selected customer id is invalid."]
  }
}
```

✅ **Verify:** Validates customer exists and belongs to photographer

---

## Database Verification

### Check Gallery Access Records
```bash
cd backend
php artisan tinker
```

```php
// View all gallery access records
GalleryAccess::with('customer')->get();

// View specific gallery access
GalleryAccess::where('gallery_id', 2)->with('customer')->get();

// Count active vs revoked
GalleryAccess::where('gallery_id', 2)->where('status', 'active')->count();
GalleryAccess::where('gallery_id', 2)->where('status', 'revoked')->count();

// Check specific customer access
GalleryAccess::where('gallery_id', 2)
    ->where('customer_id', 1)
    ->first();
```

---

## Testing Checklist

### ✅ Core Functionality
- [ ] Gallery update works (title, description, status, expires_at)
- [ ] Get gallery access list shows all customers
- [ ] Get available customers excludes granted customers
- [ ] Grant access creates active record
- [ ] Grant access to already granted customer shows error
- [ ] Revoke access changes status to 'revoked'
- [ ] Revoke access from non-granted customer shows error
- [ ] Bulk grant works for multiple customers
- [ ] Bulk revoke works for multiple customers

### ✅ Security & Authorization
- [ ] No token returns 401 Unauthorized
- [ ] Wrong photographer cannot access other's gallery (403)
- [ ] Invalid customer ID returns validation error (422)
- [ ] Customer must belong to photographer
- [ ] Gallery must belong to photographer

### ✅ Customer Access Impact
- [ ] Customer with active access can view gallery
- [ ] Customer with revoked access gets 403 Forbidden
- [ ] Revoke is immediate (no cached permissions)

### ✅ Data Integrity
- [ ] Gallery access records persist in database
- [ ] Status correctly changes (active → revoked)
- [ ] Timestamps (granted_at, revoked_at) are accurate
- [ ] Bulk operations use transactions (all or nothing)

---

## Common Issues & Solutions

### Issue 1: "Gallery not found" (404)
**Solution:** Check gallery_id exists and belongs to test photographer
```bash
php artisan tinker
Gallery::find(2)->project->photographer_id
```

### Issue 2: "Customer not found" (422)
**Solution:** Check customer_id exists and belongs to photographer
```bash
php artisan tinker
Customer::where('photographer_id', 1)->pluck('id', 'name')
```

### Issue 3: "Unauthenticated" (401)
**Solution:** 
1. Login again to get fresh token
2. Check token is in Authorization header: `Bearer {token}`

### Issue 4: Routes not found (404)
**Solution:** Check routes are registered
```bash
php artisan route:list --path=photographer/galleries
```

---

## Success Criteria

✅ **All 7 test categories pass**
✅ **Security tests show proper 401/403 responses**
✅ **Database records match API responses**
✅ **Customer access correctly enforced**
✅ **No server errors (500)**

---

## Next Steps After Testing

Once all tests pass:
1. ✅ Backend is production-ready
2. 📋 Document any issues found
3. 🎨 Build frontend UI (Phase 13 Part 2)
4. 🚀 Deploy Phase 13

**Backend testing complete!** Ready to build the frontend when you are.
