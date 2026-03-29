<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

$db = Database::getInstance();

$staffPicks = $db->fetchAll("SELECT sp.*, b.*, c.name as category_name, u.name as staff_name
    FROM staff_picks sp
    JOIN books b ON sp.book_id = b.id
    LEFT JOIN categories c ON b.category_id = c.id
    LEFT JOIN users u ON sp.staff_name = u.name
    WHERE sp.is_active = 1 AND b.opac_visible = 1
    ORDER BY sp.display_order ASC, sp.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Picks - OSTSC Library</title>
    <meta name="description" content="Discover our librarians' favorite book recommendations at OSTSC Library">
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
        
        .staff-section { padding: 80px 0; }
        .staff-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            margin-bottom: 50px;
            display: grid;
            grid-template-columns: 250px 1fr;
            border: 2px solid var(--gray-100);
            transition: var(--transition);
        }
        .staff-card:hover { border-color: var(--primary); transform: translateY(-5px); }
        .staff-cover {
            background: linear-gradient(135deg, var(--dark), var(--primary));
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }
        .staff-cover::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
        }
        .staff-cover img { width: 100%; height: 100%; object-fit: cover; position: absolute; }
        .staff-cover svg { width: 100px; height: 100px; fill: white; opacity: 0.5; position: relative; z-index: 1; }
        .staff-badge {
            position: absolute;
            top: 20px;
            left: 20px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            background: var(--accent);
            color: white;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 700;
            z-index: 2;
            box-shadow: var(--shadow-md);
        }
        .staff-content { padding: 40px; }
        .staff-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--dark);
        }
        .staff-author { color: var(--gray-600); font-size: 1.1rem; margin-bottom: 25px; }
        .staff-quote {
            background: var(--primary-light);
            padding: 25px 30px;
            border-left: 5px solid var(--primary);
            border-radius: 0 var(--radius-lg) var(--radius-lg) 0;
            margin-bottom: 25px;
            font-style: italic;
            color: var(--gray-600);
            font-size: 1.05rem;
            line-height: 1.8;
        }
        .staff-quote::before { content: '"'; font-size: 3rem; color: var(--primary); font-family: 'Lora', serif; }
        .staff-quote::after { content: '"'; font-size: 3rem; color: var(--primary); font-family: 'Lora', serif; }
        .staff-name { 
            font-weight: 700; 
            color: var(--dark); 
            font-style: normal;
            display: block;
            margin-top: 15px;
        }
        .staff-name::before { content: '— '; }
        .staff-meta {
            display: flex;
            gap: 30px;
            color: var(--gray-600);
            font-size: 0.9rem;
            margin-bottom: 25px;
            padding-bottom: 25px;
            border-bottom: 1px solid var(--gray-200);
        }
        .staff-meta span { display: flex; align-items: center; gap: 8px; }
        .staff-meta i { color: var(--primary); }
        
        .no-results {
            text-align: center;
            padding: 80px 20px;
            background: var(--gray-100);
            border-radius: var(--radius-xl);
        }
        .no-results i { font-size: 4rem; color: var(--gray-400); margin-bottom: 20px; }
        .no-results h3 { margin-bottom: 10px; color: var(--dark); }
        .no-results p { color: var(--gray-600); }
        
        .footer { background: var(--dark); color: white; padding: 60px 0 20px; }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: 30px; }
        
        @media (max-width: 768px) {
            .staff-card { grid-template-columns: 1fr; }
            .staff-cover { height: 250px; }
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
            <h1>Staff <span class="text-gradient">Picks</span></h1>
            <p>Discover our librarians' favorite recommendations</p>
        </div>
    </section>

    <section class="staff-section">
        <div class="container">
            <?php if (empty($staffPicks)): ?>
                <div class="no-results">
                    <i class="fas fa-star"></i>
                    <h3>No staff picks yet</h3>
                    <p>Check back soon for our recommendations!</p>
                    <a href="opac.php" class="btn btn-primary">Browse All Books</a>
                </div>
            <?php else: ?>
                <?php foreach ($staffPicks as $pick): ?>
                <div class="staff-card">
                    <div class="staff-cover">
                        <?php if (!empty($pick['cover_image'])): ?>
                            <img src="<?php echo htmlspecialchars($pick['cover_image']); ?>" alt="">
                        <?php else: ?>
                            <svg viewBox="0 0 24 24"><path d="M18 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
                        <?php endif; ?>
                        <span class="staff-badge"><i class="fas fa-star"></i> Staff Pick</span>
                    </div>
                    <div class="staff-content">
                        <h2 class="staff-title"><?php echo htmlspecialchars($pick['title']); ?></h2>
                        <p class="staff-author">by <?php echo htmlspecialchars($pick['author'] ?? 'Unknown Author'); ?></p>
                        
                        <?php if (!empty($pick['recommendation'])): ?>
                        <div class="staff-quote">
                            <?php echo nl2br(htmlspecialchars($pick['recommendation'])); ?>
                            <span class="staff-name"><?php echo htmlspecialchars($pick['staff_name'] ?? 'OSTSC Staff'); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="staff-meta">
                            <span><i class="fas fa-folder"></i> <?php echo htmlspecialchars($pick['category_name'] ?? 'General'); ?></span>
                            <span><i class="fas fa-language"></i> <?php echo htmlspecialchars($pick['language'] ?? 'Amharic'); ?></span>
                            <span><i class="fas fa-map-marker"></i> Shelf: <?php echo htmlspecialchars($pick['shelf_number'] ?? 'N/A'); ?></span>
                        </div>
                        
                        <a href="opac-detail.php?id=<?php echo $pick['book_id']; ?>" class="btn btn-primary">
                            <i class="fas fa-book-open"></i> View in Catalog
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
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
