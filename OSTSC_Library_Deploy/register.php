<?php
require_once 'config/config.php';
require_once 'config/session.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config/database.php';
    $db = Database::getInstance();
    
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $agree = isset($_POST['agree']);
    
    if (empty($name)) $errors[] = 'Name is required';
    if (empty($email)) $errors[] = 'Email is required';
    if (empty($password)) $errors[] = 'Password is required';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    if (!$agree) $errors[] = 'You must agree to the terms and conditions';
    
    $existing = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
    if ($existing) $errors[] = 'Email already registered';
    
    $photo_path = '';
    $id_card_path = '';
    $upload_dir = __DIR__ . '/uploads/';
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    if (!empty($_FILES['photo']['name'])) {
        $photo_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (in_array($photo_ext, ['jpg', 'jpeg', 'png'])) {
            $photo_path = 'uploads/photo_' . time() . '_' . basename($_FILES['photo']['name']);
            move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/' . $photo_path);
        } else {
            $errors[] = 'Photo must be JPG or PNG format';
        }
    }
    
    if (!empty($_FILES['id_card']['name'])) {
        $id_ext = strtolower(pathinfo($_FILES['id_card']['name'], PATHINFO_EXTENSION));
        if (in_array($id_ext, ['jpg', 'jpeg', 'png', 'pdf'])) {
            $id_card_path = 'uploads/idcard_' . time() . '_' . basename($_FILES['id_card']['name']);
            move_uploaded_file($_FILES['id_card']['tmp_name'], __DIR__ . '/' . $id_card_path);
        } else {
            $errors[] = 'ID Card must be JPG, PNG, or PDF format';
        }
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $db->insert('users', [
            'name' => $name,
            'email' => $email,
            'password' => $hashed_password,
            'phone' => $phone,
            'role' => 'member',
            'status' => 'active',
            'photo_path' => $photo_path,
            'id_card_path' => $id_card_path
        ]);
        
        header('Location: login.php?registered=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - OSTSC Library</title>
    <meta name="description" content="Create your OSTSC Library account and start exploring our collection">
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/enhancements.css">
    <style>
        :root {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --primary-light: #fef2f2;
            --secondary: #1e40af;
            --accent: #f59e0b;
            --dark: #1f2937;
            --light: #f8fafc;
            --white: #ffffff;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-400: #9ca3af;
            --gray-600: #4b5563;
            --gray-800: #1f2937;
            --text-muted: #6b7280;
            --shadow-sm: 0 1px 2px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.15);
            --shadow-xl: 0 25px 50px rgba(0,0,0,0.25);
            --radius: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
            --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--gray-100);
            color: var(--gray-800);
            line-height: 1.6;
            min-height: 100vh;
        }
        h1, h2, h3, h4, h5, h6 { font-family: 'Lora', serif; font-weight: 700; }
        
        /* Auth Layout */
        .auth-container {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }
        .auth-image {
            background: linear-gradient(135deg, var(--dark) 0%, var(--primary-dark) 100%);
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .auth-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .auth-image-content { position: relative; z-index: 1; color: white; }
        .auth-image h2 { font-size: 2.5rem; margin-bottom: 20px; }
        .auth-image p { font-size: 1.1rem; opacity: 0.9; margin-bottom: 30px; }
        .auth-features { list-style: none; }
        .auth-features li {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            font-size: 1rem;
        }
        .auth-features li i {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .auth-form-container {
            padding: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--white);
        }
        .auth-form-wrapper { width: 100%; max-width: 500px; }
        .auth-logo {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 40px;
        }
        .auth-logo-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--dark), var(--primary));
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .auth-logo-icon svg { width: 35px; height: 35px; }
        .auth-logo-text { font-family: 'Lora', serif; font-size: 1.5rem; font-weight: 700; color: var(--dark); }
        
        .form-title { font-size: 1.8rem; margin-bottom: 10px; color: var(--dark); }
        .form-subtitle { color: var(--gray-600); margin-bottom: 30px; }
        
        /* Form Styles */
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        /* Terms Box */
        .terms-box {
            background: var(--primary-light);
            padding: 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            max-height: 200px;
            overflow-y: auto;
            font-size: 0.9rem;
            border-left: 4px solid var(--primary);
        }
        .terms-box h4 { color: var(--dark); margin-bottom: 10px; }
        .terms-box ul { padding-left: 20px; margin-bottom: 15px; }
        .terms-box li { margin-bottom: 8px; color: var(--gray-600); }
        
        /* Checkbox */
        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 25px;
        }
        .checkbox-group input {
            width: auto;
            margin-top: 4px;
            cursor: pointer;
        }
        .checkbox-group label {
            font-size: 0.9rem;
            color: var(--gray-600);
            cursor: pointer;
        }
        .checkbox-group a { color: var(--primary); text-decoration: none; }
        
        /* Submit Button */
        .btn-submit {
            width: 100%;
            padding: 16px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-submit:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        /* Alert */
        .alert {
            padding: 15px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        
        /* Auth Links */
        .auth-links {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid var(--gray-200);
        }
        .auth-links a { color: var(--primary); text-decoration: none; font-weight: 600; }
        .auth-links a:hover { text-decoration: underline; }
        
        @media (max-width: 900px) {
            .auth-container { grid-template-columns: 1fr; }
            .auth-image { display: none; }
            .auth-form-container { padding: 40px 20px; }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-image">
            <div class="auth-image-content">
                <h2>Join Our Learning Community</h2>
                <p>Create an account to access our vast collection of books, digital resources, and more.</p>
                <ul class="auth-features">
                    <li><i class="fas fa-book-open"></i> Access over 100,000 books and resources</li>
                    <li><i class="fas fa-door-open"></i> Reserve study rooms online</li>
                    <li><i class="fas fa-calendar-alt"></i> Register for events and workshops</li>
                    <li><i class="fas fa-laptop"></i> Access digital resources 24/7</li>
                    <li><i class="fas fa-history"></i> Track your borrowing history</li>
                </ul>
            </div>
        </div>
        
        <div class="auth-form-container">
            <div class="auth-form-wrapper">
                <div class="auth-logo">
                    <img src="assets/images/logo.jpg" alt="OSTSC Library Logo" style="width:70px;height:70px;border-radius:12px;">
                    <span class="auth-logo-text">OSTSC Library</span>
                </div>
                
                <h2 class="form-title">Create an Account</h2>
                <p class="form-subtitle">Fill in your details to get started</p>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <div>
                            <?php foreach ($errors as $error): ?>
                                <p style="margin:0;"><?php echo htmlspecialchars($error); ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" placeholder="Enter your full name">
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" placeholder="+251 XX XXX XXXX">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" placeholder="your@email.com">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Password *</label>
                            <input type="password" name="password" required placeholder="Min. 6 characters">
                        </div>
                        <div class="form-group">
                            <label>Confirm Password *</label>
                            <input type="password" name="confirm_password" required placeholder="Confirm your password">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Passport Size Photo *</label>
                            <input type="file" name="photo" accept="image/*" required style="padding: 10px; background: var(--gray-100);">
                        </div>
                        <div class="form-group">
                            <label>ID Card Image *</label>
                            <input type="file" name="id_card" accept="image/*,.pdf" required style="padding: 10px; background: var(--gray-100);">
                        </div>
                    </div>
                    
                    <div class="terms-box">
                        <h4><i class="fas fa-gavel" style="margin-right:8px;"></i>Member's Duties to Borrow Books</h4>
                        <ul>
                            <li>A guarantee letter is required for book borrowing.</li>
                            <li>Members should return borrowed books timely.</li>
                            <li>Members should return the book in good condition.</li>
                            <li>If renewing, notify the library ahead of time.</li>
                            <li>Avoid food and drinks while reading borrowed books.</li>
                            <li>Don't unfold pages or write on borrowed books.</li>
                            <li>Keep books safe as your own property.</li>
                            <li>Lost or damaged books must be paid for.</li>
                        </ul>
                        <p><strong>I hereby agree and abide by the above circulation loan rules.</strong></p>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="agree" name="agree" required>
                        <label for="agree">I agree to the <a href="terms.php">Terms and Conditions</a> and <a href="privacy.php">Privacy Policy</a></label>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>
                
                <div class="auth-links">
                    Already have an account? <a href="login.php">Sign In</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
