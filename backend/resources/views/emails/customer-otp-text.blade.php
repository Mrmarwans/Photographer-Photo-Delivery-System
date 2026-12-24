{{ config('app.name') }}

Your Gallery Access Code
=========================

Hello {{ $customerName }},

You're receiving this email because you requested access to your private photo gallery.

Your verification code is:

{{ $otp }}

This code expires in {{ $expiryMinutes }} minutes.

Please enter it promptly to access your gallery.

If you didn't request this code, you can safely ignore this email.
Your gallery remains private and secure.

---

SECURITY REMINDER: Never share this code with anyone. Our team will never 
ask for your verification code via email, phone, or any other method.

---

This is an automated message from {{ config('app.name') }}.
Please do not reply to this email.
