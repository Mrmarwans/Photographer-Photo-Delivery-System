# Google Cloud Console Setup Guide

## Tamil: Google Drive API-ஐ setup பண்ணுவது எப்படி

இந்த guide photographer-ன் Google Drive-ஐ நமது app-உடன் connect செய்ய தேவையான credentials-ஐ பெற உதவும்.

---

## Step 1: Create Google Cloud Project

**Tamil**: புதிய project உருவாக்குறோம்

1. Go to: **https://console.cloud.google.com/**
2. Sign in with your Google account
3. Click **"Select a project"** (top left)
4. Click **"New Project"**
5. Enter project details:
   - **Project name**: "Photographer Photo Delivery" (or any name)
   - **Organization**: Leave as "No organization"
6. Click **"Create"**
7. Wait for project creation (takes ~30 seconds)

![New Project](https://developers.google.com/static/workspace/guides/images/create-project.png)

---

## Step 2: Enable Google Drive API

**Tamil**: Google Drive API-ஐ enable பண்ணுறோம்

1. Make sure your project is selected (check top left)
2. Go to **"APIs & Services"** → **"Library"**
   - Or use direct link: https://console.cloud.google.com/apis/library
3. Search for: **"Google Drive API"**
4. Click on **"Google Drive API"** in results
5. Click **"Enable"** button
6. Wait for API to be enabled

![Enable API](https://developers.google.com/static/workspace/guides/images/enable-api.png)

---

## Step 3: Configure OAuth Consent Screen

**Tamil**: User-க்கு என்ன permission கேட்குறோம்னு configure பண்ணுறோம்

1. Go to **"APIs & Services"** → **"OAuth consent screen"**
   - Or use: https://console.cloud.google.com/apis/credentials/consent
2. Select **"External"** (for testing with any Google account)
3. Click **"Create"**

### App Information:
- **App name**: "Photographer Photo Delivery"
- **User support email**: Your email
- **App logo**: (Optional) Upload if you have one
- **Application home page**: Leave empty for now
- **Authorized domains**: Leave empty for development

### Developer Contact Information:
- **Email addresses**: Your email

4. Click **"Save and Continue"**

### Scopes:
5. Click **"Add or Remove Scopes"**
6. Search for: **"Google Drive API"**
7. Select: **".../auth/drive.file"** (View and manage Google Drive files created by this app)
8. Click **"Update"**
9. Click **"Save and Continue"**

### Test Users (Important!):
10. Click **"Add Users"**
11. Add email addresses of photographers who will test (including yours)
12. Click **"Add"**
13. Click **"Save and Continue"**

14. Review summary and click **"Back to Dashboard"**

**Tamil Note**: "External" mode-ல் maximum 100 users தான் test பண்ண முடியும். Production-க்கு "Verification" process தேவை.

---

## Step 4: Create OAuth 2.0 Credentials

**Tamil**: Client ID & Secret-ஐ create பண்ணுறோம்

1. Go to **"APIs & Services"** → **"Credentials"**
   - Or use: https://console.cloud.google.com/apis/credentials
2. Click **"Create Credentials"** (top)
3. Select **"OAuth client ID"**

### Application Type:
4. Select **"Web application"**

### Configure:
5. **Name**: "Photographer App Web Client"
6. **Authorized JavaScript origins**: Leave empty
7. **Authorized redirect URIs**: Click **"Add URI"** and add:
   ```
   http://127.0.0.1:8000/api/photographer/google-drive/callback
   ```
   
   **For production**, also add:
   ```
   https://yourdomain.com/api/photographer/google-drive/callback
   ```

8. Click **"Create"**

### Save Credentials:
9. A popup will show your credentials:
   - **Client ID**: Something like `123456789-abc123def456.apps.googleusercontent.com`
   - **Client Secret**: Something like `GOCSPX-abc123def456`
10. Click **"Download JSON"** (optional, for backup)
11. **IMPORTANT**: Copy both values immediately!

---

## Step 5: Add Credentials to Laravel

**Tamil**: Laravel .env file-ல் credentials-ஐ add பண்ணுறோம்

1. Open your project folder
2. Open **`backend/.env`** file
3. Find these lines (or add them):

```env
GOOGLE_DRIVE_CLIENT_ID=your_client_id_here
GOOGLE_DRIVE_CLIENT_SECRET=your_client_secret_here
GOOGLE_DRIVE_REDIRECT_URI=http://127.0.0.1:8000/api/photographer/google-drive/callback
```

4. Replace with your actual values:

```env
GOOGLE_DRIVE_CLIENT_ID=123456789-abc123def456.apps.googleusercontent.com
GOOGLE_DRIVE_CLIENT_SECRET=GOCSPX-abc123def456
GOOGLE_DRIVE_REDIRECT_URI=http://127.0.0.1:8000/api/photographer/google-drive/callback
```

5. Save the file

6. Clear Laravel config cache:
```bash
php artisan config:clear
```

---

## Step 6: Test the Integration

**Tamil**: Setup சரியா இருக்கான்னு test பண்ணுறோம்

### Method 1: Using Postman

1. Login as photographer and get Bearer token
2. Call API:
   ```http
   GET http://127.0.0.1:8000/api/photographer/google-drive/connect
   Authorization: Bearer YOUR_TOKEN
   ```
3. You should get authorization URL in response
4. Copy the URL and paste in browser
5. Approve permissions
6. Browser will redirect with code
7. Copy code and call callback endpoint

### Method 2: Check Configuration

```bash
php artisan tinker
```

```php
// Check config loaded
config('services.google.client_id')
// Should show your Client ID

config('services.google.client_secret')
// Should show your Client Secret

config('services.google.redirect_uri')
// Should show redirect URI
```

---

## Common Issues & Solutions

### Issue 1: "Invalid Client"

**Error Message**: "Error 400: invalid_client"

**Cause**: Client ID or Secret is wrong

**Solution**:
1. Double-check Client ID and Secret in .env
2. Make sure no extra spaces
3. Run: `php artisan config:clear`
4. Try again

---

### Issue 2: "Redirect URI Mismatch"

**Error Message**: "Error 400: redirect_uri_mismatch"

**Cause**: Redirect URI in Google Console doesn't match .env

**Solution**:
1. Check exact URL in .env
2. Go to Google Console → Credentials
3. Edit OAuth client
4. Make sure redirect URI matches EXACTLY (including http/https)
5. Save changes in Google Console
6. Try again

---

### Issue 3: "Access Blocked: This app's request is invalid"

**Error Message**: "Access blocked" with app logo

**Cause**: OAuth consent screen not configured properly

**Solution**:
1. Go to OAuth consent screen
2. Check "Publishing status" is "Testing"
3. Add your email to "Test users" list
4. Use the email you added for testing
5. Try again

---

### Issue 4: "This app hasn't been verified"

**Warning Screen**: "This app hasn't been verified"

**Cause**: Normal for apps in "Testing" mode

**Solution**:
1. Click **"Advanced"** (bottom left)
2. Click **"Go to Photographer Photo Delivery (unsafe)"**
3. This is safe because it's your own app!
4. For production, you need to submit for verification

---

## Security Best Practices

### 🔒 DO:
✅ Keep Client Secret in `.env` file only
✅ Add `.env` to `.gitignore`
✅ Use HTTPS in production
✅ Rotate credentials if compromised
✅ Limit test users during development
✅ Submit for verification before public launch

### ❌ DON'T:
❌ Commit credentials to Git
❌ Share Client Secret publicly
❌ Use same credentials for dev/production
❌ Expose credentials in frontend code
❌ Skip OAuth consent screen setup

---

## Production Checklist

Before going live (Tamil: Production-க்கு போறதுக்கு முன்):

- [ ] Create separate production OAuth client
- [ ] Update redirect URI to production domain (https://)
- [ ] Submit app for Google verification
- [ ] Update OAuth consent screen with:
  - [ ] Privacy Policy URL
  - [ ] Terms of Service URL
  - [ ] App logo
  - [ ] Detailed app description
- [ ] Remove "Testing" status after verification approved
- [ ] Update production .env with new credentials
- [ ] Test OAuth flow on production domain

---

## Useful Links

- **Google Cloud Console**: https://console.cloud.google.com/
- **API Library**: https://console.cloud.google.com/apis/library
- **Credentials**: https://console.cloud.google.com/apis/credentials
- **OAuth Consent**: https://console.cloud.google.com/apis/credentials/consent
- **Drive API Docs**: https://developers.google.com/drive/api/v3/about-sdk
- **OAuth 2.0 Guide**: https://developers.google.com/identity/protocols/oauth2

---

## Need Help?

**Tamil**: ஏதாவது doubt இருந்தா:

1. Check Laravel logs: `php artisan pail`
2. Check Google Cloud Console → "APIs & Services" → "Credentials"
3. Verify test user added in OAuth consent screen
4. Make sure Drive API is enabled
5. Clear config: `php artisan config:clear`

---

**Setup complete! இப்போ Google Drive-உடன் connect பண்ணலாம்! 🎉**

