<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/EmailVerification.php';

$verification = new EmailVerification();
$token = $_GET['token'] ?? '';

$result = $verification->verifyToken($token);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - OSTSC Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .verify-card { background: white; padding: 40px; border-radius: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); max-width: 500px; width: 90%; text-align: center; }
        .icon { font-size: 64px; margin-bottom: 20px; }
        .success .icon { color: #10b981; }
        .error .icon { color: #ef4444; }
        h1 { font-size: 1.5rem; margin-bottom: 16px; color: #1f2937; }
        p { color: #6b7280; margin-bottom: 24px; }
        .btn { display: inline-block; padding: 12px 32px; background: #dc2626; color: white; text-decoration: none; border-radius: 8px; font-weight: 500; transition: background 0.3s; }
        .btn:hover { background: #b91c1c; }
    </style>
</head>
<body>
    <div class="verify-card <?= $result['success'] ? 'success' : 'error' ?>">
        <?php if ($result['success']): ?>
            <div class="icon">✓</div>
            <h1>Email Verified!</h1>
            <p>Welcome<?= isset($result['name']) ? ', ' . htmlspecialchars($result['name']) : '' ?>! Your email has been verified successfully.</p>
            <a href="login.php" class="btn">Login to Your Account</a>
        <?php else: ?>
            <div class="icon">✗</div>
            <h1>Verification Failed</h1>
            <p><?= htmlspecialchars($result['error']) ?></p>
            <p>This link may have expired or already been used.</p>
            <a href="register.php" class="btn">Register Again</a>
        <?php endif; ?>
    </div>
</body>
</html>
