# Phase 13 - Quick Backend Test (Postman)

## ✅ What's Ready

1. **Backend Routes:** All registered and working
2. **GalleryAccessController:** Complete with all 6 methods
3. **Gallery Update:** Already exists in GalleryController
4. **Postman Collection:** Ready to import

## 🚀 Quick Test (5 Minutes)

### Step 1: Start Backend
```bash
cd backend
php artisan serve
```

Backend running at: http://localhost:8000

### Step 2: Import Postman Collection
1. Open Postman
2. Click "Import"
3. Select: `postman/Phase_13_Gallery_Management.postman_collection.json`
4. ✅ 20+ requests loaded

### Step 3: Run Tests in Order

#### 1. Login as Photographer ✅
- **Request:** `1. Authentication` → `Login as Photographer`
- **Click:** "Send"
- **Expected:** 200 OK, token auto-saved
- **If fails:** Check database has photographer user

#### 2. Get Gallery Access List ✅
- **Request:** `3. Gallery Access - View` → `Get Gallery Access List`
- **Click:** "Send"
- **Expected:** 200 OK, shows customers with access
- **Response example:**
```json
{
  "success": true,
  "data": {
    "gallery_id": 2,
    "total_customers": 1,
    "active_customers": 1,
    "access_list": [...]
  }
}
```

#### 3. Grant Access to Customer ✅
- **Request:** `4. Gallery Access - Grant` → `Grant Access to Single Customer`
- **Update body:** Set valid customer_id from your database
- **Click:** "Send"
- **Expected:** 201 Created, access granted
- **Response:**
```json
{
  "success": true,
  "message": "Customer access granted successfully"
}
```

#### 4. Revoke Customer Access ✅
- **Request:** `5. Gallery Access - Revoke` → `Revoke Access from Customer`
- **Click:** "Send"
- **Expected:** 200 OK, access revoked
- **Response:**
```json
{
  "success": true,
  "message": "Customer access revoked successfully",
  "data": {
    "status": "revoked"
  }
}
```

#### 5. Update Gallery ✅
- **Request:** `2. Gallery Update` → `Update Gallery Details`
- **Click:** "Send"
- **Expected:** 200 OK, gallery updated
- **Response:**
```json
{
  "success": true,
  "message": "Gallery updated successfully"
}
```

---

## 📊 Test Results Summary

### ✅ Core Functionality Tests
- [ ] Login works, token saved
- [ ] Get gallery access list (200)
- [ ] Get available customers (200)
- [ ] Grant access creates record (201)
- [ ] Cannot grant twice (400 error)
- [ ] Revoke access changes status (200)
- [ ] Update gallery details (200)

### ✅ Security Tests
- [ ] No token returns 401
- [ ] Wrong gallery returns 403
- [ ] Invalid customer returns 422

### ✅ Bulk Operations
- [ ] Bulk grant access (200)
- [ ] Bulk revoke access (200)

---

## 🔍 Database Verification (Optional)

Check database directly:

```bash
cd backend
php artisan tinker
```

```php
// View all gallery access
\App\Models\GalleryAccess::with('customer')->get();

// Check specific gallery
\App\Models\GalleryAccess::where('gallery_id', 2)->get();

// Count active vs revoked
\App\Models\GalleryAccess::where('status', 'active')->count();
\App\Models\GalleryAccess::where('status', 'revoked')->count();
```

---

## ✅ Success Criteria

**Backend is ready if:**
1. ✅ All Postman requests return expected status codes
2. ✅ Grant/revoke operations update database correctly
3. ✅ Security checks return 401/403 as expected
4. ✅ No 500 errors occur

---

## 📝 Common Test Variables

Update these in Postman if needed:

- `base_url`: `http://localhost:8000/api`
- `gallery_id`: `2` (or your test gallery ID)
- `customer_id`: `1` (or your test customer ID)

To find valid IDs:
```bash
php artisan tinker
>>> \App\Models\Gallery::pluck('id', 'title');
>>> \App\Models\Customer::pluck('id', 'name');
```

---

## 🎯 Next Steps After Backend Testing

Once Postman tests pass:
1. ✅ Backend is production-ready
2. 📋 Document any API changes needed
3. 🎨 Build frontend UI (ManageAccessModal, EditGalleryModal)
4. 🚀 Deploy Phase 13

**Estimated testing time:** 10-15 minutes

---

## 💡 Tips

1. **Run requests in order** - Some depend on previous ones
2. **Check response status codes** - Should match expected values
3. **Look at response body** - Verify data structure
4. **Test error cases** - Try invalid IDs, duplicate grants, etc.
5. **Check database** - Verify records match API responses

---

## 🐛 If Something Fails

1. **500 Error:** Check Laravel logs: `backend/storage/logs/laravel.log`
2. **401 Error:** Token expired or invalid - login again
3. **403 Error:** Gallery doesn't belong to photographer - check gallery_id
4. **404 Error:** Route not found - check `php artisan route:list`
5. **422 Error:** Validation failed - check request body format

---

**Ready to test!** Import the Postman collection and start with the Login request.
