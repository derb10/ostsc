<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

$db = Database::getInstance();
$stats = ['books' => 0, 'members' => 0, 'loans' => 0];
try {
    $stats['books'] = $db->fetchOne("SELECT COUNT(*) as c FROM books WHERE withdrawn = 0")['c'] ?? 0;
    $stats['members'] = $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE role = 'member'")['c'] ?? 0;
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - OSTSC Library</title>
    <meta name="description" content="Learn about OSTSC Library - Your gateway to knowledge with a vast collection of books, digital resources, and study spaces.">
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
        
        /* About Grid */
        .about-section { padding: 80px 0; }
        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
        }
        .about-image {
            background: linear-gradient(135deg, var(--dark), var(--primary));
            border-radius: 20px;
            padding: 60px;
            text-align: center;
            box-shadow: var(--shadow-xl);
        }
        .about-image svg { width: 150px; height: 150px; }
        .about-content h2 { font-size: 2.2rem; margin-bottom: 20px; color: var(--dark); }
        .about-content p { color: var(--gray-600); line-height: 1.8; margin-bottom: 20px; }
        .mission-box {
            background: var(--primary-light);
            padding: 30px;
            border-radius: 15px;
            border-left: 5px solid var(--primary);
            margin: 30px 0;
        }
        .mission-box h3 { margin-bottom: 15px; color: var(--dark); }
        .mission-box p { margin-bottom: 0; }
        
        /* Stats */
        .stats-section { background: var(--gray-100); padding: 60px 0; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
            text-align: center;
        }
        .stat-item {
            background: var(--white);
            padding: 30px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            transition: var(--transition);
        }
        .stat-item:hover { transform: translateY(-5px); box-shadow: var(--shadow-lg); }
        .stat-item i { font-size: 2.5rem; color: var(--primary); margin-bottom: 15px; }
        .stat-item h3 { font-size: 2.5rem; color: var(--dark); margin-bottom: 5px; }
        .stat-item p { color: var(--gray-600); }
        
        /* Values */
        .values-section { padding: 80px 0; }
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }
        .value-card {
            background: var(--white);
            padding: 40px 30px;
            border-radius: var(--radius-lg);
            text-align: center;
            box-shadow: var(--shadow-md);
            border: 2px solid transparent;
            transition: var(--transition);
        }
        .value-card:hover { border-color: var(--primary); transform: translateY(-5px); }
        .value-icon {
            width: 80px;
            height: 80px;
            background: var(--primary);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .value-icon svg { width: 40px; height: 40px; fill: white; }
        .value-card h3 { margin-bottom: 10px; color: var(--dark); }
        .value-card p { color: var(--gray-600); }
        
        /* Footer */
        .footer { background: var(--dark); color: white; padding: 60px 0 20px; }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: 30px; }
        
        @media (max-width: 768px) {
            .about-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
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
                <a href="about.php" class="active">About</a>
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
            <h1>About <span class="text-gradient">OSTSC Library</span></h1>
            <p>Gateway to Knowledge - Fostering Education, Research & Community Engagement</p>
        </div>
    </section>

    <section class="about-section">
        <div class="container">
            <div class="about-grid">
                <div class="about-image">
                    <svg viewBox="0 0 100 100">
                        <rect x="15" y="60" width="20" height="30" fill="#ffffff"/>
                        <rect x="40" y="45" width="20" height="45" fill="#ffffff"/>
                        <rect x="65" y="30" width="20" height="60" fill="#ffffff"/>
                        <circle cx="50" cy="20" r="15" fill="#ffffff"/>
                    </svg>
                    <h2 style="margin-top:30px;color:white;font-family:'Lora',serif;">Gateway to Knowledge</h2>
                </div>
                <div class="about-content">
                    <h2>Welcome to OSTSC Library</h2>
                    <p>
                        The Oromia Science and Technology Study Center (OSTSC) Library is a premier digital 
                        library dedicated to fostering education, research, and community engagement through 
                        access to information and learning resources.
                    </p>
                    <p>
                        Our mission is to provide equitable access to knowledge and support lifelong learning 
                        for all members of our community. We offer an extensive collection of books, 
                        digital resources, e-journals, and research databases.
                    </p>
                    
                    <div class="mission-box">
                        <h3><i class="fas fa-bullseye"></i> Our Mission</h3>
                        <p>
                            To inspire learning, advance knowledge, and strengthen our community by 
                            providing excellent library services and access to diverse resources.
                        </p>
                    </div>
                    
                    <h3 style="margin-bottom:15px;"><i class="fas fa-gift" style="color:var(--primary);margin-right:10px;"></i>What We Offer</h3>
                    <ul style="color:var(--gray-600);padding-left:20px;list-style:none;">
                        <li style="margin-bottom:10px;"><i class="fas fa-check" style="color:var(--primary);margin-right:10px;"></i>Over <?php echo number_format($stats['books']); ?> books across all subjects</li>
                        <li style="margin-bottom:10px;"><i class="fas fa-check" style="color:var(--primary);margin-right:10px;"></i>Digital resources and e-books</li>
                        <li style="margin-bottom:10px;"><i class="fas fa-check" style="color:var(--primary);margin-right:10px;"></i>Research databases and journals</li>
                        <li style="margin-bottom:10px;"><i class="fas fa-check" style="color:var(--primary);margin-right:10px;"></i>Study rooms for individual and group work</li>
                        <li style="margin-bottom:10px;"><i class="fas fa-check" style="color:var(--primary);margin-right:10px;"></i>Regular events, workshops, and programs</li>
                        <li><i class="fas fa-check" style="color:var(--primary);margin-right:10px;"></i>Children's section with age-appropriate materials</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="stats-section">
        <div class="container">
            <h2 class="section-title">Our <span>Impact</span></h2>
            <div class="stats-grid">
                <div class="stat-item">
                    <i class="fas fa-book-open"></i>
                    <h3><?php echo number_format($stats['books']); ?>+</h3>
                    <p>Books & Resources</p>
                </div>
                <div class="stat-item">
                    <i class="fas fa-users"></i>
                    <h3><?php echo number_format($stats['members']); ?>+</h3>
                    <p>Active Members</p>
                </div>
                <div class="stat-item">
                    <i class="fas fa-door-open"></i>
                    <h3>50+</h3>
                    <p>Study Rooms</p>
                </div>
                <div class="stat-item">
                    <i class="fas fa-calendar-star"></i>
                    <h3>200+</h3>
                    <p>Events Per Year</p>
                </div>
            </div>
        </div>
    </section>

    <section class="values-section">
        <div class="container">
            <h2 class="section-title">Our Core <span>Values</span></h2>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-icon">
                        <svg viewBox="0 0 24 24"><path d="M12 2l-5.5 9h11L12 2zm0 3.84L13.93 9h-3.87L12 5.84z"/></svg>
                    </div>
                    <h3>Knowledge</h3>
                    <p>We believe in the power of information to transform lives and communities.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93z"/></svg>
                    </div>
                    <h3>Access</h3>
                    <p>Equitable access to information for all members of our community.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                    </div>
                    <h3>Community</h3>
                    <p>Building a community of learners through engagement and collaboration.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <svg viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/></svg>
                    </div>
                    <h3>Integrity</h3>
                    <p>Maintaining the highest standards of professional and ethical conduct.</p>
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
