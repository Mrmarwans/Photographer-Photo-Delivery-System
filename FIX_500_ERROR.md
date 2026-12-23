# ✅ Fixed: 500 Internal Server Error

## 🐛 Issue
Customer dashboard was getting **500 Internal Server Error** when fetching galleries from `/api/customer/galleries`.

## 🔍 Root Cause
The `CustomerGalleryController` was using wrong column names from the photos table:

**Wrong** (causing error):
```php
'file_name'  // ❌ This column doesn't exist
'file_size'  // ❌ This column doesn't exist  
'drive_file_id'  // ❌ This column doesn't exist
'order'  // ❌ This column doesn't exist
```

**Correct** (actual table columns):
```php
'original_name'  // ✅ Correct
'size_bytes'  // ✅ Correct
'provider_file_id'  // ✅ Correct
// No 'order' column exists
```

## ✅ Solution Applied

Fixed all three methods in `CustomerGalleryController.php`:

### 1. `index()` method (Get all galleries)
**Before**:
```php
'photos' => function ($query) {
    $query->select('id', 'gallery_id', 'file_name', 'thumbnail_path')
          ->orderBy('order');  // ❌
}
```

**After**:
```php
'photos' => function ($query) {
    $query->select('id', 'gallery_id', 'original_name', 'thumbnail_path');  // ✅
}
```

### 2. `show()` method (Get specific gallery)
**Before**:
```php
$query->select('id', 'gallery_id', 'file_name', 'preview_path', 
               'thumbnail_path', 'file_size', 'drive_file_id')
      ->orderBy('order');  // ❌
```

**After**:
```php
$query->select('id', 'gallery_id', 'original_name', 'preview_path',
               'thumbnail_path', 'size_bytes', 'provider_file_id');  // ✅
```

### 3. `photos()` method (Get gallery photos)
**Before**:
```php
Photo::select('id', 'gallery_id', 'file_name', 'preview_path',
              'thumbnail_path', 'file_size')
     ->orderBy('order')  // ❌
```

**After**:
```php
Photo::select('id', 'gallery_id', 'original_name', 'preview_path',
              'thumbnail_path', 'size_bytes')  // ✅
```

### Response Mapping Fixed
**Before**:
```php
'file_name' => $photo->file_name,  // ❌
'file_size' => $photo->file_size,  // ❌
```

**After**:
```php
'file_name' => $photo->original_name,  // ✅
'file_size' => $photo->size_bytes,  // ✅
```

## 🧪 How to Test

### Step 1: Restart Backend (if needed)
```bash
cd backend
php artisan serve
```

### Step 2: Test Health Endpoint
```bash
curl http://localhost:8000/api/health
```

**Expected**:
```json
{
  "success": true,
  "message": "API is running",
  "timestamp": "..."
}
```

### Step 3: Test Galleries API

**Get OTP and Token first** (see previous guide), then:

```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
     -H "Accept: application/json" \
     http://localhost:8000/api/customer/galleries
```

**Expected Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "galleries": [
      {
        "id": 2,
        "title": "Test 2 Upload Gallery",
        "photo_count": 8,
        "cover_photo": {
          "id": 10,
          "thumbnail_url": "/storage/photos/thumbnails/..."
        }
      },
      {
        "id": 3,
        "title": "Smith Wedding",
        "photo_count": 5,
        "cover_photo": {
          "id": 15,
          "thumbnail_url": "/storage/photos/thumbnails/..."
        }
      }
    ]
  }
}
```

### Step 4: Test in Browser

1. **Refresh dashboard**: `http://localhost:5173/gallery/dashboard`
2. **Should see**: 2 galleries displayed
3. **Click gallery**: Should open gallery detail page
4. **Click photo**: Should open full-screen viewer

## 📊 Database Schema Reference

For future reference, the **photos table** has these columns:

```sql
CREATE TABLE photos (
  id BIGINT PRIMARY KEY,
  gallery_id BIGINT,
  provider VARCHAR(30),
  original_name VARCHAR(255),  -- ✅ Use this, not 'file_name'
  provider_file_id VARCHAR(255),  -- ✅ Use this, not 'drive_file_id'
  mime_type VARCHAR(150),
  size_bytes BIGINT,  -- ✅ Use this, not 'file_size'
  width INT,
  height INT,
  preview_path VARCHAR(500),
  thumbnail_path VARCHAR(500),
  processing_status VARCHAR(30),
  created_at TIMESTAMP,
  updated_at TIMESTAMP
);
```

**Note**: There is NO 'order' column in the photos table.

## ✅ Files Modified

1. `backend/app/Http/Controllers/Customer/GalleryController.php`
   - Fixed column names in all 3 methods
   - Removed references to non-existent 'order' column

## 🎉 Expected Results

After this fix:

✅ `/api/customer/galleries` returns 200 OK  
✅ Browser dashboard loads galleries  
✅ No more 500 errors  
✅ Photos display correctly  

## 🔄 Next Steps

1. **Restart backend** if it's running
2. **Clear browser cache** (Ctrl + F5)
3. **Refresh dashboard**
4. **You should see 2 galleries!**

---

**Problem**: 500 Error - Column 'file_name' not found  
**Cause**: Wrong column names in controller  
**Solution**: Updated to correct column names (original_name, size_bytes, provider_file_id)  
**Status**: ✅ **FIXED**
