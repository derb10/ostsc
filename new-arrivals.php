<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

$db = Database::getInstance();

$newArrivals = $db->fetchAll("SELECT b.*, c.name as category_name,
    (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as available_count
    FROM books b 
    LEFT JOIN categories c ON b.category_id = c.id 
    WHERE b.is_new_arrival = 1 AND b.opac_visible = 1 AND b.withdrawn = 0
    ORDER BY b.created_at DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Arrivals - OSTSC Library</title>
    <meta name="description" content="Discover the latest additions to OSTSC Library's collection">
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
        
        .books-section { padding: 80px 0; }
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 30px;
        }
        .book-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            border: 3px solid transparent;
        }
        .book-card:hover {
            transform: translateY(-10px);
            border-color: var(--primary);
            box-shadow: var(--shadow-xl);
        }
        .book-cover {
            height: 200px;
            background: linear-gradient(135deg, var(--dark), var(--primary));
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .book-cover::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
        }
        .book-cover img { width: 100%; height: 100%; object-fit: cover; position: absolute; }
        .book-cover svg { width: 80px; height: 80px; fill: white; opacity: 0.5; position: relative; z-index: 1; }
        .new-indicator {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--accent);
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            z-index: 2;
            box-shadow: var(--shadow-md);
        }
        .book-info { padding: 25px; }
        .book-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--dark);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .book-author { color: var(--gray-600); font-size: 0.9rem; margin-bottom: 15px; }
        .book-meta { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .book-meta span { font-size: 0.85rem; color: var(--gray-600); }
        .availability { font-weight: 600; }
        .availability.available { color: #059669; }
        .availability.unavailable { color: var(--primary); }
        .book-info .btn { display: block; text-align: center; }
        
        .no-results {
            text-align: center;
            padding: 80px 20px;
            background: var(--gray-100);
            border-radius: var(--radius-xl);
        }
        .no-results i { font-size: 4rem; color: var(--gray-400); margin-bottom: 20px; }
        .no-results h3 { margin-bottom: 10px; color: var(--dark); }
        .no-results p { color: var(--gray-600); margin-bottom: 20px; }
        
        .footer { background: var(--dark); color: white; padding: 60px 0 20px; }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: 30px; }
        
        @media (max-width: 768px) {
            .books-grid { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 20px; }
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
            <h1>New <span class="text-gradient">Arrivals</span></h1>
            <p>Discover our latest additions to the collection</p>
        </div>
    </section>

    <section class="books-section">
        <div class="container">
            <?php if (empty($newArrivals)): ?>
                <div class="no-results">
                    <i class="fas fa-book-open"></i>
                    <h3>No new arrivals yet</h3>
                    <p>Check back soon for our latest additions!</p>
                    <a href="opac.php" class="btn btn-primary">Browse All Books</a>
                </div>
            <?php else: ?>
                <p style="margin-bottom:30px;color:var(--gray-600);text-align:center;">
                    <i class="fas fa-sparkles" style="color:var(--primary);margin-right:8px;"></i>
                    Showing <?php echo count($newArrivals); ?> new books
                </p>
                <div class="books-grid">
                    <?php foreach ($newArrivals as $book): ?>
                    <div class="book-card">
                        <div class="book-cover">
                            <?php if (!empty($book['cover_image'])): ?>
                                <img src="<?php echo htmlspecialchars($book['cover_image']); ?>" alt="">
                            <?php else: ?>
                                <svg viewBox="0 0 24 24"><path d="M18 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
                            <?php endif; ?>
                            <span class="new-indicator"><i class="fas fa-star"></i> NEW</span>
                        </div>
                        <div class="book-info">
                            <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                            <p class="book-author"><?php echo htmlspecialchars($book['author'] ?? 'Unknown Author'); ?></p>
                            <div class="book-meta">
                                <span><?php echo htmlspecialchars($book['language'] ?? 'Amharic'); ?></span>
                                <span class="availability <?php echo $book['available_count'] > 0 ? 'available' : 'unavailable'; ?>">
                                    <?php echo $book['available_count'] > 0 ? '<i class="fas fa-check-circle"></i> Available' : '<i class="fas fa-clock"></i> Reserved'; ?>
                                </span>
                            </div>
                            <a href="opac-detail.php?id=<?php echo $book['id']; ?>" class="btn btn-primary">View Details</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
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
