<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

$db = Database::getInstance();
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message_type = $_POST['message_type'] ?? 'feedback';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rating = intval($_POST['rating'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    
    if ($message && strlen($message) >= 10) {
        $db->insert('feedback', [
            'user_id' => $_SESSION['user_id'] ?? null,
            'name' => $name ?: null,
            'email' => $email ?: null,
            'message_type' => $message_type,
            'rating' => $rating ?: null,
            'message' => $message
        ]);
        $success = 'Thank you for your feedback! We appreciate your input and will use it to improve our services.';
    } else {
        $error = 'Please provide a message of at least 10 characters.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - OSTSC Library</title>
    <meta name="description" content="Share your feedback with OSTSC Library - Help us improve our services">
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
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--white);
            color: var(--gray-800);
            line-height: 1.6;
        }
        h1, h2, h3, h4, h5, h6 { font-family: 'Lora', serif; font-weight: 700; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            border: none;
            cursor: pointer;
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-2px); }
        .btn-outline { background: transparent; border: 2px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background: var(--primary); color: white; }
        .section-title { font-size: 2.5rem; text-align: center; margin-bottom: 50px; }
        .section-title span { color: var(--primary); }
        .text-gradient {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Header */
        .top-bar {
            background: var(--dark);
            color: rgba(255,255,255,0.8);
            padding: 8px 0;
            font-size: 0.85rem;
            text-align: center;
        }
        .top-bar a { color: white; text-decoration: none; }
        .header {
            background: var(--white);
            box-shadow: var(--shadow-md);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        .logo-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--dark), var(--primary));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .logo-icon svg { width: 30px; height: 30px; }
        .logo-text { display: flex; flex-direction: column; }
        .logo-text .main { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; color: var(--dark); }
        .logo-text .main span { color: var(--primary); }
        .logo-text .sub { font-size: 0.75rem; color: var(--gray-600); }
        .nav { display: flex; gap: 5px; }
        .nav a {
            padding: 10px 18px;
            color: var(--gray-600);
            text-decoration: none;
            font-weight: 500;
            border-radius: 8px;
            transition: var(--transition);
        }
        .nav a:hover, .nav a.active { background: var(--primary-light); color: var(--primary); }
        .header-actions { display: flex; gap: 10px; }
        .mobile-menu-toggle { display: none; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--dark); }
        
        /* Hero */
        .hero {
            background: linear-gradient(135deg, var(--dark) 0%, var(--primary-dark) 100%);
            padding: 80px 0;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .hero h1 { font-size: 3rem; margin-bottom: 15px; position: relative; }
        .hero p { font-size: 1.2rem; opacity: 0.9; margin-bottom: 30px; position: relative; }
        
        /* Feedback */
        .feedback-wrapper { padding: 80px 0; }
        .feedback-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
        }
        
        /* Form */
        .feedback-form {
            background: var(--white);
            padding: 40px;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            border: 2px solid var(--gray-100);
        }
        .feedback-form h3 { font-size: 1.8rem; margin-bottom: 25px; color: var(--dark); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--dark); }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
            background: var(--white);
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
        }
        .form-group textarea { min-height: 150px; resize: vertical; }
        
        /* Rating Stars */
        .rating-stars {
            display: flex;
            gap: 10px;
            flex-direction: row-reverse;
        }
        .rating-stars input { display: none; }
        .rating-stars label {
            cursor: pointer;
            font-size: 2rem;
            color: var(--gray-200);
            transition: var(--transition);
        }
        .rating-stars input:checked ~ label,
        .rating-stars label:hover,
        .rating-stars label:hover ~ label {
            color: #f1c40f;
        }
        
        /* Guidelines */
        .feedback-guidelines {
            background: var(--primary-light);
            padding: 30px;
            border-radius: var(--radius-lg);
            margin-bottom: 20px;
        }
        .feedback-guidelines h4 { margin-bottom: 15px; color: var(--dark); font-size: 1.2rem; }
        .feedback-guidelines ul { padding-left: 20px; }
        .feedback-guidelines li { margin-bottom: 12px; color: var(--gray-600); }
        .contact-info {
            background: var(--gray-100);
            padding: 30px;
            border-radius: var(--radius-lg);
        }
        .contact-info h4 { margin-bottom: 15px; color: var(--dark); }
        .contact-info p { margin-bottom: 10px; color: var(--gray-600); }
        .contact-info a { color: var(--primary); text-decoration: none; }
        
        /* Alert */
        .alert {
            padding: 15px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        
        /* Footer */
        .footer { background: var(--dark); color: white; padding: 60px 0 20px; }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: 30px; }
        
        @media (max-width: 768px) {
            .feedback-grid { grid-template-columns: 1fr; }
            .nav { display: none; }
            .mobile-menu-toggle { display: block; }
            .header-actions { display: none; }
            .hero h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <i class="fas fa-university"></i> Government of Ethiopia - Digital Library | <a href="admin/">Staff Portal</a>
    </div>
    
    <header class="header">
        <div class="header-inner">
            <a href="index.php" class="logo">
                <img src="assets/images/logo.jpg" alt="OSTSC Library Logo" style="height:50px;border-radius:8px;">
                <div class="logo-text">
                    <span class="main">OSTSC <span>Library</span></span>
                    <span class="sub">Digital Library System</span>
                </div>
            </a>
            
            <nav class="nav">
                <a href="index.php">Home</a>
                <a href="opac.php">Catalog</a>
                <a href="eresources.php">E-Resources</a>
                <a href="events.php">Events</a>
                <a href="rooms.php">Study Rooms</a>
                <a href="about.php">About</a>
                <a href="contact.php">Contact</a>
            </nav>
            
            <div class="header-actions">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="admin/dashboard.php" class="btn btn-outline">Dashboard</a>
                    <a href="logout.php" class="btn btn-primary">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
            </div>
            
            <button class="mobile-menu-toggle" onclick="document.querySelector('.nav').classList.toggle('mobile-active')">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <h1>Share Your <span class="text-gradient">Feedback</span></h1>
            <p>Your feedback helps us improve our library services</p>
        </div>
    </section>

    <section class="feedback-wrapper">
        <div class="container">
            <div class="feedback-grid">
                <div class="feedback-form">
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <h3>Send Us Your Feedback</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Message Type *</label>
                            <select name="message_type" required>
                                <option value="feedback">General Feedback</option>
                                <option value="suggestion">Suggestion</option>
                                <option value="complaint">Complaint</option>
                            </select>
                        </div>
                        
                        <?php if (!isset($_SESSION['user_id'])): ?>
                        <div class="form-group">
                            <label>Your Name (Optional)</label>
                            <input type="text" name="name" placeholder="Enter your name">
                        </div>
                        <div class="form-group">
                            <label>Your Email (Optional)</label>
                            <input type="email" name="email" placeholder="Enter your email">
                        </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label>Overall Rating (Optional)</label>
                            <div class="rating-stars">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>">
                                    <label for="star<?php echo $i; ?>">&#9733;</label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Message * (Minimum 10 characters)</label>
                            <textarea name="message" required minlength="10" maxlength="2000" placeholder="Share your experience, suggestions, or concerns..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width:100%;">
                            <i class="fas fa-paper-plane"></i> Submit Feedback
                        </button>
                    </form>
                    
                    <div style="margin-top:20px;">
                        <a href="feedback-public.php" class="btn btn-outline" style="border-color:var(--dark);color:var(--dark);">
                            <i class="fas fa-comments"></i> View Public Feedback
                        </a>
                    </div>
                </div>
                
                <div>
                    <div class="feedback-guidelines">
                        <h4><i class="fas fa-lightbulb" style="color:var(--primary);margin-right:10px;"></i>Feedback Guidelines</h4>
                        <ul>
                            <li>Be specific about your experience</li>
                            <li>Suggest improvements when possible</li>
                            <li>Keep feedback constructive and respectful</li>
                            <li>Include any specific services or areas</li>
                        </ul>
                    </div>
                    
                    <div class="contact-info">
                        <h4><i class="fas fa-address-book" style="color:var(--primary);margin-right:10px;"></i>Other Ways to Reach Us</h4>
                        <p><i class="fas fa-envelope" style="color:var(--primary);margin-right:10px;"></i>Email: <a href="mailto:admin@ostsc.org.et">admin@ostsc.org.et</a></p>
                        <p><i class="fas fa-phone" style="color:var(--primary);margin-right:10px;"></i>Phone: +251 22 123 4567</p>
                        <p><i class="fas fa-map-marker-alt" style="color:var(--primary);margin-right:10px;"></i>Address: Adama, Oromia, Ethiopia</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> OSTSC Library. All Rights Reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
