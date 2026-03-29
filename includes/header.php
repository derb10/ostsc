<?php
if (!isset($page_title)) $page_title = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ? $page_title . ' - ' : ''; ?>OSTSC Library</title>
    <meta name="description" content="OSTSC Digital Library - Gateway to knowledge with a vast collection of books, digital resources, and study spaces.">
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $base_url ?? ''; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo $base_url ?? ''; ?>assets/css/enhancements.css">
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
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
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
            overflow-x: hidden;
        }
        
        h1, h2, h3, h4, h5, h6 { font-family: 'Lora', serif; font-weight: 700; }
        a { color: var(--primary); text-decoration: none; transition: var(--transition); }
        a:hover { color: var(--primary-dark); }
        img { max-width: 100%; height: auto; }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 0 24px; }
        
        .text-gradient {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            text-decoration: none;
        }
        .btn:hover { transform: translateY(-2px); }
        
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3); }
        .btn-primary:hover { background: var(--primary-dark); color: white; box-shadow: 0 6px 20px rgba(220, 38, 38, 0.4); }
        
        .btn-secondary { background: var(--gray-100); color: var(--gray-800); }
        .btn-secondary:hover { background: var(--gray-200); }
        
        .btn-outline { background: transparent; border: 2px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background: var(--primary); color: white; }
        
        .btn-white { background: white; color: var(--primary); }
        .btn-white:hover { background: var(--gray-100); color: var(--primary-dark); }
        
        .btn-dark { background: var(--dark); color: white; }
        .btn-dark:hover { background: #374151; }
        
        .btn-lg { padding: 16px 32px; font-size: 1.05rem; }
        .btn-sm { padding: 8px 16px; font-size: 0.85rem; }
        
        .top-bar {
            background: var(--dark);
            color: rgba(255,255,255,0.8);
            padding: 8px 0;
            font-size: 0.85rem;
            text-align: center;
        }
        .top-bar a { color: white; text-decoration: none; }
        .top-bar a:hover { text-decoration: underline; }
        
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
            padding: 12px 24px;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        .logo img { height: 50px; width: auto; border-radius: 8px; }
        .logo-text { display: flex; flex-direction: column; }
        .logo-text .main-title { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; color: var(--dark); }
        .logo-text .main-title span { color: var(--primary); }
        .logo-text .sub-title { font-size: 0.75rem; color: var(--primary); font-weight: 600; }
        
        .nav { display: flex; gap: 5px; }
        .nav a {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 10px 16px;
            color: var(--gray-600);
            text-decoration: none;
            font-weight: 500;
            border-radius: 8px;
            transition: var(--transition);
            font-size: 0.9rem;
        }
        .nav a:hover, .nav a.active { background: var(--primary-light); color: var(--primary); }
        .nav a i { font-size: 0.85rem; }
        
        .header-buttons { display: flex; gap: 10px; align-items: center; }
        .mobile-menu-toggle { display: none; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--dark); }
        
        .hero {
            background: linear-gradient(135deg, var(--dark) 0%, var(--primary-dark) 100%);
            padding: 100px 0;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .hero h1 { font-size: 3rem; margin-bottom: 15px; position: relative; font-family: 'Lora', serif; }
        .hero p { font-size: 1.2rem; opacity: 0.9; margin-bottom: 30px; position: relative; }
        .hero .btn { margin: 5px; }
        
        .page-hero {
            background: linear-gradient(135deg, var(--dark) 0%, var(--primary-dark) 100%);
            padding: 100px 0 60px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .page-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .page-hero h1 { color: white; font-size: 2.5rem; margin-bottom: 10px; position: relative; font-family: 'Lora', serif; }
        .page-hero p { color: rgba(255,255,255,0.85); font-size: 1.1rem; position: relative; }
        
        .breadcrumb { margin-bottom: 15px; position: relative; }
        .breadcrumb a { color: rgba(255,255,255,0.8); }
        .breadcrumb a:hover { color: white; }
        .breadcrumb span { color: rgba(255,255,255,0.5); margin: 0 8px; }
        
        .section { padding: 80px 0; }
        .section-header { text-align: center; margin-bottom: 50px; }
        .section-header h2 { font-size: 2.5rem; margin-bottom: 15px; }
        .section-header p { font-size: 1.1rem; color: var(--gray-600); }
        .section-header h2 span { color: var(--primary); }
        
        .section-title { font-size: 2.5rem; text-align: center; margin-bottom: 50px; }
        .section-title span { color: var(--primary); }
        
        .card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--gray-100);
        }
        
        .card-hover { transition: var(--transition); }
        .card-hover:hover { transform: translateY(-5px); box-shadow: var(--shadow-xl); }
        
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; }
        .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; }
        .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px; }
        
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .mt-2 { margin-top: 1rem; }
        .mt-3 { margin-top: 1.5rem; }
        .mt-4 { margin-top: 2rem; }
        .mt-5 { margin-top: 3rem; }
        .mb-2 { margin-bottom: 1rem; }
        .mb-3 { margin-bottom: 1.5rem; }
        .mb-4 { margin-bottom: 2rem; }
        .mb-5 { margin-bottom: 3rem; }
        
        .py-5 { padding-top: 3rem; padding-bottom: 3rem; }
        
        .bg-light { background: var(--light); }
        .bg-gray { background: var(--gray-100); }
        .bg-dark { background: var(--dark); color: white; }
        .bg-primary { background: var(--primary); color: white; }
        .bg-primary-light { background: var(--primary-light); }
        
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-weight: 600; margin-bottom: 8px; color: var(--gray-800); }
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
            font-family: inherit;
        }
        .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1); }
        .form-control::placeholder { color: var(--gray-400); }
        
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
        
        .alert {
            padding: 16px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success { background: #dcfce7; color: #166534; border-left: 4px solid #22c55e; }
        .alert-error { background: #fef2f2; color: #991b1b; border-left: 4px solid var(--primary); }
        .alert-warning { background: #fef3c7; color: #92400e; border-left: 4px solid #f59e0b; }
        .alert-info { background: #dbeafe; color: #1e40af; border-left: 4px solid #3b82f6; }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .badge-primary { background: var(--primary-light); color: var(--primary); }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fef2f2; color: #991b1b; }
        
        .footer { background: var(--dark); color: white; padding: 80px 0 30px; }
        .footer a { color: white; text-decoration: none; transition: var(--transition); }
        .footer a:hover { color: var(--primary); }
        .footer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 40px; margin-bottom: 40px; }
        .footer h4 { margin-bottom: 20px; color: white; font-size: 1.2rem; }
        .footer p { color: rgba(255,255,255,0.7); margin-bottom: 15px; line-height: 1.7; }
        .footer ul { list-style: none; padding: 0; margin: 0; }
        .footer ul li { margin-bottom: 12px; }
        .footer ul li a { color: rgba(255,255,255,0.7); display: flex; align-items: center; gap: 8px; }
        .footer ul li a:hover { color: white; padding-left: 5px; }
        .footer ul li a i { font-size: 0.7rem; color: var(--primary); }
        .social-links { display: flex; gap: 12px; margin-top: 20px; }
        .social-links a { width: 40px; height: 40px; background: rgba(255,255,255,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: var(--transition); }
        .social-links a:hover { background: var(--primary); transform: translateY(-3px); }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: 30px; color: rgba(255,255,255,0.6); }
        
        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
        }
        .no-results i { font-size: 4rem; color: var(--gray-200); margin-bottom: 20px; }
        .no-results h3 { font-size: 1.5rem; margin-bottom: 10px; color: var(--gray-600); }
        .no-results p { color: var(--gray-400); margin-bottom: 20px; }
        
        .scroll-animate {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        .scroll-animate.visible {
            opacity: 1;
            transform: translateY(0);
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        
        @media (max-width: 1024px) {
            .nav { display: none; }
            .mobile-menu-toggle { display: block; }
            .nav.mobile-active { 
                display: flex; 
                flex-direction: column; 
                position: fixed; 
                top: 75px; 
                left: 0; 
                right: 0; 
                background: white; 
                padding: 20px; 
                box-shadow: var(--shadow-lg); 
                z-index: 999;
            }
            .header-buttons { display: none; }
            .hero h1 { font-size: 2.2rem; }
            .page-hero h1 { font-size: 2rem; }
            .section-header h2 { font-size: 2rem; }
        }
        
        @media (max-width: 768px) {
            .container { padding: 0 16px; }
            .hero { padding: 60px 0; }
            .hero h1 { font-size: 1.8rem; }
            .section { padding: 50px 0; }
            .footer { padding: 50px 0 30px; }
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
                <img src="<?php echo $base_url ?? ''; ?>assets/images/logo.jpg" alt="OSTSC Library Logo">
                <div class="logo-text">
                    <span class="main-title">OSTSC <span>Library</span></span>
                    <span class="sub-title">Digital Library System</span>
                </div>
            </a>
            
            <nav class="nav">
                <a href="index.php" class="<?php echo ($current_page ?? '') === 'home' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i> Home
                </a>
                <a href="opac.php" class="<?php echo ($current_page ?? '') === 'catalog' ? 'active' : ''; ?>">
                    <i class="fas fa-book"></i> Catalog
                </a>
                <a href="eresources.php" class="<?php echo ($current_page ?? '') === 'eresources' ? 'active' : ''; ?>">
                    <i class="fas fa-globe"></i> E-Resources
                </a>
                <a href="events.php" class="<?php echo ($current_page ?? '') === 'events' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt"></i> Events
                </a>
                <a href="rooms.php" class="<?php echo ($current_page ?? '') === 'rooms' ? 'active' : ''; ?>">
                    <i class="fas fa-door-open"></i> Study Rooms
                </a>
                <a href="children.php" class="<?php echo ($current_page ?? '') === 'children' ? 'active' : ''; ?>">
                    <i class="fas fa-child"></i> Children
                </a>
                <a href="about.php" class="<?php echo ($current_page ?? '') === 'about' ? 'active' : ''; ?>">
                    <i class="fas fa-info-circle"></i> About
                </a>
            </nav>
            
            <div class="header-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="my-account.php" class="btn btn-outline">
                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'My Account'); ?>
                    </a>
                    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                    <a href="admin/dashboard.php" class="btn btn-primary">
                        <i class="fas fa-cog"></i> Dashboard
                    </a>
                    <?php endif; ?>
                    <a href="logout.php" class="btn btn-dark">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a href="register.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Sign Up
                    </a>
                <?php endif; ?>
            </div>
            
            <button class="mobile-menu-toggle" onclick="document.querySelector('.nav').classList.toggle('mobile-active')">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>
