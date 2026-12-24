# Email Invitation - Quick Start Guide

## 🎯 What We're Building

Add a "Send Invitation" button that sends professional emails to customers with gallery access links.

---

## 📋 Summary

**Current:** Photographer copies shareable link manually  
**After:** Photographer clicks "Send Invitation" → Customer receives email  

**Time to implement:** 6-8 hours  
**Cost:** Free (using SendGrid free tier or Mailtrap)  

---

## 🚀 Implementation Plan

### Phase 1: Setup Email Provider (30 min)

**Option A: Mailtrap (Development/Testing)**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=get_from_mailtrap
MAIL_PASSWORD=get_from_mailtrap
MAIL_FROM_ADDRESS=noreply@photostudio.com
```

**Option B: SendGrid (Production)**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=your_sendgrid_api_key
MAIL_FROM_ADDRESS=noreply@photostudio.com
```

### Phase 2: Backend (3-4 hours)

**Files to create:**

1. **Migration** (10 min)
```bash
php artisan make:migration create_gallery_invitations_table
```

2. **Model** (10 min)
```bash
php artisan make:model GalleryInvitation
```

3. **Controller** (30 min)
```bash
php artisan make:controller Photographer/InvitationController
```

4. **Email Template** (30 min)
```bash
php artisan make:mail GalleryInvitation
```

5. **Routes** (10 min)
```php
// Add to routes/api.php
Route::post('/photographer/galleries/{gallery}/invitations/send', ...);
Route::get('/gallery/invite/{token}', ...);
```

6. **Service** (1 hour)
- EmailService.php
- Invitation logic
- Token generation

### Phase 3: Frontend (2-3 hours)

**Components to create:**

1. **SendInvitationModal.tsx** (1 hour)
   - Form to send invitation
   - Customer selection
   - Custom message input

2. **InvitationStatusBadge.tsx** (30 min)
   - Display invitation status
   - Sent/Opened/Accessed states

3. **Update ManageAccessModal.tsx** (1 hour)
   - Add "Send Invitation" button
   - Show invitation history
   - Resend functionality

4. **InvitationRedirectPage.tsx** (30 min)
   - Handle `/gallery/invite/{token}` route
   - Validate token
   - Redirect to login

### Phase 4: Testing (1 hour)

**Test cases:**
- [ ] Send invitation
- [ ] Receive email
- [ ] Click link in email
- [ ] Redirect to login with email pre-filled
- [ ] Complete OTP flow
- [ ] Access gallery
- [ ] Check invitation status updates

---

## 📧 Email Preview

```
From: Photo Studio <noreply@photostudio.com>
To: customer@email.com
Subject: 📸 You're invited to view Wedding Photos 2024

Hi John,

Sarah's Photography has shared a photo gallery with you!

Wedding Photos 2024
25 photos are ready for you to view and download.

[View Gallery Button]

Or copy this link:
https://photostudio.com/gallery/invite/abc123...

This gallery expires on February 15, 2024

---
Sarah's Photography Studio
If you have questions, reply to this email.
```

---

## 🎨 UI Changes

### Before:
```
Manage Access Modal:
┌─────────────────────────┐
│ 👤 John Doe             │
│ Status: Active          │
│ [Revoke Access]         │
└─────────────────────────┘
```

### After:
```
Manage Access Modal:
┌─────────────────────────────────┐
│ 👤 John Doe                     │
│ Status: Active                  │
│ Invitation: ✓ Sent Jan 15       │
│ [Send Invitation] [Resend]      │
│ [Revoke Access]                 │
└─────────────────────────────────┘
```

---

## 🔄 User Flow

### Photographer:
```
1. Open gallery
2. Click "Manage Access"
3. See customer list
4. Click "Send Invitation" next to customer
5. [Optional] Add custom message
6. Click "Send"
7. See "✓ Invitation sent!"
8. See invitation status update
```

### Customer:
```
1. Receive email notification
2. Open email
3. Click "View Gallery" button
4. Redirect to login page (email pre-filled)
5. Enter email (or use pre-filled)
6. Complete OTP verification
7. Access gallery
```

---

## 🗂️ File Structure

```
backend/
├── app/
│   ├── Http/Controllers/
│   │   └── Photographer/
│   │       └── InvitationController.php ⭐ NEW
│   ├── Models/
│   │   └── GalleryInvitation.php ⭐ NEW
│   ├── Mail/
│   │   └── GalleryInvitationMail.php ⭐ NEW
│   └── Services/
│       └── EmailService.php ⭐ NEW
├── database/migrations/
│   └── xxxx_create_gallery_invitations_table.php ⭐ NEW
└── resources/views/emails/
    └── gallery-invitation.blade.php ⭐ NEW

frontend/
└── src/features/
    ├── photographer/
    │   └── invitations/
    │       ├── SendInvitationModal.tsx ⭐ NEW
    │       ├── InvitationStatusBadge.tsx ⭐ NEW
    │       └── api.ts ⭐ NEW
    └── customer/
        └── InvitationRedirectPage.tsx ⭐ NEW
```

---

## 📊 Database Schema (Simple)

```sql
CREATE TABLE gallery_invitations (
    id BIGINT PRIMARY KEY,
    gallery_id BIGINT,
    customer_id BIGINT,
    email VARCHAR(255),
    token VARCHAR(64) UNIQUE,
    status ENUM('sent', 'opened', 'accessed'),
    sent_at TIMESTAMP,
    opened_at TIMESTAMP,
    accessed_at TIMESTAMP,
    expires_at TIMESTAMP,
    created_at TIMESTAMP
);
```

---

## ⚡ Quick Implementation (Minimal Version)

### Step 1: Create Migration
```bash
cd backend
php artisan make:migration create_gallery_invitations_table
```

### Step 2: Create Model
```bash
php artisan make:model GalleryInvitation
```

### Step 3: Add Route
```php
// routes/api.php
Route::post('/photographer/galleries/{gallery}/send-invitation', 
    [InvitationController::class, 'send']);
```

### Step 4: Create Controller
```php
public function send(Gallery $gallery, Request $request) {
    $customer = Customer::find($request->customer_id);
    $token = bin2hex(random_bytes(32));
    
    // Create invitation record
    GalleryInvitation::create([
        'gallery_id' => $gallery->id,
        'customer_id' => $customer->id,
        'email' => $customer->user->email,
        'token' => $token,
        'status' => 'sent',
        'sent_at' => now(),
        'expires_at' => now()->addDays(30),
    ]);
    
    // Send email
    Mail::to($customer->user->email)
        ->send(new GalleryInvitationMail($gallery, $customer, $token));
    
    return response()->json(['success' => true]);
}
```

### Step 5: Create Email Template
```php
// app/Mail/GalleryInvitationMail.php
public function build() {
    return $this->subject("📸 You're invited to view {$this->gallery->title}")
                ->view('emails.gallery-invitation')
                ->with([
                    'gallery' => $this->gallery,
                    'customer' => $this->customer,
                    'url' => config('app.frontend_url') . '/gallery/invite/' . $this->token,
                ]);
}
```

### Step 6: Add Frontend Button
```tsx
// ManageAccessModal.tsx
<Button onClick={() => sendInvitation(customer.id)}>
  Send Invitation
</Button>
```

---

## ✅ Success Checklist

After implementation, verify:

- [ ] "Send Invitation" button appears in Manage Access
- [ ] Clicking button sends email
- [ ] Email arrives in customer inbox
- [ ] Email looks professional
- [ ] "View Gallery" link works
- [ ] Link redirects to login page
- [ ] Email is pre-filled in login form
- [ ] OTP flow works
- [ ] Customer can access gallery
- [ ] Invitation status updates (sent → opened → accessed)

---

## 🐛 Common Issues

### Email not sending?
```
Check .env has correct MAIL_* settings
Check Laravel logs: storage/logs/laravel.log
Test connection: php artisan tinker -> Mail::raw('test', ...)
```

### Email going to spam?
```
Use verified sender email
Add SPF/DKIM records
Use reputable email provider (SendGrid, SES)
```

### Invitation link not working?
```
Check route is registered: php artisan route:list
Check token is valid in database
Check FRONTEND_URL in .env
```

---

## 📈 Metrics to Track

After launch, monitor:

1. **Send Rate:** How many invitations sent per day
2. **Open Rate:** % of emails opened (should be >40%)
3. **Click Rate:** % of links clicked (should be >30%)
4. **Conversion Rate:** % that accessed gallery (should be >70%)
5. **Bounce Rate:** % of failed deliveries (should be <5%)

---

## 🎯 MVP vs Full Version

### MVP (4 hours):
- ✅ Send invitation email
- ✅ Basic email template
- ✅ Token-based link
- ✅ Redirect to login
- ✅ Email pre-fill

### Full Version (8 hours):
- ✅ Everything in MVP
- ✅ Invitation history/tracking
- ✅ Resend functionality
- ✅ Open/click analytics
- ✅ Custom message option
- ✅ Professional email design
- ✅ Status badges in UI

---

## 💡 Decision Time

**Choose your path:**

**Option A: Keep Current (Shareable Links Only)**
- Time: 0 hours
- Cost: $0
- Features: Basic but working

**Option B: Build MVP (Minimal Email)**
- Time: 4 hours
- Cost: $0 (free tier)
- Features: Basic email invitations

**Option C: Build Full (Complete System)**
- Time: 8 hours
- Cost: $0-20/month
- Features: Professional, tracked invitations

---

## 🚀 Ready to Start?

**To implement, I need:**

1. **Email provider preference:**
   - Mailtrap (testing)
   - SendGrid (production)
   - Gmail (simple)
   - Other

2. **Implementation level:**
   - MVP (4 hours)
   - Full (8 hours)

3. **Priority:**
   - High (start now)
   - Medium (after other features)
   - Low (maybe later)

---

**Let me know and I'll start building!** 🎉
