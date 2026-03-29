<?php
require_once 'config/config.php';
require_once 'config/session.php';
requireLogin();
require_once 'config/database.php';
$db = Database::getInstance();
$user_id = $_SESSION['user_id'];

$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['confirm_password'] ?? '';
    
    if (empty($name) || empty($email)) {
        $error = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (empty($password)) {
        $error = 'Password confirmation is required to save changes.';
    } else {
        $user_check = $db->fetchOne("SELECT password FROM users WHERE id = ?", [$user_id]);
        if (!$user_check || !password_verify($password, $user_check['password'])) {
            $error = 'Incorrect password. Please try again.';
        } else {
            $existing = $db->fetchOne("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $user_id]);
            if ($existing) {
                $error = 'Email is already in use by another account.';
            } else {
                $db->update('users', [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone
                ], 'id = ?', [$user_id]);
                
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $message = 'Profile updated successfully!';
                $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Oromia Science Cafe Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --dark: #1f2937;
            --gray-100: #f3f4f6;
            --gray-600: #4b5563;
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --radius: 16px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--gray-100); min-height: 100vh; padding: 60px 20px; }
        h1, h2 { font-family: 'Lora', serif; font-weight: 700; }
        
        .profile-container { max-width: 600px; margin: 0 auto; }
        .profile-card { background: white; padding: 40px; border-radius: var(--radius); box-shadow: var(--shadow); }
        .profile-card h1 { text-align: center; margin-bottom: 10px; color: var(--dark); }
        .profile-card .subtitle { text-align: center; color: var(--gray-600); margin-bottom: 30px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 500; margin-bottom: 8px; color: var(--gray-600); }
        .form-group input { width: 100%; padding: 14px 16px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 0.95rem; transition: border-color 0.2s; }
        .form-group input:focus { outline: none; border-color: var(--primary); }
        
        .security-section { background: var(--gray-100); padding: 20px; border-radius: 12px; margin-top: 30px; border: 1px solid #e5e7eb; }
        .security-section h3 { color: var(--dark); margin-bottom: 15px; font-size: 1rem; }
        .security-section p { font-size: 0.85rem; color: var(--gray-600); margin-bottom: 15px; }
        
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 14px 24px; border-radius: 10px; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: all 0.3s ease; border: none; width: 100%; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(220,38,38,0.4); }
        .btn-secondary { background: #e5e7eb; color: var(--gray-600); margin-top: 10px; }
        .btn-secondary:hover { background: #d1d5db; }
        
        .alert { padding: 16px 20px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #dcfce7; color: #10b981; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fef2f2; color: #ef4444; border: 1px solid #fecaca; }
        
        .back-link { display: block; text-align: center; margin-top: 20px; color: var(--primary); text-decoration: none; }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="profile-card">
            <h1><i class="fas fa-user-edit"></i> Edit Profile</h1>
            <p class="subtitle">Update your personal information</p>
            
            <?php if ($message): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Full Name *</label>
                    <input type="text" name="name" required value="<?= htmlspecialchars($user['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address *</label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Phone Number</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+251...">
                </div>
                
                <div class="security-section">
                    <h3><i class="fas fa-shield-alt"></i> Confirm Your Identity</h3>
                    <p>For security, please enter your password to confirm changes to your profile.</p>
                    <div class="form-group" style="margin-bottom:0;">
                        <label><i class="fas fa-lock"></i> Your Password *</label>
                        <input type="password" name="confirm_password" required placeholder="Enter password to confirm">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" style="margin-top:25px;"><i class="fas fa-save"></i> Save Changes</button>
            </form>
            
            <a href="my-account.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to My Account</a>
        </div>
    </div>
</body>
</html>
