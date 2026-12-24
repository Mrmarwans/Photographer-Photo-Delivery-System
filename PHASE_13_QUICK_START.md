# Phase 13 - Quick Start Guide

## 🚀 Start Testing in 2 Minutes

### Step 1: Start Backend (Terminal 1)
```bash
cd c:\Users\Future_Mind\Documents\Photographer-Photo-Delivery-System\backend
php artisan serve
```
✅ Backend running at: http://localhost:8000

### Step 2: Start Frontend (Terminal 2)
```bash
cd c:\Users\Future_Mind\Documents\Photographer-Photo-Delivery-System\frontend
npm run dev
```
✅ Frontend running at: http://localhost:5173

### Step 3: Open Browser
Go to: http://localhost:5173

### Step 4: Login
- **Email:** `photographer@example.com`
- **Password:** `password123`

### Step 5: Click "Galleries" in Sidebar
You'll see the galleries list page

---

## ✅ Quick Feature Test

### Test 1: View Galleries (30 seconds)
1. Click "Galleries" in sidebar
2. See list of galleries
3. Click on any gallery
4. ✅ Gallery detail page loads

### Test 2: Edit Gallery (1 minute)
1. On gallery detail page
2. Click "Edit Gallery"
3. Change title to "Test Gallery Updated"
4. Click "Save Changes"
5. ✅ Modal closes, title updates

### Test 3: Grant Access (1 minute)
1. Click "Manage Access"
2. Select customer from dropdown
3. Click "Grant Access"
4. ✅ Customer appears in table with "active" status

### Test 4: Revoke Access (1 minute)
1. In Manage Access modal
2. Click "Revoke" on a customer
3. Confirm in dialog
4. ✅ Status changes to "revoked"

---

## 🎯 That's It!

**Phase 13 is working if:**
- ✅ Galleries list loads
- ✅ Gallery detail page shows info
- ✅ Edit modal updates gallery
- ✅ Manage access modal grants/revokes customers

---

## 🐛 If Something Doesn't Work

### Backend Issues
**Error:** "Connection refused"
- Check backend is running: `php artisan serve`
- Check URL: http://localhost:8000

**Error:** "SQLSTATE error"
- Run migrations: `php artisan migrate`
- Seed data: `php artisan db:seed --class=CustomerGalleryTestSeeder`

### Frontend Issues
**Error:** "Cannot GET /studio/galleries"
- Check frontend is running: `npm run dev`
- Clear browser cache
- Check console for errors (F12)

**Error:** "401 Unauthorized"
- Login again (token expired)
- Check localStorage has token (F12 → Application → Local Storage)

**Error:** "Gallery not found"
- Check database has galleries
- Run seeder: `php artisan db:seed --class=CustomerGalleryTestSeeder`

---

## 📋 Test Data

If you need test data:

```bash
cd backend
php artisan tinker
```

```php
// Check galleries exist
\App\Models\Gallery::count();

// Check customers exist
\App\Models\Customer::count();

// Check gallery access
\App\Models\GalleryAccess::count();

// If empty, seed:
exit
php artisan db:seed --class=CustomerGalleryTestSeeder
```

---

## ✅ Success!

If all 4 tests pass, **Phase 13 is working perfectly!** 🎉

You now have:
- ✅ Gallery list and detail pages
- ✅ Edit gallery functionality
- ✅ Customer access management
- ✅ Full CRUD operations working

**Next:** Test with real data or deploy to production!
