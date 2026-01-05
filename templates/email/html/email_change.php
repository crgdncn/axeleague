<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        h1 {
            color: #007bff;
            margin-top: 0;
        }
        .button {
            display: inline-block;
            padding: 14px 28px;
            background-color: #007bff;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin: 20px 0;
        }
        .button:hover {
            background-color: #0056b3;
        }
        .link-container {
            margin: 20px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-left: 4px solid #007bff;
            word-wrap: break-word;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            font-size: 12px;
            color: #666;
        }
        .warning {
            padding: 12px;
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 4px;
            margin: 15px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Confirm Email Change</h1>
        <p>Hi <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>,</p>
        <p>You have requested to change your email address from <strong><?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?></strong> to <strong><?= htmlspecialchars($newEmail, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
        <p>Please verify your new email address by clicking the button below:</p>
        <p style="text-align: center;">
            <a href="<?= $verificationUrl ?>" class="button">Verify New Email Address</a>
        </p>
        <p>Or copy and paste this link into your browser:</p>
        <div class="link-container">
            <a href="<?= $verificationUrl ?>"><?= htmlspecialchars($verificationUrl, ENT_QUOTES, 'UTF-8') ?></a>
        </div>
        <div class="warning">
            <p><strong>Important:</strong> Your old email address (<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?>) will continue to work for login until you verify this new address.</p>
        </div>
        <p><strong>This verification link will expire in 24 hours.</strong></p>
        <p>If you didn't request this change, please contact support immediately.</p>
        <div class="footer">
            <p><strong>Durham Axe League</strong><br>
            This is an automated email, please do not reply.</p>
        </div>
    </div>
</body>
</html>
