# SMTP Email Configuration Guide

This guide explains how to configure SMTP email for the OTP (One-Time Password) authentication system.

## Overview

The Customer OTP Authentication system requires a working email service to send verification codes to customers. This guide covers configuration for popular SMTP providers.

---

## Gmail SMTP Configuration

### Step 1: Enable 2-Factor Authentication

1. Go to your Google Account: https://myaccount.google.com/
2. Navigate to **Security**
3. Enable **2-Step Verification** if not already enabled

### Step 2: Generate App Password

1. Go to: https://myaccount.google.com/apppasswords
2. Select **Mail** as the app
3. Select **Other (Custom name)** as the device
4. Enter a name like "Photographer Gallery System"
5. Click **Generate**
6. Copy the 16-character app password (remove spaces)

### Step 3: Configure `.env`

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-16-char-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@photographergallery.com"
MAIL_FROM_NAME="${APP_NAME}"
```

**Important**: Use the 16-character App Password, NOT your Gmail password!

---

## Mailtrap (Development/Testing)

Mailtrap is perfect for development and testing. It captures emails without sending them to real recipients.

### Setup

1. Sign up at: https://mailtrap.io/
2. Create an inbox
3. Copy SMTP credentials

### Configure `.env`

```env
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-mailtrap-username
MAIL_PASSWORD=your-mailtrap-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@photographergallery.com"
MAIL_FROM_NAME="${APP_NAME}"
```

---

## SendGrid

SendGrid is a production-ready email service with a generous free tier.

### Setup

1. Sign up at: https://sendgrid.com/
2. Create an API Key with **Mail Send** permissions
3. Verify a sender identity (single email or domain)

### Configure `.env`

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=your-sendgrid-api-key
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="verified-sender@yourdomain.com"
MAIL_FROM_NAME="${APP_NAME}"
```

**Note**: `MAIL_USERNAME` must be literally `apikey` (not your username).

---

## Mailgun

Mailgun provides reliable transactional email services.

### Setup

1. Sign up at: https://www.mailgun.com/
2. Add and verify your domain
3. Get SMTP credentials from the domain settings

### Configure `.env`

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailgun.org
MAIL_PORT=587
MAIL_USERNAME=postmaster@your-domain.mailgun.org
MAIL_PASSWORD=your-mailgun-smtp-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@your-domain.com"
MAIL_FROM_NAME="${APP_NAME}"
```

---

## Amazon SES

Amazon Simple Email Service is cost-effective for high-volume sending.

### Setup

1. Set up AWS account
2. Verify your sending domain in SES
3. Create SMTP credentials in SES console
4. Request production access (starts in sandbox mode)

### Configure `.env`

```env
MAIL_MAILER=smtp
MAIL_HOST=email-smtp.us-east-1.amazonaws.com
MAIL_PORT=587
MAIL_USERNAME=your-ses-smtp-username
MAIL_PASSWORD=your-ses-smtp-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="verified-sender@yourdomain.com"
MAIL_FROM_NAME="${APP_NAME}"
```

---

## Testing Your Configuration

### 1. Test Mail Configuration

```bash
php artisan tinker
```

Then run:

```php
Mail::raw('Test email from Photographer Gallery System', function ($message) {
    $message->to('your-test-email@example.com')
            ->subject('Test Email');
});
```

### 2. Check Laravel Logs

```bash
tail -f storage/logs/laravel.log
```

### 3. Test OTP Flow

Use the customer authentication endpoints:

```bash
# Request OTP
curl -X POST http://localhost:8000/api/customer/auth/request-otp \
  -H "Content-Type: application/json" \
  -d '{"email":"customer@example.com"}'
```

---

## Troubleshooting

### "Connection could not be established"

**Causes**:
- Incorrect SMTP host or port
- Firewall blocking outbound SMTP traffic
- Invalid credentials

**Solutions**:
- Verify SMTP host and port
- Check firewall rules (allow port 587 or 465)
- Confirm credentials are correct

### "Authentication failed"

**Causes**:
- Wrong username or password
- Using Gmail password instead of App Password
- 2FA not enabled (Gmail)

**Solutions**:
- Regenerate credentials
- Use App Password for Gmail
- Enable 2FA for Gmail

### "Sender address rejected"

**Causes**:
- `MAIL_FROM_ADDRESS` not verified with provider
- Domain not configured

**Solutions**:
- Verify sender email/domain with your provider
- Use verified sending address

### Emails Going to Spam

**Solutions**:
- Set up SPF, DKIM, and DMARC records for your domain
- Use a reputable SMTP service
- Avoid spam trigger words in subject/body
- Warm up your sending domain gradually

---

## Security Best Practices

### 1. Use Environment Variables

Never commit credentials to version control:

```bash
# Add to .gitignore
.env
```

### 2. Use App-Specific Passwords

For Gmail, always use App Passwords, never your main password.

### 3. Restrict From Address

Use a dedicated `noreply@` address for system emails.

### 4. Monitor Send Limits

Most providers have daily/monthly sending limits:
- Gmail App Password: 500/day
- SendGrid Free: 100/day
- Mailgun Free: 5,000/month

### 5. Enable SSL/TLS

Always use `MAIL_ENCRYPTION=tls` for secure transmission.

---

## Production Recommendations

For production environments:

1. **Use a Dedicated Email Service**: SendGrid, Mailgun, or Amazon SES
2. **Verify Your Domain**: Configure SPF, DKIM, and DMARC records
3. **Monitor Deliverability**: Track bounce rates and spam complaints
4. **Set Up Webhooks**: Handle bounces and complaints
5. **Queue Emails**: Use Laravel's queue system for reliability
6. **Enable Logging**: Monitor email sending in production

---

## Development vs Production

### Development

```env
MAIL_MAILER=log  # or use Mailtrap
```

Emails saved to `storage/logs/laravel.log` for debugging.

### Production

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
# ... production SMTP credentials
```

Use a reliable SMTP service with monitoring.

---

## Need Help?

- Laravel Mail Documentation: https://laravel.com/docs/mail
- Gmail App Passwords: https://support.google.com/accounts/answer/185833
- Mailtrap: https://mailtrap.io/
- SendGrid: https://docs.sendgrid.com/
- Mailgun: https://documentation.mailgun.com/

---

**Last Updated**: Phase 10 Implementation
