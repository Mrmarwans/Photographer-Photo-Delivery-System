# Automated Gallery Invitation via Email - Specification

## 📋 Overview

Implement automated email invitations for gallery access, allowing photographers to send professional invitation emails directly from the application.

---

## 🎯 Goals

1. ✅ Photographer can send email invitations from UI
2. ✅ Customer receives professional invitation email
3. ✅ Email contains clickable invitation link
4. ✅ Link pre-fills customer email on login page
5. ✅ Track invitation status (sent, opened, accessed)
6. ✅ Support resending invitations

---

## 🏗️ Architecture

### Components to Build:

1. **Backend - Email Service**
   - Email provider integration (Mailtrap, SendGrid, or Laravel Mail)
   - Invitation email template
   - Invitation tracking model
   - Email sending API endpoint

2. **Backend - Invitation Controller**
   - Send invitation endpoint
   - Resend invitation endpoint
   - Track invitation opens/clicks
   - List sent invitations

3. **Frontend - Invitation UI**
   - "Send Invitation" button in gallery management
   - Invitation modal/form
   - Invitation history list
   - Resend functionality

4. **Database - Invitation Tracking**
   - Store invitation records
   - Track status (pending, sent, opened, accessed)
   - Track timestamps

---

## 📊 Database Schema

### New Table: `gallery_invitations`

```sql
CREATE TABLE gallery_invitations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Relations
    gallery_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    photographer_id BIGINT UNSIGNED NOT NULL,
    
    -- Email Details
    recipient_email VARCHAR(255) NOT NULL,
    recipient_name VARCHAR(255),
    subject VARCHAR(255) NOT NULL,
    
    -- Invitation Token
    invitation_token VARCHAR(64) UNIQUE NOT NULL,
    invitation_url TEXT NOT NULL,
    
    -- Status Tracking
    status ENUM('pending', 'sent', 'failed', 'opened', 'accessed') DEFAULT 'pending',
    
    -- Timestamps
    sent_at TIMESTAMP NULL,
    opened_at TIMESTAMP NULL,
    accessed_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    
    -- Metadata
    email_provider VARCHAR(50) NULL,
    email_message_id VARCHAR(255) NULL,
    failure_reason TEXT NULL,
    
    -- Tracking
    open_count INT DEFAULT 0,
    click_count INT DEFAULT 0,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (gallery_id) REFERENCES galleries(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (photographer_id) REFERENCES photographers(id) ON DELETE CASCADE,
    
    INDEX idx_token (invitation_token),
    INDEX idx_status (status),
    INDEX idx_gallery (gallery_id),
    INDEX idx_customer (customer_id)
);
```

---

## 🔐 Security Design

### Invitation Token:
```php
// Generate secure random token
$token = bin2hex(random_bytes(32)); // 64 character hex string
```

### Invitation URL Structure:
```
https://yourdomain.com/gallery/invite/{token}
```

### Token Validation:
- Token must exist and be valid
- Not expired (default: 30 days)
- Status must be 'sent' or 'opened'
- Redirect to gallery login with email pre-filled

---

## 📧 Email Template Design

### Subject Line:
```
📸 You're invited to view {Gallery Title} by {Photographer Name}
```

### Email Body (HTML):

```html
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { text-align: center; padding: 30px 0; }
        .content { background: #f9f9f9; padding: 30px; border-radius: 8px; }
        .button { 
            display: inline-block; 
            padding: 15px 30px; 
            background: #3B82F6; 
            color: white; 
            text-decoration: none; 
            border-radius: 6px;
            font-weight: bold;
        }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📸 New Gallery Invitation</h1>
        </div>
        
        <div class="content">
            <p>Hi {{customer_name}},</p>
            
            <p>{{photographer_name}} has shared a photo gallery with you!</p>
            
            <h2>{{gallery_title}}</h2>
            
            {{#if gallery_description}}
            <p>{{gallery_description}}</p>
            {{/if}}
            
            <p><strong>{{photo_count}}</strong> photos are ready for you to view{{#if allow_downloads}} and download{{/if}}.</p>
            
            <p style="text-align: center; margin: 30px 0;">
                <a href="{{invitation_url}}" class="button">View Gallery</a>
            </p>
            
            <p style="font-size: 12px; color: #666;">
                Or copy this link: <br>
                <a href="{{invitation_url}}">{{invitation_url}}</a>
            </p>
            
            {{#if expires_at}}
            <p style="font-size: 12px; color: #666;">
                ⏰ This gallery expires on {{expires_at_formatted}}
            </p>
            {{/if}}
        </div>
        
        <div class="footer">
            <p>This invitation was sent by {{photographer_name}}</p>
            <p>If you have any questions, please reply to this email.</p>
            <p>&copy; {{year}} Photo Delivery System</p>
        </div>
    </div>
    
    <!-- Tracking pixel -->
    <img src="{{tracking_pixel_url}}" width="1" height="1" style="display:none;">
</body>
</html>
```

### Plain Text Version:
```
Hi {{customer_name}},

{{photographer_name}} has shared a photo gallery with you!

Gallery: {{gallery_title}}
{{#if gallery_description}}
{{gallery_description}}
{{/if}}

{{photo_count}} photos are ready for you to view{{#if allow_downloads}} and download{{/if}}.

View your gallery:
{{invitation_url}}

{{#if expires_at}}
This gallery expires on {{expires_at_formatted}}
{{/if}}

---
This invitation was sent by {{photographer_name}}
If you have any questions, please reply to this email.
```

---

## 🔄 User Flow

### Photographer Journey:

```
1. Navigate to gallery detail page
   ↓
2. Click "Manage Access" button
   ↓
3. See list of customers with access
   ↓
4. Click "Send Invitation" button next to customer
   ↓
5. [Optional] Customize invitation message
   ↓
6. Click "Send"
   ↓
7. See confirmation: "Invitation sent to customer@email.com"
   ↓
8. See invitation status: "Sent ✓" with timestamp
```

### Customer Journey:

```
1. Receive email notification
   ↓
2. Open email
   [Backend tracks: opened_at, open_count++]
   ↓
3. Click "View Gallery" button
   [Backend tracks: clicked, click_count++]
   ↓
4. Redirect to: /gallery/invite/{token}
   ↓
5. Backend validates token
   ↓
6. Redirect to: /gallery/login?email={customer_email}&g={gallery_id}
   [Backend tracks: accessed_at, status = 'accessed']
   ↓
7. Email pre-filled in login form
   ↓
8. Customer enters email (or uses pre-filled)
   ↓
9. OTP verification
   ↓
10. Access gallery
```

---

## 🛠️ Implementation Tasks

### Phase 1: Backend - Email Service (2-3 hours)

**Files to create/modify:**

1. **Migration:**
   - `database/migrations/xxxx_create_gallery_invitations_table.php`

2. **Model:**
   - `app/Models/GalleryInvitation.php`

3. **Email Service:**
   - `app/Services/EmailService.php`

4. **Email Template:**
   - `resources/views/emails/gallery-invitation.blade.php`

5. **Controller:**
   - `app/Http/Controllers/Photographer/InvitationController.php`

6. **Routes:**
   - Add to `routes/api.php`

**Endpoints:**
```php
// Photographer routes
POST   /photographer/galleries/{gallery}/invitations/send
POST   /photographer/galleries/{gallery}/invitations/{invitation}/resend
GET    /photographer/galleries/{gallery}/invitations
DELETE /photographer/galleries/{gallery}/invitations/{invitation}

// Public routes (for invitation redemption)
GET    /gallery/invite/{token}
GET    /gallery/invite/{token}/track-open
```

### Phase 2: Frontend - Invitation UI (2-3 hours)

**Files to create/modify:**

1. **Components:**
   - `frontend/src/features/photographer/invitations/SendInvitationModal.tsx`
   - `frontend/src/features/photographer/invitations/InvitationList.tsx`
   - `frontend/src/features/photographer/invitations/InvitationStatusBadge.tsx`

2. **API Client:**
   - `frontend/src/features/photographer/invitations/api.ts`

3. **Modify Existing:**
   - `frontend/src/features/photographer/galleries/ManageAccessModal.tsx`
     - Add "Send Invitation" button
     - Show invitation status

4. **Customer Route Handler:**
   - `frontend/src/features/customer/InvitationRedirectPage.tsx`
     - Handle `/gallery/invite/{token}` route
     - Validate token
     - Redirect to login with email

### Phase 3: Email Provider Setup (1 hour)

**Options:**

**Option A: Mailtrap (Recommended for Development)**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="Photo Delivery System"
```

**Option B: Gmail (Simple for Testing)**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_gmail@gmail.com
MAIL_PASSWORD=your_app_password
MAIL_ENCRYPTION=tls
```

**Option C: SendGrid (Production)**
```env
MAIL_MAILER=sendgrid
SENDGRID_API_KEY=your_sendgrid_api_key
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="Photo Delivery System"
```

**Option D: AWS SES (Production)**
```env
MAIL_MAILER=ses
AWS_ACCESS_KEY_ID=your_aws_key
AWS_SECRET_ACCESS_KEY=your_aws_secret
AWS_DEFAULT_REGION=us-east-1
```

### Phase 4: Testing (1 hour)

**Test Cases:**

1. ✅ Send invitation to customer with access
2. ✅ Receive email in customer inbox
3. ✅ Click invitation link
4. ✅ Redirect to login with email pre-filled
5. ✅ Complete OTP flow
6. ✅ Access gallery successfully
7. ✅ Track invitation status (sent → opened → accessed)
8. ✅ Resend invitation works
9. ✅ Expired invitation shows error
10. ✅ Invalid token shows error

---

## 📝 API Specifications

### 1. Send Invitation

**Endpoint:** `POST /api/photographer/galleries/{gallery}/invitations/send`

**Request:**
```json
{
  "customer_id": 2,
  "custom_message": "Hi! Your wedding photos are ready!",
  "expires_in_days": 30
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "invitation": {
      "id": 1,
      "gallery_id": 5,
      "customer_id": 2,
      "recipient_email": "customer@email.com",
      "recipient_name": "John Doe",
      "invitation_token": "abc123...",
      "invitation_url": "https://yourdomain.com/gallery/invite/abc123",
      "status": "sent",
      "sent_at": "2024-01-15T10:30:00Z",
      "expires_at": "2024-02-15T10:30:00Z"
    }
  },
  "message": "Invitation sent successfully to customer@email.com"
}
```

### 2. List Invitations

**Endpoint:** `GET /api/photographer/galleries/{gallery}/invitations`

**Response:**
```json
{
  "success": true,
  "data": {
    "invitations": [
      {
        "id": 1,
        "customer": {
          "id": 2,
          "name": "John Doe",
          "email": "customer@email.com"
        },
        "status": "accessed",
        "sent_at": "2024-01-15T10:30:00Z",
        "opened_at": "2024-01-15T11:00:00Z",
        "accessed_at": "2024-01-15T11:05:00Z",
        "open_count": 2,
        "click_count": 1
      }
    ]
  }
}
```

### 3. Resend Invitation

**Endpoint:** `POST /api/photographer/galleries/{gallery}/invitations/{invitation}/resend`

**Response:**
```json
{
  "success": true,
  "message": "Invitation resent successfully"
}
```

### 4. Redeem Invitation (Customer)

**Endpoint:** `GET /api/gallery/invite/{token}`

**Response:**
```json
{
  "success": true,
  "data": {
    "redirect_url": "/gallery/login?email=customer@email.com&g=5",
    "gallery": {
      "id": 5,
      "title": "Wedding Photos 2024"
    },
    "customer_email": "customer@email.com"
  }
}
```

---

## 🎨 UI Design

### Manage Access Modal - With Invitations

```
┌─────────────────────────────────────────────────┐
│  Manage Access - Wedding Photos 2024            │
├─────────────────────────────────────────────────┤
│                                                 │
│  Customers with Access:                         │
│                                                 │
│  ┌───────────────────────────────────────────┐ │
│  │ 👤 John Doe                               │ │
│  │    john@email.com                         │ │
│  │    Status: Active                         │ │
│  │                                           │ │
│  │    Invitation: ✓ Sent Jan 15, 10:30 AM   │ │
│  │    Last opened: Jan 15, 11:00 AM          │ │
│  │                                           │ │
│  │    [Resend Invitation] [Revoke Access]    │ │
│  └───────────────────────────────────────────┘ │
│                                                 │
│  ┌───────────────────────────────────────────┐ │
│  │ 👤 Sarah Smith                            │ │
│  │    sarah@email.com                        │ │
│  │    Status: Active                         │ │
│  │                                           │ │
│  │    Invitation: Not sent                   │ │
│  │                                           │ │
│  │    [Send Invitation]  [Revoke Access]     │ │
│  └───────────────────────────────────────────┘ │
│                                                 │
│  [Grant Access to Another Customer]             │
│                                                 │
│  [Close]                                        │
└─────────────────────────────────────────────────┘
```

### Send Invitation Modal

```
┌─────────────────────────────────────────────────┐
│  Send Invitation                           [×]  │
├─────────────────────────────────────────────────┤
│                                                 │
│  Sending invitation to:                         │
│                                                 │
│  👤 John Doe                                    │
│  ✉️  john@email.com                             │
│                                                 │
│  Gallery: Wedding Photos 2024                   │
│  Photos: 25 photos                              │
│  Downloads: Enabled                             │
│                                                 │
│  ─────────────────────────────────────────────  │
│                                                 │
│  Custom Message (Optional):                     │
│  ┌─────────────────────────────────────────┐   │
│  │ Hi John! Your wedding photos are ready. │   │
│  │ I hope you love them!                   │   │
│  │                                         │   │
│  └─────────────────────────────────────────┘   │
│                                                 │
│  Invitation expires in:                         │
│  ○ 7 days                                       │
│  ○ 14 days                                      │
│  ● 30 days (Recommended)                        │
│  ○ 60 days                                      │
│  ○ Never                                        │
│                                                 │
│  ─────────────────────────────────────────────  │
│                                                 │
│  [Cancel]           [Send Invitation]           │
│                                                 │
└─────────────────────────────────────────────────┘
```

### Invitation Status Badges

```css
Sent:     [📧 Sent]           - Blue background
Opened:   [👁️ Opened]         - Green background
Accessed: [✓ Accessed]        - Dark green background
Failed:   [❌ Failed]         - Red background
Pending:  [⏳ Pending]        - Gray background
```

---

## 📊 Tracking & Analytics

### Invitation Metrics:

1. **Send Rate**
   - Total invitations sent
   - Per gallery
   - Per customer

2. **Open Rate**
   - % of invitations opened
   - Time to open (from send to open)
   - Multiple opens

3. **Click Rate**
   - % of invitations clicked
   - Time to click

4. **Conversion Rate**
   - % that completed OTP and accessed gallery
   - Time from send to access

5. **Failure Rate**
   - Bounced emails
   - Failed sends
   - Reasons for failure

### Dashboard Display:

```
┌─────────────────────────────────────┐
│  Invitation Analytics               │
├─────────────────────────────────────┤
│                                     │
│  Total Sent:        45              │
│  Opened:            38 (84%)        │
│  Accessed:          32 (71%)        │
│  Failed:            2 (4%)          │
│                                     │
│  Avg Time to Open:  2.5 hours       │
│  Avg Time to Access: 4.1 hours      │
│                                     │
└─────────────────────────────────────┘
```

---

## 🔧 Configuration

### Environment Variables:

```env
# Email Configuration
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="Photo Delivery System"

# Invitation Settings
INVITATION_EXPIRES_DAYS=30
INVITATION_TRACK_OPENS=true
INVITATION_TRACK_CLICKS=true

# Frontend URL (for email links)
FRONTEND_URL=http://localhost:5173
```

---

## ✅ Success Criteria

After implementation:

1. ✅ Photographer can send invitations from UI
2. ✅ Customer receives professional email
3. ✅ Email link redirects to login with email pre-filled
4. ✅ Invitation status tracked (sent/opened/accessed)
5. ✅ Can resend invitations
6. ✅ Expired invitations show error message
7. ✅ Invalid tokens show error
8. ✅ Email tracking works (opens, clicks)
9. ✅ Works with existing shareable link feature
10. ✅ No breaking changes to existing functionality

---

## 🚀 Rollout Plan

### Development Environment:
1. Use Mailtrap for email testing
2. Test all flows thoroughly
3. Verify tracking works

### Staging Environment:
1. Use real email provider (SendGrid/SES)
2. Test with real email addresses
3. Verify deliverability

### Production:
1. Enable email sending
2. Monitor invitation send/open/access rates
3. Watch for bounce/failure rates

---

## 📈 Future Enhancements

1. **Bulk Invitations**
   - Send to multiple customers at once
   - CSV import for email list

2. **Email Templates**
   - Multiple template options
   - Custom branding
   - Template editor

3. **Scheduled Sending**
   - Schedule invitation for specific time
   - Auto-remind before expiry

4. **Advanced Analytics**
   - Detailed open/click tracking
   - Heatmaps
   - A/B testing templates

5. **Integration**
   - Webhook on invitation events
   - Zapier integration
   - Calendar invites

---

## 💰 Cost Estimate

### Email Provider Costs:

**Mailtrap (Development):**
- Free: 500 emails/month
- Perfect for testing

**SendGrid:**
- Free: 100 emails/day
- Paid: $19.95/month for 50K emails

**AWS SES:**
- $0.10 per 1,000 emails
- Very cost-effective

**Gmail:**
- Free but limited (500 emails/day)
- Not recommended for production

---

## 🎯 Recommendation

**Start with:** Mailtrap for development → SendGrid free tier for production

**Implementation Time:** 6-8 hours total
- Backend: 3-4 hours
- Frontend: 2-3 hours
- Testing: 1 hour

**Priority:** Medium (Nice to have, shareable links work well for now)

---

**Ready to implement? Let me know and I'll start building!** 🚀
