# Customer Gallery Access - Simple Testing Guide

## Quick Test Steps

### Step 1: Get Your Test Customer Credentials
- **Email:** `marwanrj310@gmail.com`
- **Password:** `password123` (default from seeder)

### Step 2: Login to Customer Portal
1. Open your browser
2. Go to: `http://localhost:5173/customer/login`
3. Enter email and password
4. Click "Login"

### Step 3: View Your Galleries
After login, you should see:
- List of galleries you have access to
- Each gallery shows:
  - Gallery name
  - Event date
  - Number of photos
  - Thumbnail preview

### Step 4: Open a Gallery
1. Click on any gallery card
2. You'll see all photos in the gallery
3. Each photo shows:
  - Full-size preview
  - Original filename
  - File size

### Step 5: View Individual Photo
1. Click on any photo thumbnail
2. Photo opens in full-screen viewer
3. You can:
  - View full-size image
  - Download the photo (click download button)
  - Navigate to next/previous photo (arrow keys or buttons)
  - Close viewer (X button or ESC key)

### Step 6: Download Gallery
1. Go back to gallery view
2. Click "Download All Photos" button
3. Browser downloads a ZIP file containing all photos
4. ZIP file is named: `{gallery-name}.zip`

---

## Test Checklist

✅ **Login Works**
- [ ] Can login with test credentials
- [ ] Redirects to galleries list page

✅ **Galleries List**
- [ ] Shows all galleries I have access to
- [ ] Thumbnails load correctly (not just camera icons)
- [ ] Gallery info displays correctly

✅ **Gallery View**
- [ ] All photos load in grid view
- [ ] Thumbnails display (images, not placeholders)
- [ ] Photo count is correct

✅ **Photo Viewer**
- [ ] Photo opens in modal/viewer
- [ ] Image loads full size
- [ ] Can navigate between photos
- [ ] Can close viewer

✅ **Downloads**
- [ ] Can download individual photos
- [ ] Can download entire gallery as ZIP
- [ ] Downloaded files are valid images
- [ ] ZIP extracts correctly

---

## Expected Test Data

**Customer:** marwanrj310@gmail.com
**Gallery:** "Wedding - John & Sarah" (ID: 2)
**Photos:** 9 photos
**Photographer:** Test Photographer

---

## Troubleshooting

### Photos show camera icons instead of images
✅ **Fixed!** Backend now proxies thumbnails through authenticated endpoint.

### Cannot download photos
✅ **Fixed!** Download endpoints properly access Google Drive with photographer credentials.

### 401 Unauthorized errors
- Make sure you're logged in
- Check browser console for error details
- Token might have expired - try logging out and back in

### ZIP download is slow
- Normal behavior - backend downloads all photos from Google Drive first
- Large galleries (many photos or large files) take longer
- Wait for download to complete

### No galleries shown
- Check if customer has gallery access in database
- Run: `php artisan db:seed --class=CustomerGalleryTestSeeder`
- Verify gallery_access table has records

---

## API Testing (Optional - for developers)

### Get Customer Token
```bash
POST http://localhost:8000/api/customer/login
Content-Type: application/json

{
  "email": "marwanrj310@gmail.com",
  "password": "password123"
}
```

Copy the `token` from response.

### List Galleries
```bash
GET http://localhost:8000/api/customer/galleries
Authorization: Bearer YOUR_TOKEN_HERE
```

### View Gallery Photos
```bash
GET http://localhost:8000/api/customer/galleries/2
Authorization: Bearer YOUR_TOKEN_HERE
```

### Download Photo
```bash
GET http://localhost:8000/api/customer/galleries/2/photos/9/download
Authorization: Bearer YOUR_TOKEN_HERE
```

### Download Gallery ZIP
```bash
GET http://localhost:8000/api/customer/galleries/2/download
Authorization: Bearer YOUR_TOKEN_HERE
```

---

## Quick Reset (if needed)

If test data gets messed up, reset it:

```bash
cd backend
php artisan db:seed --class=CustomerGalleryTestSeeder
```

This recreates:
- Test customer
- Gallery access
- Sample photos

---

## Success Criteria

✅ All features work smoothly
✅ Photos load and display correctly
✅ Downloads work without errors
✅ No 401/403/404 errors
✅ User experience is smooth

---

**Need help?** Check browser console (F12) for error messages.
