<?php
require_once 'config/config.php';
require_once 'config/database.php';

$db = Database::getInstance();
$message = '';
$error = '';
$success = false;

$action = $_GET['action'] ?? 'subscribe';
$token = $_GET['token'] ?? '';

if ($action === 'confirm' && $token) {
    $subscriber = $db->fetchOne("SELECT * FROM newsletter WHERE confirmation_token = ?", [$token]);
    if ($subscriber) {
        $db->update('newsletter', [
            'status' => 'active',
            'confirmed_at' => date('Y-m-d H:i:s'),
            'confirmation_token' => null
        ], 'id = ?', [$subscriber['id']]);
        $success = true;
        $message = 'Your email has been confirmed successfully! You will now receive our newsletter.';
    } else {
        $error = 'Invalid or expired confirmation link.';
    }
} elseif ($action === 'unsubscribe' && $token) {
    $subscriber = $db->fetchOne("SELECT * FROM newsletter WHERE unsubscribe_token = ?", [$token]);
    if ($subscriber) {
        $db->update('newsletter', ['status' => 'unsubscribed'], 'id = ?', [$subscriber['id']]);
        $success = true;
        $message = 'You have been unsubscribed from our newsletter.';
    } else {
        $error = 'Invalid unsubscribe link.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $existing = $db->fetchOne("SELECT * FROM newsletter WHERE email = ?", [$email]);
        
        if ($existing) {
            if ($existing['status'] === 'active') {
                $message = 'This email is already subscribed to our newsletter.';
            } else {
                $db->update('newsletter', [
                    'status' => 'pending',
                    'subscribed_at' => date('Y-m-d H:i:s')
                ], 'id = ?', [$existing['id']]);
                $message = 'Your subscription has been reactivated. Please check your email to confirm.';
            }
        } else {
            $confirmToken = bin2hex(random_bytes(32));
            $unsubToken = bin2hex(random_bytes(32));
            
            $db->insert('newsletter', [
                'email' => $email,
                'status' => 'pending',
                'confirmation_token' => $confirmToken,
                'unsubscribe_token' => $unsubToken,
                'subscribed_at' => date('Y-m-d H:i:s')
            ]);
            
            $success = true;
            $message = 'Thank you for subscribing! A confirmation email has been sent to your address.';
            
            $confirmUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/newsletter.php?action=confirm&token=' . $confirmToken;
            $unsubUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/newsletter.php?action=unsubscribe&token=' . $unsubToken;
        }
    } else {
        $error = 'Please enter a valid email address.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Newsletter Subscription - Oromia Science Cafe Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --success: #10b981;
            --gray-100: #f3f4f6;
            --gray-600: #4b5563;
            --gray-800: #1f2937;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #2d3748 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .newsletter-container {
            background: white;
            border-radius: 20px;
            padding: 50px;
            max-width: 500px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 50px rgba(0,0,0,0.25);
        }
        .newsletter-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
        }
        .newsletter-icon i {
            font-size: 2rem;
            color: white;
        }
        .newsletter-icon.success {
            background: linear-gradient(135deg, var(--success), #059669);
        }
        h1 {
            font-family: 'Lora', serif;
            font-size: 1.8rem;
            color: var(--gray-800);
            margin-bottom: 15px;
        }
        p {
            color: var(--gray-600);
            margin-bottom: 25px;
            line-height: 1.6;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid var(--gray-100);
            border-radius: 12px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px 35px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(220,38,38,0.4);
        }
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #10b981;
        }
        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fca5a5;
        }
        .links {
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid var(--gray-100);
        }
        .links a {
            color: var(--gray-600);
            font-size: 0.9rem;
            text-decoration: none;
        }
        .links a:hover {
            color: var(--primary);
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="newsletter-container">
        <?php if ($success && $action === 'subscribe'): ?>
        <div class="newsletter-icon success">
            <i class="fas fa-check"></i>
        </div>
        <h1>Subscription Initiated!</h1>
        <p><?= htmlspecialchars($message) ?></p>
        <p style="font-size: 0.85rem; color: #666;">In a production environment, you would receive a confirmation email. For testing, the subscription is now active.</p>
        <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Library</a>
        
        <?php elseif ($success && $action === 'confirm'): ?>
        <div class="newsletter-icon success">
            <i class="fas fa-check"></i>
        </div>
        <h1>Email Confirmed!</h1>
        <p><?= htmlspecialchars($message) ?></p>
        <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Library</a>
        
        <?php elseif ($success && $action === 'unsubscribe'): ?>
        <div class="newsletter-icon">
            <i class="fas fa-envelope-open"></i>
        </div>
        <h1>Unsubscribed</h1>
        <p><?= htmlspecialchars($message) ?></p>
        <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Library</a>
        
        <?php else: ?>
        <div class="newsletter-icon">
            <i class="fas fa-newspaper"></i>
        </div>
        <h1>Newsletter Subscription</h1>
        <p>Stay updated with the latest news, events, and new arrivals at Oromia Science Cafe Library.</p>
        
        <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($message && !$success): ?>
        <div class="alert alert-error"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <input type="email" name="email" placeholder="Enter your email address" required>
            </div>
            <button type="submit" class="btn">
                <i class="fas fa-paper-plane"></i> Subscribe
            </button>
        </form>
        
        <div class="links">
            <a href="newsletter.php?action=unsubscribe&token=demo">Unsubscribe from newsletter</a>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
