# Phase 7 — Google Drive Integration

## Overview (தமிழில் விளக்கம்)

Google Drive-ஐ நமது app-உடன் connect செய்து photographer-ன் photos-ஐ அவரது Drive-ல் store செய்ய OAuth 2.0 authentication implement பண்ணியிருக்கோம்.

**Key Benefits:**
- ✅ Photographer-ன் password தெரியாம Drive access
- ✅ Tokens encrypted-ஆ database-ல் save
- ✅ Access token auto-refresh (expire ஆனா automatic-ஆ refresh)
- ✅ Root "Photographer Gallery" folder auto-creation
- ✅ Secure token management

---

## Completed Tasks

### 1. Google API Client Package Installation

**Package**: `google/apiclient` v2.17

```bash
composer require google/apiclient:^2.17
```

**Purpose**: 
- Communicate with Google Drive API
- Handle OAuth 2.0 authentication
- Manage token refresh
- File and folder operations

---

### 2. Custom Exception Class

**File**: `app/Exceptions/GoogleDriveException.php`

**Tamil**: Google Drive errors-க்கான custom exception

**Methods**:
- `connectionFailed()` - Connection பண்ண முடியல
- `tokenRefreshFailed()` - Token refresh fail ஆச்சு
- `invalidCredentials()` - Credentials தவறு
- `apiRequestFailed()` - API request fail
- `folderCreationFailed()` - Folder create பண்ண முடியல
- `fileUploadFailed()` - File upload fail (Phase 9-க்கு)
- `notConnected()` - User connect பண்ணல

---

### 3. Configuration Files

#### **config/services.php**

Added Google Drive configuration:

```php
'google' => [
    'client_id' => env('GOOGLE_DRIVE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_DRIVE_CLIENT_SECRET'),
    'redirect_uri' => env('GOOGLE_DRIVE_REDIRECT_URI'),
    'scopes' => [
        'https://www.googleapis.com/auth/drive.file',
    ],
],
```

#### **.env / .env.example**

```env
GOOGLE_DRIVE_CLIENT_ID=your_client_id_here
GOOGLE_DRIVE_CLIENT_SECRET=your_client_secret_here
GOOGLE_DRIVE_REDIRECT_URI="${APP_URL}/api/photographer/google-drive/callback"
```

**Tamil**: இந்த values Google Cloud Console-லிருந்து பெறணும்

---

### 4. Google Drive Service

**File**: `app/Services/GoogleDriveService.php`

**Tamil**: Google Drive-உடன் communicate செய்யும் main service

#### Key Methods:

| Method | Purpose (Tamil) | Description |
|--------|----------------|-------------|
| `__construct()` | Setup பண்ணுது | Initialize Google Client with credentials |
| `getAuthorizationUrl()` | OAuth URL generate | Returns Google authorization URL |
| `exchangeCodeForTokens()` | Code → Tokens | Exchange authorization code for access/refresh tokens |
| `storeConnection()` | DB-ல் save | Store tokens in database (encrypted) |
| `loadConnection()` | Connection load | Load photographer's connection from DB |
| `refreshTokenIfNeeded()` | Auto refresh | Automatically refresh expired tokens |
| `createFolder()` | Folder உருவாக்கு | Create folder in Drive |
| `getOrCreateRootFolder()` | Root folder | Get or create "Photographer Gallery" folder |
| `revokeAccess()` | Disconnect | Revoke access and disconnect |
| `getConnectionInfo()` | Status info | Get connection information |

#### Security Features:

1. **Encrypted Token Storage**
   - Access token encrypted in database
   - Refresh token encrypted
   - Laravel's `encrypted` casting used

2. **Automatic Token Refresh**
   - Checks token expiry before each API call
   - Auto-refreshes if expired
   - Updates database with new token

3. **Error Handling**
   - Custom exceptions for each error type
   - Detailed logging for debugging
   - Graceful failure handling

---

### 5. Google Drive Controller

**File**: `app/Http/Controllers/Photographer/GoogleDriveController.php`

**Tamil**: API endpoints-ஐ handle செய்யும் controller

#### Endpoints:

##### 1. **Initiate Connection**

```http
GET /api/photographer/google-drive/connect
Authorization: Bearer {token}
```

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Authorization URL generated successfully",
    "data": {
        "authorization_url": "https://accounts.google.com/o/oauth2/auth?...",
        "message": "Redirect user to this URL to authorize Google Drive access"
    }
}
```

**Tamil**: இந்த URL-க்கு user-ஐ redirect பண்ணணும்

---

##### 2. **Handle Callback**

```http
GET /api/photographer/google-drive/callback?code=AUTHORIZATION_CODE
Authorization: Bearer {token}
```

**What Happens** (Tamil):
1. Authorization code-ஐ receive பண்ணும்
2. Code-ஐ tokens-ஆ exchange பண்ணும்
3. Tokens-ஐ database-ல் save (encrypted)
4. Root "Photographer Gallery" folder உருவாக்கும்

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Google Drive connected successfully",
    "data": {
        "connection": {
            "is_connected": true,
            "connected_at": "2026-12-17T12:00:00+00:00",
            "token_expires_at": "2026-12-17T13:00:00+00:00"
        },
        "root_folder": {
            "id": "1a2b3c4d5e6f7g8h9i",
            "name": "Photographer Gallery",
            "web_view_link": "https://drive.google.com/drive/folders/...",
            "created_at": "2026-12-17T12:00:00.000Z"
        }
    }
}
```

**Error Response** (403 Forbidden):
```json
{
    "success": false,
    "message": "User denied access"
}
```

---

##### 3. **Connection Status**

```http
GET /api/photographer/google-drive/status
Authorization: Bearer {token}
```

**Response - Connected** (200 OK):
```json
{
    "success": true,
    "message": "Connection status retrieved successfully",
    "data": {
        "is_connected": true,
        "connected_at": "2026-12-17T12:00:00+00:00",
        "token_expires_at": "2026-12-17T13:00:00+00:00",
        "has_root_folder": true,
        "root_folder_id": "1a2b3c4d5e6f7g8h9i"
    }
}
```

**Response - Not Connected** (200 OK):
```json
{
    "success": true,
    "message": "Google Drive is not connected",
    "data": {
        "is_connected": false,
        "message": "Google Drive is not connected. Please connect your account first."
    }
}
```

---

##### 4. **Disconnect**

```http
DELETE /api/photographer/google-drive/disconnect
Authorization: Bearer {token}
```

**What Happens** (Tamil):
1. Google-ல் token revoke பண்ணும்
2. Database-ல் `is_connected = false` set பண்ணும்
3. Access revoke ஆகிடும்

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Google Drive disconnected successfully",
    "data": null
}
```

---

### 6. API Routes

**File**: `routes/api.php`

```php
Route::prefix('photographer')
    ->middleware(['auth:sanctum', 'photographer'])
    ->group(function () {
        Route::prefix('google-drive')->group(function () {
            Route::get('/connect', [GoogleDriveController::class, 'initiateConnection']);
            Route::get('/callback', [GoogleDriveController::class, 'handleCallback']);
            Route::get('/status', [GoogleDriveController::class, 'connectionStatus']);
            Route::delete('/disconnect', [GoogleDriveController::class, 'disconnect']);
        });
    });
```

**All routes require**:
- ✅ Bearer token authentication (`auth:sanctum`)
- ✅ Photographer role (`photographer` middleware)

---

## OAuth 2.0 Flow Explanation (Tamil)

### Complete Flow (10 Steps):

```
1. User clicks "Connect Drive" button
   👤 Frontend: "Drive connect பண்ணணும்"

2. Frontend calls GET /api/photographer/google-drive/connect
   📡 API: Authorization URL return பண்ணும்

3. Frontend redirects user to Google URL
   🌐 Browser: Google login page-க்கு போகும்

4. User logs in and approves permissions
   ✅ User: "இந்த app-க்கு permission குடு"

5. Google redirects back with authorization code
   🔙 Browser: /callback?code=TEMPORARY_CODE

6. Frontend calls GET /callback?code=...
   📡 API: Code-ஐ receive பண்ணும்

7. Backend exchanges code for tokens (server-to-server)
   🔄 Server → Google: Code குடு, Tokens தா
   🔐 Google → Server: Access token + Refresh token

8. Backend stores tokens in DB (encrypted)
   💾 Database: Tokens-ஐ save பண்ணும்

9. Backend creates root "Photographer Gallery" folder
   📁 Google Drive: Folder உருவாகும்

10. Backend returns success to frontend
    ✅ Frontend: "Connected successfully!" காட்டும்
```

---

## Security Implementation

### 1. **Token Encryption**

**Database Schema** (`google_drive_connections`):
```php
$table->text('access_token');  // Encrypted automatically
$table->text('refresh_token')->nullable();  // Encrypted automatically
```

**Model** (`GoogleDriveConnection`):
```php
protected $casts = [
    'access_token' => 'encrypted',
    'refresh_token' => 'encrypted',
];
```

**Tamil**: Database-ல் plain text-ஆ இல்லாம encrypted-ஆ save ஆகும்

---

### 2. **Automatic Token Refresh**

**Flow**:
1. Check if token expired: `token_expires_at < now()`
2. If expired, use refresh_token to get new access_token
3. Update database with new token and expiry
4. Continue with API request

**Tamil**: Token expire ஆச்சுன்னா automatic-ஆ refresh பண்ணி continue பண்ணும்

---

### 3. **Scope Limitation**

**Requested Scope**:
```
https://www.googleapis.com/auth/drive.file
```

**What this means**:
- ✅ Can access files created by this app only
- ❌ Cannot access user's existing Drive files
- ❌ Cannot read user's documents
- ❌ Cannot delete files not created by this app

**Tamil**: நமது app create பண்ண files-ஐ மட்டும் access பண்ணலாம், user-ன் மற்ற files-ஐ பார்க்க முடியாது

---

### 4. **Error Logging**

All operations are logged:
- ✅ Connection attempts
- ✅ Token refresh events
- ✅ Folder creation
- ✅ Disconnection events
- ❌ All errors with context

**Check logs**:
```bash
php artisan pail
# or
tail -f storage/logs/laravel.log
```

---

## Database Usage

### GoogleDriveConnection Model

**Used Fields**:
- `photographer_id` - Which photographer (foreign key)
- `access_token` - Current access token (encrypted, 1 hour validity)
- `refresh_token` - Long-term token to get new access tokens (encrypted)
- `token_expires_at` - When current access token expires
- `root_folder_id` - ID of "Photographer Gallery" folder in Drive
- `is_connected` - Connection status (true/false)

**Example Record**:
```php
[
    'photographer_id' => 1,
    'access_token' => 'encrypted:ey...', // Encrypted
    'refresh_token' => 'encrypted:1//...', // Encrypted
    'token_expires_at' => '2026-12-17 13:00:00',
    'root_folder_id' => '1a2b3c4d5e6f7g8h9i',
    'is_connected' => true,
]
```

---

## Testing Instructions

### Prerequisites

Before testing, you need Google Cloud credentials:

#### Step 1: Create Google Cloud Project

1. Go to: https://console.cloud.google.com/
2. Click "New Project"
3. Project name: "Photographer Photo Delivery"
4. Click "Create"

#### Step 2: Enable Google Drive API

1. In your project, go to "APIs & Services" → "Library"
2. Search for "Google Drive API"
3. Click "Enable"

#### Step 3: Create OAuth Credentials

1. Go to "APIs & Services" → "Credentials"
2. Click "Create Credentials" → "OAuth client ID"
3. Application type: "Web application"
4. Name: "Photographer App"
5. Authorized redirect URIs:
   - Add: `http://127.0.0.1:8000/api/photographer/google-drive/callback`
   - Add: `http://localhost:8000/api/photographer/google-drive/callback`
6. Click "Create"
7. Copy **Client ID** and **Client Secret**

#### Step 4: Update .env File

```env
GOOGLE_DRIVE_CLIENT_ID=your_actual_client_id_here
GOOGLE_DRIVE_CLIENT_SECRET=your_actual_client_secret_here
GOOGLE_DRIVE_REDIRECT_URI=http://127.0.0.1:8000/api/photographer/google-drive/callback
```

---

### Testing in Postman

#### Test 1: Get Authorization URL

```http
GET http://127.0.0.1:8000/api/photographer/google-drive/connect
Authorization: Bearer YOUR_PHOTOGRAPHER_TOKEN
```

**Expected Response**:
```json
{
    "success": true,
    "data": {
        "authorization_url": "https://accounts.google.com/o/oauth2/auth?..."
    }
}
```

**Next Step**: Copy the `authorization_url` and open it in your browser

---

#### Test 2: Authorize in Browser

1. Paste the authorization URL in browser
2. Select your Google account
3. Click "Allow" to grant permissions
4. Browser will redirect to: `http://127.0.0.1:8000/api/photographer/google-drive/callback?code=4/0AYY...`
5. Copy the `code` parameter value

---

#### Test 3: Complete Connection

```http
GET http://127.0.0.1:8000/api/photographer/google-drive/callback?code=PASTE_CODE_HERE
Authorization: Bearer YOUR_PHOTOGRAPHER_TOKEN 
```

**Expected Response**:
```json
{
    "success": true,
    "message": "Google Drive connected successfully",
    "data": {
        "connection": {
            "is_connected": true,
            "connected_at": "2026-12-17T12:00:00+00:00",
            "token_expires_at": "2026-12-17T13:00:00+00:00"
        },
        "root_folder": {
            "id": "1a2b3c4d5e6f7g8h9i",
            "name": "Photographer Gallery",
            "web_view_link": "https://drive.google.com/drive/folders/...",
            "created_at": "2026-12-17T12:00:00.000Z"
        }
    }
}
```

---

#### Test 4: Check Status

```http
GET http://127.0.0.1:8000/api/photographer/google-drive/status
Authorization: Bearer YOUR_PHOTOGRAPHER_TOKEN
```

**Expected Response**:
```json
{
    "success": true,
    "data": {
        "is_connected": true,
        "has_root_folder": true,
        "root_folder_id": "1a2b3c4d5e6f7g8h9i"
    }
}
```

---

#### Test 5: Verify in Google Drive

1. Open: https://drive.google.com
2. You should see a new folder: **"Photographer Gallery"**
3. This is your root folder for all project galleries!

---

#### Test 6: Disconnect

```http
DELETE http://127.0.0.1:8000/api/photographer/google-drive/disconnect
Authorization: Bearer YOUR_PHOTOGRAPHER_TOKEN
```

**Expected Response**:
```json
{
    "success": true,
    "message": "Google Drive disconnected successfully"
}
```

---

## Files Created (3)

### Services
1. `app/Services/GoogleDriveService.php` - Main Drive service

### Controllers
2. `app/Http/Controllers/Photographer/GoogleDriveController.php` - API controller

### Exceptions
3. `app/Exceptions/GoogleDriveException.php` - Custom exceptions

### Documentation
4. `PHASE_7_GOOGLE_DRIVE_INTEGRATION.md` (This file)

---

## Files Modified (4)

1. **config/services.php** - Added Google Drive config
2. **.env.example** - Added Google credentials placeholders
3. **.env** - Added Google credentials (actual values)
4. **routes/api.php** - Added Google Drive routes

---

## What's Ready for Next Phases

### Phase 8 (Gallery Management)
- ✅ Root folder creation working
- ✅ Ready to create gallery subfolders
- ✅ Token refresh automatic
- ✅ Connection status checking ready

### Phase 9 (Photo Upload)
- ✅ Service has folder creation
- ✅ Ready to add `uploadFile()` method
- ✅ Connection and token management ready

---

## Common Issues & Solutions

### Issue 1: "Invalid credentials"

**Cause**: Wrong Client ID or Secret in .env

**Solution**:
1. Check Google Cloud Console credentials
2. Copy exact values to .env
3. Run: `php artisan config:clear`

---

### Issue 2: "Redirect URI mismatch"

**Cause**: Redirect URI not configured in Google Cloud

**Solution**:
1. Go to Google Cloud Console → Credentials
2. Edit your OAuth client
3. Add exact redirect URI from .env
4. Save changes

---

### Issue 3: "Token refresh failed"

**Cause**: Refresh token expired or revoked

**Solution**:
1. User needs to reconnect Drive
2. Call `/disconnect` then `/connect` again
3. Re-authorize with Google

---

### Issue 4: "Folder not found"

**Cause**: Root folder deleted from Drive

**Solution**:
- Service automatically creates new folder
- New folder ID saved in database

---

## Security Best Practices

✅ **NEVER commit** `.env` file to git
✅ **NEVER expose** Client Secret in frontend
✅ **ALWAYS use HTTPS** in production
✅ **ROTATE credentials** if compromised
✅ **LOG all** connection attempts
✅ **ENCRYPT tokens** in database
✅ **LIMIT scopes** to minimum required

---

## Next Steps

**Ready for Phase 8: Gallery Management**

What we'll build:
- Create gallery folders inside "Photographer Gallery"
- Link gallery to project
- Store gallery Drive folder IDs
- Publish/unpublish galleries
- Gallery CRUD operations

---

**Phase 7 is complete! 🎉**

**Tamil**: Google Drive OAuth integration முடிஞ்சுடுச்சு! இப்போ photographer தன்னோட Drive-ஐ connect பண்ணி, photos-ஐ upload செய்ய ready!


