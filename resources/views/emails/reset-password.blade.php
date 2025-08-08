<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Reset Password</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9f9f9; margin: 0; padding: 0; }
        .container { background: #fff; padding: 20px; max-width: 400px; margin: 0 auto; }
        .header { font-size: 24px; font-weight: bold; margin-bottom: 15px; }
        .token { font-size: 36px; font-weight: bold; color: #333; margin: 20px 0; text-align: center; }
        .message { margin-bottom: 15px; line-height: 1.5; }
        .footer { color: #888; font-size: 12px; margin-top: 20px; text-align: center; }
        .button-container { margin-top: 20px; display: flex; justify-content: space-between; }
        .button { padding: 10px 15px; border-radius: 20px; border: 1px solid #ddd; background: #f9f9f9; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">Permintaan Reset Password</div>
        <div class="message">Anda telah meminta reset password. Gunakan token berikut untuk melanjutkan:</div>
        <div class="token">{{ $token }}</div>
        <div class="message">Token ini berlaku selama 15 menit. Abaikan email ini jika Anda tidak merasa melakukan permintaan reset password.</div>
        <div class="footer">&copy; {{ date('Y') }} Aplikasi Anda. All rights reserved.</div>
        <div class="button-container">
            <div class="button">Balas</div>
            <div class="button">Balas ke semua</div>
            <div class="button">Teruskan</div>
        </div>
    </div>
</body>
</html>
