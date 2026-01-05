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
            color: #28a745;
            margin-top: 0;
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
        <h1>Password Changed Successfully</h1>
        <p>Hi <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>,</p>
        <p>This email confirms that your password has been successfully changed.</p>
        <div class="warning">
            <p><strong>If you did not make this change,</strong> please contact support immediately to secure your account.</p>
        </div>
        <p>For your security, we recommend:</p>
        <ul>
            <li>Using a unique password for your account</li>
            <li>Enabling two-factor authentication if available</li>
            <li>Never sharing your password with anyone</li>
        </ul>
        <div class="footer">
            <p><strong>Durham Axe League</strong><br>
            This is an automated email, please do not reply.</p>
        </div>
    </div>
</body>
</html>
