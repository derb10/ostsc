<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

function sanitize($string) {
    return htmlspecialchars(trim($string), ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

if (isset($_GET['token'])) {
    // Password reset form
    $token = sanitize($_GET['token']);
    $db = Database::getInstance();
    
    // Check if token is valid
    $user = $db->fetchOne(
        "SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW()",
        [$token]
    );
    
    if (!$user) {
        $error = "Invalid or expired reset link. Please request a new one.";
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif ($password !== $confirm) {
            $error = "Passwords do not match.";
        } else {
            // Update password
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $db->update('users', [
                'password' => $hashed,
                'reset_token' => null,
                'reset_expires' => null
            ], 'id = ?', [$user['id']]);
            
            $message = "Password reset successfully! You can now login with your new password.";
        }
    }
} else {
    // Forgot password form - request reset link
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = sanitize($_POST['email'] ?? '');
        
        if (empty($email)) {
            $error = "Please enter your email address.";
        } else {
            $db = Database::getInstance();
            $user = $db->fetchOne("SELECT * FROM users WHERE email = ?", [$email]);
            
            if ($user) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                $db->update('users', [
                    'reset_token' => $token,
                    'reset_expires' => $expires
                ], 'id = ?', [$user['id']]);
                
                // In production, send email here
                // For demo, show the link
                $reset_link = SITE_URL . "/forgot-password.php?token=" . $token;
                
                $message = "Password reset link has been sent to your email.<br>";
                $message .= "<strong>Demo Mode:</strong> <a href='$reset_link'>Click here to reset password</a>";
            } else {
                // Don't reveal if email exists
                $message = "If an account exists with that email, a password reset link has been sent.";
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
    <title>Forgot Password - OSTSC Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin: 0;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            max-width: 450px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo svg {
            width: 80px;
            height: 80px;
        }
        .logo h1 {
            color: #1a1a1a;
            margin: 15px 0 5px;
            font-size: 1.5rem;
        }
        .logo p {
            color: #666;
            font-size: 0.9rem;
        }
        h2 {
            color: #1a1a1a;
            text-align: center;
            margin-bottom: 25px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            box-sizing: border-box;
        }
        .form-group input:focus {
            outline: none;
            border-color: #c41e3a;
        }
        .btn {
            width: 100%;
            padding: 14px;
            background: #c41e3a;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #a01830;
            transform: translateY(-2px);
        }
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .links {
            text-align: center;
            margin-top: 20px;
        }
        .links a {
            color: #c41e3a;
            text-decoration: none;
            font-weight: 500;
        }
        .links a:hover {
            text-decoration: underline;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #666;
            text-decoration: none;
        }
        .back-link:hover {
            color: #c41e3a;
        }
        .token-box {
            background: #fff3cd;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            word-break: break-all;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <svg viewBox="0 0 100 100">
                <rect x="5" y="5" width="90" height="30" fill="#1a1a1a"/>
                <rect x="5" y="35" width="90" height="30" fill="#c41e3a"/>
                <rect x="5" y="65" width="90" height="30" fill="#ffffff"/>
            </svg>
            <h1>OSTSC Library</h1>
            <p>Password Reset</p>
        </div>
        
        <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= $error ?>
        </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $message ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($token) && $user && empty($message)): ?>
        <h2>Set New Password</h2>
        <form method="POST">
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="password" required placeholder="Enter new password">
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required placeholder="Confirm new password">
            </div>
            <button type="submit" class="btn">
                <i class="fas fa-key"></i> Reset Password
            </button>
        </form>
        <?php elseif (empty($message)): ?>
        <h2>Reset Password</h2>
        <p style="color: #666; text-align: center; margin-bottom: 20px;">
            Enter your registered email address and we'll send you a link to reset your password.
        </p>
        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="Enter your email">
            </div>
            <button type="submit" class="btn">
                <i class="fas fa-paper-plane"></i> Send Reset Link
            </button>
        </form>
        <?php endif; ?>
        
        <a href="login.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Login
        </a>
    </div>
</body>
</html>
