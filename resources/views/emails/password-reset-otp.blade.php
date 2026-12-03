<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Reset OTP</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6;">
    <p>Dear {{ $userName }},</p>

    <p>We received a password reset request for your account.</p>

    <p>
        Your one-time password is:
        <strong style="font-size: 20px; letter-spacing: 2px;">{{ $otp }}</strong>
    </p>

    <p>This OTP will expire in {{ $expiresInMinutes }} minutes.</p>

    <p>If you did not request this change, you can ignore this email.</p>

    <p>Regards,<br>{{ $appName }}</p>
</body>
</html>