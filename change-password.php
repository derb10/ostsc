<?php
require_once 'config/config.php';
require_once 'config/session.php';
requireLogin();
require_once 'config/database.php';
$db = Database::getInstance();
$user_id = $_SESSION['user_id'];

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new_password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } else {
        $user = $db->fetchOne("SELECT password FROM users WHERE id = ?", [$user_id]);
        if (!$user || !password_verify($current_password, $user['password'])) {
            $error = 'Current password is incorrect.';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $db->update('users', ['password' => $hashed_password], 'id = ?', [$user_id]);
            $message = 'Password changed successfully!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Oromia Science Cafe Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --dark: #1f2937;
            --gray-600: #4b5563;
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --radius: 16px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--gray-100, #f3f4f6); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        h1, h2 { font-family: 'Lora', serif; font-weight: 700; }
        
        .password-card { background: white; padding: 40px; border-radius: var(--radius); box-shadow: var(--shadow); max-width: 450px; width: 90%; }
        .password-card h1 { text-align: center; margin-bottom: 10px; color: var(--dark); }
        .password-card .subtitle { text-align: center; color: var(--gray-600); margin-bottom: 30px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 500; margin-bottom: 8px; color: var(--gray-600); }
        .form-group input { width: 100%; padding: 14px 16px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 0.95rem; transition: border-color 0.2s; }
        .form-group input:focus { outline: none; border-color: var(--primary); }
        
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 14px 24px; border-radius: 10px; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: all 0.3s ease; border: none; width: 100%; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(220,38,38,0.4); }
        .btn-secondary { background: #e5e7eb; color: var(--gray-600); margin-top: 10px; }
        .btn-secondary:hover { background: #d1d5db; }
        
        .alert { padding: 16px 20px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #dcfce7; color: #10b981; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fef2f2; color: #ef4444; border: 1px solid #fecaca; }
        
        .password-requirements { font-size: 0.85rem; color: var(--gray-600); margin-top: 8px; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: var(--primary); text-decoration: none; }
    </style>
</head>
<body>
    <div class="password-card">
        <h1><i class="fas fa-key"></i> Change Password</h1>
        <p class="subtitle">Update your account password</p>
        
        <?php if ($message): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Current Password *</label>
                <input type="password" name="current_password" required placeholder="Enter current password">
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock-open"></i> New Password *</label>
                <input type="password" name="new_password" required placeholder="Enter new password" minlength="8">
                <p class="password-requirements"><i class="fas fa-info-circle"></i> Must be at least 8 characters long</p>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock-open"></i> Confirm New Password *</label>
                <input type="password" name="confirm_password" required placeholder="Confirm new password">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Password</button>
        </form>
        
        <a href="my-account.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to My Account</a>
    </div>
</body>
</html>
