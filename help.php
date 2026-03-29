<?php
require_once 'config/config.php';
require_once 'config/session.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help & FAQ - OSTSC Library</title>
    <meta name="description" content="Find answers to common questions about using OSTSC Library services">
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
        
        /* FAQ */
        .faq-section { padding: 80px 0; }
        .faq-categories {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 50px;
            flex-wrap: wrap;
        }
        .faq-cat-btn {
            padding: 12px 25px;
            background: var(--white);
            border: 2px solid var(--gray-200);
            border-radius: 30px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
        }
        .faq-cat-btn:hover, .faq-cat-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        .faq-item {
            background: var(--white);
            border-radius: var(--radius-lg);
            margin-bottom: 15px;
            box-shadow: var(--shadow-md);
            overflow: hidden;
            border: 2px solid transparent;
            transition: var(--transition);
        }
        .faq-item:hover { border-color: var(--primary-light); }
        .faq-question {
            padding: 25px 30px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition);
        }
        .faq-question:hover { background: var(--gray-100); }
        .faq-question i { color: var(--primary); transition: var(--transition); }
        .faq-item.open .faq-question i { transform: rotate(180deg); }
        .faq-answer {
            padding: 0 30px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s ease;
            color: var(--gray-600);
            line-height: 1.8;
        }
        .faq-item.open .faq-answer { padding: 0 30px 25px; max-height: 500px; }
        
        /* Help Cards */
        .help-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 60px;
        }
        .help-card {
            background: var(--white);
            padding: 40px 30px;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            text-align: center;
            border: 2px solid var(--gray-100);
            transition: var(--transition);
        }
        .help-card:hover { border-color: var(--primary); transform: translateY(-5px); }
        .help-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--dark), var(--primary));
            border-radius: 50%;
            margin: 0 auto 25px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .help-icon i { font-size: 2rem; color: white; }
        .help-card h3 { margin-bottom: 15px; color: var(--dark); }
        .help-card p { color: var(--gray-600); margin-bottom: 20px; }
        
        /* Footer */
        .footer { background: var(--dark); color: white; padding: 60px 0 20px; }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: 30px; }
        
        @media (max-width: 768px) {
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
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">Login</a>
                <?php endif; ?>
            </div>
            
            <button class="mobile-menu-toggle" onclick="document.querySelector('.nav').classList.toggle('mobile-active')">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <h1>Help & <span class="text-gradient">FAQ</span></h1>
            <p>Find answers to common questions about using our library</p>
        </div>
    </section>

    <section class="faq-section">
        <div class="container">
            <div class="faq-categories">
                <button class="faq-cat-btn active" data-category="all">All Questions</button>
                <button class="faq-cat-btn" data-category="account">Account & Membership</button>
                <button class="faq-cat-btn" data-category="borrowing">Borrowing</button>
                <button class="faq-cat-btn" data-category="rooms">Study Rooms</button>
                <button class="faq-cat-btn" data-category="digital">Digital Resources</button>
            </div>

            <div class="faq-item" data-category="account">
                <div class="faq-question">
                    <span>How do I become a library member?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    To become a member, click the "Sign Up" button on our website and complete the registration form. You'll need to agree to our circulation rules and provide your basic information. Once registered, you can immediately start using our digital resources and visit the library.
                </div>
            </div>

            <div class="faq-item" data-category="account">
                <div class="faq-question">
                    <span>How do I reset my password?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Click on "Forgot password?" on the login page and enter your email address. You'll receive instructions to reset your password.
                </div>
            </div>

            <div class="faq-item" data-category="account">
                <div class="faq-question">
                    <span>Is library membership free?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Yes, basic library membership is completely free for all users. Some premium services and extended borrowing privileges may have associated fees.
                </div>
            </div>

            <div class="faq-item" data-category="borrowing">
                <div class="faq-question">
                    <span>How many books can I borrow?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Standard members can borrow up to 5 books at a time. Researchers and students may have different limits. Contact our staff for more information about extended borrowing privileges.
                </div>
            </div>

            <div class="faq-item" data-category="borrowing">
                <div class="faq-question">
                    <span>How long can I keep borrowed books?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    The standard loan period is 14 days. You can renew books online if no one else has requested them. Overdue books may incur fines.
                </div>
            </div>

            <div class="faq-item" data-category="borrowing">
                <div class="faq-question">
                    <span>What happens if I return a book late?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Late returns incur a small fine per day. If a book is lost or significantly damaged, you may be charged the replacement cost plus processing fees.
                </div>
            </div>

            <div class="faq-item" data-category="rooms">
                <div class="faq-question">
                    <span>How do I reserve a study room?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Log in to your account, go to the Study Rooms page, and select your preferred room and time slot. Room reservations can be made up to 2 weeks in advance and are typically limited to 4 hours per day.
                </div>
            </div>

            <div class="faq-item" data-category="rooms">
                <div class="faq-question">
                    <span>Can I cancel my room reservation?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Yes, you can cancel your reservation at least 2 hours before your booking time through your account dashboard.
                </div>
            </div>

            <div class="faq-item" data-category="digital">
                <div class="faq-question">
                    <span>How do I access e-books and digital resources?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Log in to your account and visit the E-Resources section. Some resources are freely accessible, while others require a subscription. Our staff can help you access restricted resources.
                </div>
            </div>

            <div class="faq-item" data-category="digital">
                <div class="faq-question">
                    <span>Are the digital resources available 24/7?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Most of our digital resources are available 24/7 through our website. Some specialized databases may have access restrictions.
                </div>
            </div>

            <div class="help-grid">
                <div class="help-card">
                    <div class="help-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3>Email Support</h3>
                    <p>Send your questions to admin@ostsc.org.et</p>
                    <a href="mailto:admin@ostsc.org.et" class="btn btn-primary">Email Us</a>
                </div>
                <div class="help-card">
                    <div class="help-icon">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <h3>Phone Support</h3>
                    <p>Call us at +251 22 123 4567</p>
                    <a href="tel:+251221234567" class="btn btn-primary">Call Us</a>
                </div>
                <div class="help-card">
                    <div class="help-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3>Visit Us In Person</h3>
                    <p>Our staff is happy to help you at the library</p>
                    <a href="contact.php" class="btn btn-primary">Get Directions</a>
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

    <script>
        document.querySelectorAll('.faq-item .faq-question').forEach(q => {
            q.addEventListener('click', () => {
                q.parentElement.classList.toggle('open');
            });
        });

        document.querySelectorAll('.faq-cat-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.faq-cat-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                const cat = btn.dataset.category;
                document.querySelectorAll('.faq-item').forEach(item => {
                    if (cat === 'all' || item.dataset.category === cat) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>
