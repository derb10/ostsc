<?php
require_once 'config/config.php';
require_once 'config/session.php';

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? 'admin/dashboard.php' : 'index.php'));
    exit;
}

$error = '';
$expired = isset($_GET['expired']);
$locked_until = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config/database.php';
    $db = Database::getInstance();
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } elseif (isLoginLocked($email)) {
        $locked_until = getLoginLockoutRemaining($email);
        $error = "Account temporarily locked due to too many failed attempts. Please try again in {$locked_until} minute(s).";
    } else {
        $user = $db->fetchOne("SELECT * FROM users WHERE email = ?", [$email]);
        
        if ($user && password_verify($password, $user['password'])) {
            clearLoginAttempts($email);
            
            if ($user['status'] === 'suspended') {
                $error = 'Your account has been suspended.';
            } else {
                regenerateSession();
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['last_activity'] = time();
                $_SESSION['login_time'] = time();
                
                $db->query(
                    "INSERT INTO audit_log (user_id, action, table_name, details, ip_address) VALUES (?, 'login', 'users', ?, ?)",
                    [$user['id'], 'User logged in', $_SERVER['REMOTE_ADDR'] ?? 'unknown']
                );
                
                if ($remember) {
                    $token = bin2hex(32);
                    setcookie('remember_token', $token, time() + (86400 * 30), '/', '', false, true);
                    $db->update('users', ['reset_token' => $token], 'id = ?', [$user['id']]);
                }
                
                header('Location: ' . (isAdmin() ? 'admin/dashboard.php' : 'index.php'));
                exit;
            }
        } else {
            $attempts = recordFailedLogin($email);
            $remaining = getLoginAttemptsRemaining($email);
            
            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                $locked_until = getLoginLockoutRemaining($email);
                $error = "Account temporarily locked due to too many failed attempts. Please try again in {$locked_until} minute(s).";
                
                if (isset($user['id'])) {
                    $db->query(
                        "INSERT INTO audit_log (user_id, action, table_name, details, ip_address) VALUES (?, 'login_locked', 'users', ?, ?)",
                        [$user['id'], "Account locked after {$attempts} failed attempts", $_SERVER['REMOTE_ADDR'] ?? 'unknown']
                    );
                }
            } else {
                $error = "Invalid email or password. {$remaining} attempt(s) remaining before lockout.";
                
                if (isset($user['id'])) {
                    $db->query(
                        "INSERT INTO audit_log (user_id, action, table_name, details, ip_address) VALUES (?, 'login_failed', 'users', ?, ?)",
                        [$user['id'], "Failed login attempt ({$attempts})", $_SERVER['REMOTE_ADDR'] ?? 'unknown']
                    );
                }
            }
        }
    }
}

if (isset($_GET['expired'])) {
    $expired = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Oromia Science Cafe Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=5">
    <link rel="stylesheet" href="assets/css/enhancements.css?v=5">
    <style>
        :root {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --primary-light: #fef2f2;
            --accent: #f59e0b;
            --dark: #1f2937;
            --white: #ffffff;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-400: #9ca3af;
            --gray-600: #4b5563;
            --gray-800: #1f2937;
            --text-muted: #6b7280;
            --shadow: 0 25px 50px rgba(0,0,0,0.15);
            --radius: 16px;
            --radius-lg: 24px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, var(--dark) 0%, #374151 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .login-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            max-width: 1200px;
            gap: 60px;
            position: relative;
            z-index: 1;
        }

        .login-info {
            color: white;
            flex: 1;
            max-width: 450px;
        }

        .login-info h1 {
            font-family: 'Lora', serif;
            font-size: 3rem;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .login-info p {
            font-size: 1.1rem;
            opacity: 0.85;
            line-height: 1.7;
            margin-bottom: 30px;
        }

        .login-info-features {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .login-info-feature {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 1rem;
            opacity: 0.9;
        }

        .login-info-feature i {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.15);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 1.1rem;
        }

        .login-container {
            background: white;
            border-radius: var(--radius-lg);
            padding: 48px;
            width: 100%;
            max-width: 440px;
            box-shadow: var(--shadow);
            position: relative;
        }

        .login-logo {
            text-align: center;
            margin-bottom: 32px;
        }

        .login-logo-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(220, 38, 38, 0.3);
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .login-logo-icon svg {
            width: 44px;
            height: 44px;
            fill: white;
        }

        .login-logo h2 {
            font-family: 'Lora', serif;
            font-size: 1.75rem;
            color: var(--gray-800);
            margin-bottom: 8px;
        }

        .login-logo p {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
        }

        .alert-error {
            background: #fef2f2;
            color: #ef4444;
            border: 1px solid #fecaca;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.9rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper input {
            width: 100%;
            padding: 16px 16px 16px 50px;
            border: 2px solid var(--gray-200);
            border-radius: 12px;
            font-size: 1rem;
            transition: var(--transition);
            background: white;
        }

        .input-wrapper i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            font-size: 1.1rem;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            font-size: 0.9rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            color: var(--gray-600);
        }

        .remember-me input {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        .forgot-password {
            color: var(--primary);
            font-weight: 500;
        }

        .forgot-password:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 4px 14px rgba(220, 38, 38, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(220, 38, 38, 0.5);
        }

        .login-divider {
            display: flex;
            align-items: center;
            margin: 28px 0;
            color: var(--gray-400);
            font-size: 0.85rem;
        }

        .login-divider::before,
        .login-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--gray-200);
        }

        .login-divider span {
            padding: 0 16px;
        }

        .register-link {
            text-align: center;
            color: var(--gray-600);
            font-size: 0.95rem;
        }

        .register-link a {
            color: var(--primary);
            font-weight: 600;
        }

        .register-link a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .demo-box {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin-top: 28px;
        }

        .demo-box h4 {
            font-size: 0.85rem;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            opacity: 0.95;
        }

        .demo-box p {
            font-size: 0.9rem;
            margin: 6px 0;
            font-family: 'SF Mono', Monaco, monospace;
        }

        .demo-box code {
            background: rgba(255,255,255,0.15);
            padding: 3px 10px;
            border-radius: 4px;
        }

        .back-link {
            position: absolute;
            top: 24px;
            left: 24px;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            opacity: 0.9;
            transition: var(--transition);
        }

        .back-link:hover {
            opacity: 1;
            color: white;
        }

        @media (max-width: 1024px) {
            .login-wrapper {
                flex-direction: column;
                gap: 40px;
            }
            .login-info {
                text-align: center;
                max-width: 100%;
            }
            .login-info-features {
                align-items: center;
            }
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 32px 24px;
            }
            .login-logo h2 {
                font-size: 1.5rem;
            }
            .back-link {
                position: static;
                margin-bottom: 20px;
                justify-content: center;
            }
            body {
                padding-top: 80px;
            }
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-link">
        <i class="fas fa-arrow-left"></i> Back to Library
    </a>

    <div class="login-wrapper">
        <div class="login-info">
            <h1>Welcome to Oromia Science Cafe</h1>
            <p>Access your account to borrow books, reserve study rooms, and explore digital resources tailored for your learning journey.</p>
            <div class="login-info-features">
                <div class="login-info-feature">
                    <i class="fas fa-book-open"></i>
                    <span>Access <?= number_format(50000); ?>+ books and resources</span>
                </div>
                <div class="login-info-feature">
                    <i class="fas fa-door-open"></i>
                    <span>Book study rooms in advance</span>
                </div>
                <div class="login-info-feature">
                    <i class="fas fa-calendar-check"></i>
                    <span>Register for events and workshops</span>
                </div>
                <div class="login-info-feature">
                    <i class="fas fa-history"></i>
                    <span>Track your borrowing history</span>
                </div>
            </div>
        </div>

        <div class="login-container">
            <div class="login-logo">
                    <img src="assets/images/logo.jpg" alt="Oromia Science Cafe Library" style="width:80px;height:80px;border-radius:16px;margin-bottom:20px;">
                <h2>Welcome Back</h2>
                <p>Sign in to access your library account</p>
            </div>
            
            <?php if (isset($expired) && $expired): ?>
            <div class="alert alert-error" style="background:#fff3cd;color:#856404;border-color:#ffeeba;">
                <i class="fas fa-clock"></i>
                Your session has expired. Please login again.
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-wrapper">
                        <input type="email" name="email" placeholder="Enter your email" required autofocus value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <input type="password" name="password" placeholder="Enter your password" required>
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
                
                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember">
                        Remember me
                    </label>
                    <a href="forgot-password.php" class="forgot-password">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>
            
            <div class="login-divider">
                <span>or</span>
            </div>
            
            <p class="register-link">
                Don't have an account? <a href="register.php">Create one now</a>
            </p>
            
            <div class="demo-box">
                <h4><i class="fas fa-key"></i> Demo Credentials</h4>
                <p><strong>Admin:</strong> <code>admin@ostsc.org.et</code></p>
                <p><strong>Password:</strong> <code>admin123</code></p>
            </div>
        </div>
    </div>
</body>
</html>
