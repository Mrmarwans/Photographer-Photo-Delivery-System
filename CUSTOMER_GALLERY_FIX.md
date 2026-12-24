# Customer Gallery Issues - Diagnosis & Fix

## 🔍 Problem Identified

**Root Cause:** Google Drive is not connected for photographer account

### Symptoms:
1. ❌ Thumbnails not displaying (500 Internal Server Error)
2. ❌ Photo downloads failing
3. ❌ ZIP download failing with "Failed to download gallery"

### Error Logs:
```
Failed to download file from Google Drive: 
"Google Drive is not connected. Please connect your account first."
```

---

## ✅ Solution

### Step 1: Connect Google Drive (Photographer)

The photographer **MUST** connect their Google Drive account before customers can view/download photos.

**Instructions:**
1. Login as photographer
2. Navigate to **Settings → Google Drive**
3. Click **"Connect Google Drive"** button
4. Complete OAuth authorization
5. Grant permissions to access files
6. Verify connection status shows "Connected"

### Step 2: Verify Photos Are Uploaded

After connecting Google Drive:
1. Go to **Galleries** page
2. Open a gallery
3. Verify photos show thumbnails
4. If photos were uploaded BEFORE connecting Drive, they may need to be re-uploaded

### Step 3: Test Customer Access

1. Login as customer
2. Access gallery via shareable link
3. Verify thumbnails load
4. Test photo download
5. Test ZIP download

---

## 🎯 Why This Happens

### Photo Upload Flow:
```
1. Photographer uploads photos
   ↓
2. Photos saved to Google Drive
   ↓
3. Drive file IDs stored in database
   ↓
4. Customer views gallery
   ↓
5. Backend fetches files from Google Drive
   ↓
6. Files served to customer
```

**If Google Drive is disconnected:**
- Backend has file IDs but can't access the files
- Results in 500 errors for thumbnails and downloads

---

## 🔧 Technical Details

### Backend Error Handling

**Current behavior:**
- `GoogleDriveService->downloadFile()` throws exception
- Returns 500 Internal Server Error
- Customer sees: "Failed to download gallery"

**Files affected:**
- `DownloadController->proxyThumbnail()` - Thumbnail display
- `DownloadController->downloadPhoto()` - Single photo download
- `DownloadController->downloadGallery()` - ZIP download

### Error Flow:
```php
// GoogleDriveService.php
public function downloadFile($photographerId, $fileId) {
    if (!$this->isConnected($photographerId)) {
        throw new Exception("Google Drive is not connected...");
    }
    // ...
}
```

---

## 🛠️ Alternative Solutions (If Google Drive Can't Be Connected)

### Option A: Use Local Storage (Requires Code Change)

**Pros:**
- No Google Drive dependency
- Faster file access
- Simpler architecture

**Cons:**
- Uses server storage
- Need to migrate existing files
- Requires code refactoring

### Option B: Hybrid Approach

Store thumbnails locally, originals on Google Drive:
- Fast thumbnail loading
- Original quality downloads from Drive
- Best of both worlds

### Option C: Different Storage Provider

Switch to:
- AWS S3
- Cloudinary
- Backblaze B2
- Local storage

---

## 📋 Checklist

### For Photographer:
- [ ] Login to photographer account
- [ ] Navigate to Settings → Google Drive
- [ ] Click "Connect Google Drive"
- [ ] Complete OAuth flow
- [ ] Verify "Connected" status
- [ ] Test uploading a photo
- [ ] Verify thumbnail appears in gallery

### For Customer:
- [ ] Receive shareable link
- [ ] Click link and login
- [ ] Verify thumbnails load
- [ ] Click photo to preview
- [ ] Test download single photo
- [ ] Test download ZIP

### For Developer:
- [ ] Check `.env` has Google Drive credentials
- [ ] Verify OAuth redirect URL is correct
- [ ] Check database has `google_drive_tokens` table
- [ ] Verify storage folder has write permissions
- [ ] Check Laravel logs for errors

---

## 🚨 Common Issues

### Issue 1: OAuth Redirect Mismatch
**Error:** "redirect_uri_mismatch"

**Fix:**
1. Check Google Cloud Console
2. Add redirect URI: `http://localhost:5173/studio/settings/google-drive/callback`
3. For production, add: `https://yourdomain.com/studio/settings/google-drive/callback`

### Issue 2: Invalid Credentials
**Error:** "invalid_client"

**Fix:**
1. Verify `.env` has correct values:
```env
GOOGLE_DRIVE_CLIENT_ID=your_client_id
GOOGLE_DRIVE_CLIENT_SECRET=your_client_secret
GOOGLE_DRIVE_REDIRECT_URI=http://localhost:5173/studio/settings/google-drive/callback
```

### Issue 3: Token Expired
**Error:** "Invalid Credentials"

**Fix:**
1. Disconnect Google Drive
2. Reconnect to refresh token
3. Tokens auto-refresh, but manual reconnect may be needed

### Issue 4: Permission Denied
**Error:** "insufficient_permissions"

**Fix:**
1. During OAuth, grant ALL requested permissions
2. Specifically need:
   - `https://www.googleapis.com/auth/drive.file`
   - `https://www.googleapis.com/auth/drive.readonly`

---

## 🎓 Understanding the Architecture

### Storage Architecture:
```
┌─────────────────────────────────────────┐
│          Photographer                   │
│                                         │
│  1. Upload Photo                        │
│     ↓                                   │
│  2. Store in Google Drive               │
│     ↓                                   │
│  3. Save file_id in database            │
└─────────────────────────────────────────┘
              ↓
┌─────────────────────────────────────────┐
│          Database                       │
│                                         │
│  - photos.provider_file_id              │
│  - photos.thumbnail_path (Drive ID)     │
│  - google_drive_tokens (OAuth tokens)   │
└─────────────────────────────────────────┘
              ↓
┌─────────────────────────────────────────┐
│          Customer                       │
│                                         │
│  1. Request thumbnail                   │
│     ↓                                   │
│  2. Backend fetches from Drive          │
│     ↓                                   │
│  3. Proxy image to customer             │
└─────────────────────────────────────────┘
```

### Why We Need Google Drive Connected:

**For Thumbnails:**
```
<img src="/api/customer/galleries/8/photos/42/thumbnail?token=abc">
  ↓
Backend: DownloadController->proxyThumbnail()
  ↓
GoogleDriveService->downloadFile(photographerId=1, fileId="113xIZa...")
  ↓
Check: isConnected(photographerId=1) ← FAILS HERE
  ↓
Error: "Google Drive is not connected"
  ↓
Return: 500 Internal Server Error
```

**For Downloads:**
```
Customer clicks "Download"
  ↓
Backend: DownloadController->downloadPhoto()
  ↓
GoogleDriveService->downloadFile(...)
  ↓
Check: isConnected() ← FAILS HERE
  ↓
Error: "Google Drive is not connected"
  ↓
Return: 500 error
```

---

## 🎯 Quick Fix (5 Minutes)

### Immediate Steps:

1. **Login as Photographer**
   - URL: `http://localhost:5173/studio/login`
   - Use photographer credentials

2. **Navigate to Settings**
   - Sidebar: Click "Settings"
   - Or URL: `http://localhost:5173/studio/settings/google-drive`

3. **Connect Google Drive**
   - Click "Connect Google Drive" button
   - Login to Google account
   - Click "Allow" on permissions screen
   - Wait for redirect back to app

4. **Verify Connection**
   - Should see "Connected" status
   - Should see Google account email
   - Should see "Disconnect" button

5. **Test Customer View**
   - Login as customer
   - Open gallery
   - Thumbnails should now load
   - Downloads should work

---

## 📊 Expected vs Actual

### Expected Behavior:
```
Customer views gallery
  ↓
Thumbnails load instantly
  ↓
Click photo → Full preview
  ↓
Click download → Photo downloads
  ↓
Click "Download ZIP" → All photos download
```

### Actual Behavior (Without Drive Connected):
```
Customer views gallery
  ↓
Thumbnails show 📷 placeholder
  ↓
Click photo → Error
  ↓
Click download → "Failed to download gallery"
  ↓
Console: 500 Internal Server Error
```

### After Fix (With Drive Connected):
```
Customer views gallery
  ↓
✅ Thumbnails load
  ↓
✅ Click photo → Preview works
  ↓
✅ Click download → Photo downloads
  ↓
✅ Click "Download ZIP" → ZIP downloads
```

---

## 🔍 Verification Commands

### Check Google Drive Connection Status:

**Database Query:**
```sql
SELECT 
    photographer_id,
    email as google_account,
    expires_at,
    created_at
FROM google_drive_tokens
WHERE photographer_id = 1;
```

**Expected Result:**
- Should return 1 row
- `expires_at` should be in the future
- `email` should show connected Google account

**If Empty:**
- Google Drive is NOT connected
- Photographer needs to connect

### Check Photos Have Drive IDs:

```sql
SELECT 
    id,
    original_name,
    provider_file_id,
    processing_status
FROM photos
WHERE gallery_id = 8
LIMIT 5;
```

**Expected Result:**
- `provider_file_id` should NOT be null
- `processing_status` should be 'completed'

**If provider_file_id is NULL:**
- Photos were uploaded without Drive connection
- Need to re-upload photos

---

## ✅ Success Criteria

After connecting Google Drive, verify:

### Backend Logs (Laravel):
```
✅ No "Google Drive is not connected" errors
✅ See "Downloading photo from Google Drive for customer"
✅ See "Photo downloaded successfully"
```

### Frontend (Customer):
```
✅ Thumbnails display (no 📷 placeholder)
✅ Photo preview works
✅ Download button works
✅ ZIP download works
```

### Network Tab (Browser DevTools):
```
✅ GET /api/customer/galleries/8/photos/42/thumbnail → 200 OK
✅ GET /api/customer/galleries/8/photos/42/download → 200 OK
✅ GET /api/customer/galleries/8/download-zip → 200 OK
```

---

## 📝 Summary

**Problem:** Google Drive not connected  
**Impact:** Thumbnails and downloads fail  
**Solution:** Connect Google Drive via Settings page  
**Time to Fix:** 5 minutes  
**Difficulty:** Easy (just click buttons)  

**Once connected, everything will work perfectly!** 🎉

---

## 🆘 Still Not Working?

If after connecting Google Drive it still doesn't work:

1. **Check Laravel Logs:**
   ```bash
   tail -f backend/storage/logs/laravel.log
   ```

2. **Verify Token in Database:**
   ```sql
   SELECT * FROM google_drive_tokens WHERE photographer_id = 1;
   ```

3. **Test Drive Connection:**
   - Try uploading a NEW photo
   - If upload works, Drive is connected
   - If upload fails, check OAuth credentials

4. **Clear Cache:**
   ```bash
   cd backend
   php artisan cache:clear
   php artisan config:clear
   ```

5. **Restart Backend:**
   ```bash
   cd backend
   php artisan serve
   ```

---

**Need more help? Check the logs and share the error messages!**
