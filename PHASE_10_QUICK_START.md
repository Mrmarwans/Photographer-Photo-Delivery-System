# Phase 10 — Quick Start Guide

## 🚀 Getting Started with Customer OTP Authentication

This guide helps you quickly set up and test the Customer OTP Authentication system.

---

## Prerequisites

- ✅ Phases 1-9 completed
- ✅ Backend running (`php artisan serve`)
- ✅ Frontend running (`npm run dev`)
- ✅ Database migrated
- ✅ At least one test customer created

---

## Step 1: Configure SMTP (5 minutes)

### Option A: Gmail (Quick Setup)

1. **Enable 2FA**: https://myaccount.google.com/security
2. **Generate App Password**: https://myaccount.google.com/apppasswords
3. **Update `backend/.env`**: 

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password-here
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@photographergallery.com"
MAIL_FROM_NAME="Photographer Gallery"
```

### Option B: Mailtrap (Development/Testing)

1. **Sign up**: https://mailtrap.io/ (free)
2. **Copy credentials** from inbox settings
3. **Update `backend/.env`**:

```env
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-mailtrap-username
MAIL_PASSWORD=your-mailtrap-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@photographergallery.com"
MAIL_FROM_NAME="Photographer Gallery"
```

**Mailtrap Advantage**: Emails captured in web interface, no real sending!

---

## Step 2: Create Test Customer (If needed)

If you don't have a test customer yet:

```bash
php artisan tinker
```

```php
$photographer = App\Models\User::where('role', 'photographer')->first();

$customerUser = App\Models\User::create([
    'name' => 'Test Customer',
    'email' => 'test@customer.com',
    'password' => bcrypt('password'),
    'role' => 'customer',
]);

App\Models\Customer::create([
    'photographer_id' => $photographer->id,
    'user_id' => $customerUser->id,
]);
```

---

## Step 3: Test the Flow (3 minutes)

### Manual Test

1. **Open browser**: http://localhost:5173/gallery/login

2. **Enter customer email**: `test@customer.com`

3. **Click "Send code"**

4. **Get OTP**:
   
   **If using Gmail**: Check your Gmail inbox
   
   **If using Mailtrap**: Go to https://mailtrap.io/ → Your Inbox → View email
   
   **Or check database**:
   ```sql
   SELECT * FROM otp_verifications 
   WHERE email = 'test@customer.com' 
   ORDER BY created_at DESC 
   LIMIT 1;
   ```

5. **Enter the 6-digit OTP**

6. **Success!** You should see:
   - Green checkmark
   - "You're verified" message
   - Auto-redirect to dashboard

---

## Step 4: Run Automated Tests

```bash
cd backend
php artisan test --filter=CustomerOtpAuthTest
```

**Expected Output:**
```
Tests:    8 passed (24 assertions)
Duration: ~21s
```

---

## Common Issues

### ❌ "SMTP Error: Could not authenticate"

**Fix**: 
- Gmail: Use App Password, not regular password
- Mailtrap: Copy credentials exactly from dashboard

### ❌ "No OTP found"

**Fix**: Email must exist in `customers` table. Create test customer (Step 2)

### ❌ "Invalid or expired OTP"

**Fix**: OTP expires in 5 minutes. Request a new one.

### ❌ "Too many OTP requests"

**Fix**: Rate limited. Wait 15 minutes or clear `otp_verifications` table

---

## Quick Database Checks

### View all OTPs
```sql
SELECT email, expires_at, attempts, verified_at 
FROM otp_verifications 
ORDER BY created_at DESC;
```

### Clear old OTPs
```sql
DELETE FROM otp_verifications 
WHERE created_at < NOW() - INTERVAL 1 DAY;
```

### Check customer exists
```sql
SELECT u.email, u.name, c.id as customer_id
FROM customers c
JOIN users u ON c.user_id = u.id
WHERE u.email = 'test@customer.com';
```

---

## API Testing with cURL

### Request OTP
```bash
curl -X POST http://localhost:8000/api/customer/auth/request-otp \
  -H "Content-Type: application/json" \
  -d '{"email":"test@customer.com"}'
```

### Verify OTP
```bash
curl -X POST http://localhost:8000/api/customer/auth/verify-otp \
  -H "Content-Type: application/json" \
  -d '{"email":"test@customer.com","otp":"123456"}'
```

---

## What to Test

✅ Valid email → OTP sent  
✅ Check email received (HTML + plain text)  
✅ Enter correct OTP → Success  
✅ Enter wrong OTP → Error with attempts remaining  
✅ Wait 5+ minutes → OTP expired error  
✅ Click "Resend code" → New OTP sent  
✅ Try resend immediately → Cooldown error (60s)  
✅ Dashboard shows customer name  
✅ Sign out → Token revoked  

---

## Next Steps

After confirming everything works:

1. **Review Phase 10 Report**: `PHASE_10_REPORT.md`
2. **Configure production SMTP**: See `backend/SMTP_SETUP.md`
3. **Ready for Phase 11**: Customer Gallery Access

---

## Need Help?

- **Full SMTP Guide**: `backend/SMTP_SETUP.md`
- **Complete Report**: `PHASE_10_REPORT.md`
- **Manual Test Script**: `backend/tests/manual_otp_test.sh`

---

**Phase 10 Status**: ✅ COMPLETE  
**Time to Test**: ~10 minutes  
**Next Phase**: Phase 11 — Customer Gallery Access
