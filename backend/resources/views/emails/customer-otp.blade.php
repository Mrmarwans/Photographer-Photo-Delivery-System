<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Gallery Access Code</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f9f9f9;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            padding: 40px 30px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo {
            font-size: 24px;
            font-weight: 600;
            color: #1C1B19;
            margin-bottom: 10px;
        }
        h1 {
            font-size: 24px;
            color: #1C1B19;
            margin-bottom: 10px;
        }
        .greeting {
            font-size: 16px;
            color: #5E5A53;
            margin-bottom: 25px;
        }
        .otp-box {
            background-color: #F3EBDD;
            border: 2px solid #7A5C2E;
            border-radius: 8px;
            padding: 25px;
            text-align: center;
            margin: 30px 0;
        }
        .otp-code {
            font-size: 36px;
            font-weight: 700;
            letter-spacing: 8px;
            color: #1C1B19;
            font-family: 'Courier New', monospace;
        }
        .otp-label {
            font-size: 14px;
            color: #5E5A53;
            margin-top: 10px;
        }
        .expiry-notice {
            background-color: #FBF1DC;
            border-left: 4px solid #8A5A00;
            padding: 15px;
            margin: 25px 0;
            font-size: 14px;
            color: #5E5A53;
        }
        .instructions {
            font-size: 15px;
            color: #5E5A53;
            line-height: 1.8;
            margin: 20px 0;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #E4E1DB;
            font-size: 13px;
            color: #5E5A53;
            text-align: center;
        }
        .security-note {
            background-color: #F2F0EC;
            padding: 15px;
            border-radius: 6px;
            font-size: 13px;
            color: #5E5A53;
            margin-top: 25px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">{{ config('app.name') }}</div>
        </div>

        <h1>Your Gallery Access Code</h1>
        
        <p class="greeting">
            Hello {{ $customerName }},
        </p>

        <p class="instructions">
            You're receiving this email because you requested access to your private photo gallery. 
            Use the verification code below to complete your sign-in:
        </p>

        <div class="otp-box">
            <div class="otp-code">{{ $otp }}</div>
            <div class="otp-label">Your verification code</div>
        </div>

        <div class="expiry-notice">
            <strong>⏱ This code expires in {{ $expiryMinutes }} minutes</strong><br>
            Please enter it promptly to access your gallery.
        </div>

        <p class="instructions">
            If you didn't request this code, you can safely ignore this email. 
            Your gallery remains private and secure.
        </p>

        <div class="security-note">
            <strong>🔒 Security reminder:</strong> Never share this code with anyone. 
            Our team will never ask for your verification code via email, phone, or any other method.
        </div>

        <div class="footer">
            <p>
                This is an automated message from {{ config('app.name') }}.<br>
                Please do not reply to this email.
            </p>
        </div>
    </div>
</body>
</html>
