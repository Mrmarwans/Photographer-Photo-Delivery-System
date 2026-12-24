# Shareable Gallery Links - User Guide

## Overview
Photographers can now share published galleries with customers using shareable links. The link can be copied and shared via WhatsApp, SMS, email, or any other messaging platform.

---

## Features

### 1. Share from Gallery Detail Page
When viewing a **published gallery**:
- **"Share Gallery"** button appears in the top action bar
- Click to copy the gallery link to clipboard
- Button shows **"Link Copied!"** confirmation for 2 seconds

### 2. Share from Galleries List
On the Galleries overview page:
- Published galleries show a **"Share Gallery"** button at the bottom of each card
- Click to copy without navigating to the gallery detail
- Button shows **"Link Copied!"** confirmation for 2 seconds

### 3. Link Preview in Gallery Detail
For published galleries, the shareable link is displayed directly in the green "Gallery is Published" info box:
- Shows the full URL
- **"Copy"** button for quick clipboard access
- Format: `https://yourdomain.com/gallery/login?g={galleryId}`

---

## How It Works

### For Photographers

1. **Publish the Gallery**
   - Navigate to gallery detail page
   - Click **"Publish Gallery"** button
   - Gallery status changes to "published"

2. **Copy the Share Link**
   - Click **"Share Gallery"** button (top action bar or info box)
   - Link is automatically copied to clipboard
   - Confirmation message appears

3. **Share with Customer**
   - Paste the link into WhatsApp, SMS, email, etc.
   - Send to your customer

### For Customers

1. **Receive Link**
   - Customer receives link from photographer
   - Format: `https://yourdomain.com/gallery/login?g=123`

2. **Access Gallery**
   - Click the link
   - Lands on login page with gallery pre-selected (via `?g=` parameter)
   - Enter email to receive OTP
   - Verify OTP code
   - View gallery photos

---

## Link Format

### Structure
```
https://yourdomain.com/gallery/login?g={galleryId}
```

### Example
```
https://localhost:5173/gallery/login?g=42
```

### Parameters
- `g` - Gallery ID (automatically included)
- When customer clicks this link, the gallery context is passed through the login flow

---

## Technical Details

### Gallery Status Requirements
- Link is only visible/shareable when gallery status = **"published"**
- Draft galleries do not show share buttons
- Link works as long as gallery remains published

### Clipboard API
- Uses modern `navigator.clipboard.writeText()` API
- Fallback: Shows alert with link if clipboard access fails
- Works in all modern browsers (Chrome, Firefox, Safari, Edge)

### Security
- Link does **not** bypass authentication
- Customer must still verify via OTP
- Access control rules still apply (gallery_access table)

---

## UI Locations

### 1. Gallery Detail Page - Top Action Bar
```
[Share Gallery] [Publish/Unpublish] [Edit] [Access] [Upload]
```

### 2. Gallery Detail Page - Published Info Box
```
✓ Gallery is Published
  This gallery is visible to customers with access.
  
  Shareable Link:
  [https://yourdomain.com/gallery/login?g=123] [Copy]
```

### 3. Galleries List Page - Gallery Card
```
┌─────────────────────────────┐
│ Gallery Title      [published]│
│ Description...              │
│ 📷 25 photos  👤 John Doe   │
│ 📅 Created Jan 15, 2024     │
├─────────────────────────────┤
│ [Share Gallery]             │
└─────────────────────────────┘
```

---

## Customer Journey with Shareable Link

```
Step 1: Photographer shares link
        ↓
Step 2: Customer clicks link → /gallery/login?g=123
        ↓
Step 3: Customer enters email
        ↓
Step 4: Customer receives OTP via email
        ↓
Step 5: Customer enters OTP code
        ↓
Step 6: Customer views gallery photos
        ↓
Step 7: Customer can download (if enabled)
```

---

## Comparison: Before vs After

### Before (Manual URL Sharing)
❌ Photographer had to manually construct URL  
❌ No clipboard integration  
❌ Required technical knowledge  
❌ Prone to typos  

### After (Shareable Link Feature)
✅ One-click copy to clipboard  
✅ Visual confirmation feedback  
✅ Link displayed in multiple locations  
✅ No technical knowledge needed  
✅ Error-free sharing  

---

## Future Enhancements (Not Yet Implemented)

Potential additions for later:
- QR code generation for link
- Short URL service integration
- Track link clicks/opens
- Send link directly via email from UI
- Bulk share to multiple customers
- Custom link expiration
- Link analytics dashboard

---

## Testing the Feature

### As Photographer:
1. Login to photographer account
2. Create/open a gallery
3. Publish the gallery
4. Click "Share Gallery" button
5. Verify clipboard has correct link
6. Try sharing from both gallery detail and galleries list

### As Customer:
1. Receive link from photographer
2. Click link in browser
3. Verify you land on `/gallery/login?g={id}`
4. Enter email and complete OTP flow
5. Verify you can view the correct gallery

---

## Notes

- **Gallery must be published** to show share buttons
- Link **does not expire** (unless gallery is unpublished)
- **Same access rules** apply - customer must have OTP verification
- Photographers can **unpublish** to revoke access anytime
- Link format is **user-friendly** for sharing via any channel

---

**Customer Frontend Workflow: 95% Complete**  
✅ Login page  
✅ OTP verification  
✅ Dashboard  
✅ Gallery view  
✅ Photo viewer  
✅ Shareable links  
⏳ Email invitations (future enhancement)
