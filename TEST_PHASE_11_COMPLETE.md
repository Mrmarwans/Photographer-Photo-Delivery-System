# ✅ Phase 11 Complete Testing Guide

## 🎉 Test Data is Ready!

All requirements are met:
- ✅ Customer: arham (marwanrj310@gmail.com)
- ✅ Published Gallery: "Test 2 Upload Gallery" (ID: 2)
- ✅ Gallery Access: Active
- ✅ Photos: 8 photos in gallery

---

## 🧪 Test Option 1: Backend API (Postman)

### Step 1: Request OTP

**Method**: POST  
**URL**: `http://localhost:8000/api/customer/auth/request-otp`

**Headers**:
```
Content-Type: application/json
Accept: application/json
```

**Body** (raw JSON):
```json
{
  "email": "marwanrj310@gmail.com"
}
```

**Expected Response** (200 OK):
```json
{
  "success": true,
  "message": "If this email is registered, a verification code has been sent."
}
```

---

### Step 2: Get OTP from Database

Run this SQL query:
```sql
SELECT * FROM otp_verifications 
WHERE email = 'marwanrj310@gmail.com' 
ORDER BY created_at DESC 
LIMIT 1;
```

**Copy the OTP code** (6 digits)

---

### Step 3: Verify OTP and Get Token

**Method**: POST  
**URL**: `http://localhost:8000/api/customer/auth/verify-otp`

**Headers**:
```
Content-Type: application/json
Accept: application/json
```

**Body** (raw JSON):
```json
{
  "email": "marwanrj310@gmail.com",
  "otp": "YOUR_OTP_HERE"
}
```

**Expected Response** (200 OK):
```json
{
  "success": true,
  "message": "Authentication successful.",
  "data": {
    "token": "1|abcdefgh...",
    "customer": {
      "id": 4,
      "name": "arham",
      "email": "marwanrj310@gmail.com"
    }
  }
}
```

**📋 COPY THE TOKEN!**

---

### Step 4: Get All Galleries

**Method**: GET  
**URL**: `http://localhost:8000/api/customer/galleries`

**Headers**:
```
Accept: application/json
Authorization: Bearer YOUR_TOKEN_HERE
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
        "description": null,
        "published_at": "2024-12-23T...",
        "expires_at": null,
        "allow_downloads": false,
        "photo_count": 8,
        "cover_photo": {
          "id": 10,
          "thumbnail_url": "/storage/photos/thumbnails/..."
        }
      }
    ]
  }
}
```

**Tests**:
- ✅ Status 200 OK
- ✅ 1 gallery returned
- ✅ Gallery ID is 2
- ✅ Photo count is 8

---

### Step 5: Get Gallery Details with Photos

**Method**: GET  
**URL**: `http://localhost:8000/api/customer/galleries/2`

**Headers**:
```
Accept: application/json
Authorization: Bearer YOUR_TOKEN_HERE
```

**Expected Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "gallery": {
      "id": 2,
      "title": "Test 2 Upload Gallery",
      "description": null,
      "published_at": "2024-12-23T...",
      "expires_at": null,
      "allow_downloads": false,
      "photo_count": 8,
      "photos": [
        {
          "id": 10,
          "file_name": "Gemini_Generated_Image_co8larco8larco8l.jfif",
          "file_size": 123456,
          "thumbnail_url": "/storage/photos/thumbnails/...",
          "preview_url": "/storage/photos/previews/..."
        }
        // ... 7 more photos
      ]
    }
  }
}
```

**Tests**:
- ✅ Status 200 OK
- ✅ Gallery object returned
- ✅ Photos array has 8 items
- ✅ Each photo has thumbnail and preview URLs

---

### Step 6: Security Tests

#### Test A: Access without token (401)

**Method**: GET  
**URL**: `http://localhost:8000/api/customer/galleries`

**Headers**: (No Authorization)
```
Accept: application/json
```

**Expected Response** (401 Unauthorized):
```json
{
  "success": false,
  "message": "Unauthenticated"
}
```

#### Test B: Access non-existent gallery (404)

**Method**: GET  
**URL**: `http://localhost:8000/api/customer/galleries/9999`

**Headers**:
```
Accept: application/json
Authorization: Bearer YOUR_TOKEN_HERE
```

**Expected Response** (404 Not Found):
```json
{
  "success": false,
  "message": "Gallery not found or access denied."
}
```

---

## 🌐 Test Option 2: Frontend (Browser)

### Prerequisites

1. **Backend running**:
   ```bash
   cd backend
   php artisan serve
   ```

2. **Frontend running**:
   ```bash
   cd frontend
   npm run dev
   ```

---

### Complete Flow Test

#### Step 1: Open Customer Login

Navigate to: `http://localhost:5173/gallery/login`

**You should see**:
- Gallery cover placeholder
- "Your Private Gallery" heading
- "Confirm your email" section
- Email input field
- "Send code" button

---

#### Step 2: Enter Email and Request OTP

1. **Enter email**: `marwanrj310@gmail.com`
2. **Click**: "Send code"
3. **Wait**: Loading indicator appears
4. **Redirect**: Automatically goes to `/gallery/verify-otp`

**You should see**:
- "Enter your code" heading
- 6 OTP input boxes
- Masked email: "m***@gmail.com"
- "Verify" button
- "Use a different email" link
- "Resend code" link

---

#### Step 3: Get OTP and Verify

**Get OTP from database**:
```sql
SELECT * FROM otp_verifications 
WHERE email = 'marwanrj310@gmail.com' 
ORDER BY created_at DESC 
LIMIT 1;
```

**Enter the 6-digit OTP** in the input boxes

**What happens**:
- Auto-submits when 6th digit entered
- Shows loading state
- Redirects to `/gallery/verified`

**You should see**:
- Green checkmark ✓
- "You're verified" message
- "Opening your gallery..." text
- After 2 seconds → auto-redirects to dashboard

---

#### Step 4: View Dashboard

**URL**: `http://localhost:5173/gallery/dashboard`

**You should see**:
- "Your Galleries" heading
- "Welcome, arham" subheading
- "Sign Out" button (top right)
- **Gallery card** showing:
  - Cover photo (or placeholder)
  - Title: "Test 2 Upload Gallery"
  - Date and "8 photos"

**Tests**:
- ✅ Dashboard loads
- ✅ Customer name displayed
- ✅ 1 gallery shown
- ✅ Gallery has correct photo count
- ✅ Hover effect on gallery card

---

#### Step 5: View Gallery Photos

**Click on the gallery card**

**URL changes to**: `http://localhost:5173/gallery/view/2`

**You should see**:
- "‹ Your galleries" back link
- "Test 2 Upload Gallery" heading
- Date and "8 photos" metadata
- "Download all (ZIP)" button (disabled - Phase 12)
- **Photo grid** with 8 thumbnails
- Each photo is clickable

**Tests**:
- ✅ Gallery detail page loads
- ✅ Correct title displayed
- ✅ 8 photo thumbnails visible
- ✅ Responsive grid layout
- ✅ Photos have hover effect

---

#### Step 6: Open Photo Viewer

**Click on any photo thumbnail**

**You should see**:
- Full-screen black overlay
- Large preview of the photo
- Top bar with:
  - Photo counter (e.g., "1 of 8")
  - "Download" button (disabled - Phase 12)
  - Close button (✕)
- Previous button (‹) on left
- Next button (›) on right
- Photo filename at bottom

**Tests**:
- ✅ Photo viewer opens
- ✅ Large preview displayed
- ✅ Photo counter shows current position
- ✅ Previous/Next buttons work
- ✅ Keyboard navigation works (← → keys)
- ✅ Escape key closes viewer
- ✅ Close button (✕) works

---

#### Step 7: Navigate Photos

**Test keyboard navigation**:
- Press **→** (right arrow) → Next photo
- Press **←** (left arrow) → Previous photo
- Press **Escape** → Closes viewer

**Test button navigation**:
- Click **›** button → Next photo
- Click **‹** button → Previous photo
- Click **✕** button → Closes viewer

**Tests**:
- ✅ Arrow keys work
- ✅ Buttons work
- ✅ Photo counter updates
- ✅ Smooth transitions
- ✅ Loops from last to first photo

---

#### Step 8: Back to Dashboard

**Click**: "‹ Your galleries" link

**You should**:
- Return to dashboard
- See gallery list again
- Token still active (no re-login needed)

---

#### Step 9: Sign Out

**Click**: "Sign Out" button (top right)

**You should**:
- Redirect to `/gallery/login`
- Token cleared from localStorage
- Need to log in again to access galleries

---

## ✅ Complete Test Checklist

### Backend API Tests

| Test | Status | Expected Result |
|------|--------|----------------|
| Request OTP | ⬜ | 200 OK |
| Verify OTP | ⬜ | Token returned |
| Get Galleries | ⬜ | 1 gallery (ID: 2) |
| Get Gallery Details | ⬜ | 8 photos |
| Get Photos | ⬜ | Photos array |
| No Token (401) | ⬜ | Unauthorized |
| Invalid Gallery (404) | ⬜ | Not found |

### Frontend UI Tests

| Test | Status | Expected Result |
|------|--------|----------------|
| Login page loads | ⬜ | Form visible |
| OTP request | ⬜ | Redirects to verify |
| OTP verify | ⬜ | Success + redirect |
| Dashboard loads | ⬜ | Gallery shown |
| Gallery detail | ⬜ | 8 photos visible |
| Photo viewer | ⬜ | Full-screen opens |
| Keyboard nav | ⬜ | ← → Escape work |
| Back link | ⬜ | Returns to dashboard |
| Sign out | ⬜ | Logs out |

---

## 🔍 Troubleshooting

### Issue: "No galleries visible"

**Check**:
```sql
SELECT * FROM gallery_access 
WHERE customer_id = 4 AND status = 'active';
```

**Fix**: Run `php create_gallery_access.php`

---

### Issue: "Gallery not found"

**Check**:
```sql
SELECT * FROM galleries WHERE id = 2 AND status = 'published';
```

**Make sure**: Gallery is published

---

### Issue: "Photos not showing"

**Check**:
```sql
SELECT COUNT(*) FROM photos WHERE gallery_id = 2;
```

**Should return**: 8

---

### Issue: "Token expired"

**Solution**: Request new OTP and verify again

---

### Issue: "Frontend won't load"

**Check**:
1. Backend running: `http://localhost:8000/api/health`
2. Frontend running: `http://localhost:5173`
3. Clear browser cache
4. Check browser console for errors

---

## 🎉 Success Criteria

**All tests pass when**:

✅ Customer can log in with OTP  
✅ Dashboard shows 1 gallery  
✅ Gallery detail shows 8 photos  
✅ Photo viewer opens and navigates  
✅ Keyboard controls work  
✅ Back navigation works  
✅ Sign out works  
✅ Security checks prevent unauthorized access  

---

## 📊 Test Results

**Customer**: arham (marwanrj310@gmail.com)  
**Gallery**: Test 2 Upload Gallery (ID: 2)  
**Photos**: 8  
**Access**: Active ✅  

---

## 🚀 Ready to Test!

**Start testing now**:
1. Choose Postman or Browser
2. Follow the steps above
3. Check off each test
4. Report any issues

**Phase 11 Status**: ✅ COMPLETE AND READY TO TEST!
