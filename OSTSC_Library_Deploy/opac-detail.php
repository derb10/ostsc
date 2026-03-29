<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';
$db = Database::getInstance();

$book_id = intval($_GET['id'] ?? 0);
$book = $db->fetchOne("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE b.id = ?", [$book_id]);

if (!$book) {
    header('Location: opac.php');
    exit;
}

$items = $db->fetchAll("SELECT * FROM items WHERE book_id = ?", [$book_id]);
$available_count = 0;
foreach ($items as $item) {
    if ($item['status'] === 'available') $available_count++;
}

$staff_pick = $db->fetchOne("SELECT sp.*, u.name as staff_name FROM staff_picks sp LEFT JOIN users u ON sp.staff_name = u.name WHERE sp.book_id = ? AND sp.is_active = 1", [$book_id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($book['title']); ?> - Oromia Science Cafe Library</title>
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
            --accent: #f59e0b;
            --dark: #1f2937;
            --white: #ffffff;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-400: #9ca3af;
            --gray-600: #4b5563;
            --gray-800: #1f2937;
            --text-muted: #6b7280;
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --radius: 16px;
            --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--white); color: var(--gray-800); line-height: 1.6; }
        h1, h2, h3, h4 { font-family: 'Lora', serif; font-weight: 700; }
        a { color: var(--primary); text-decoration: none; transition: var(--transition); }
        a:hover { color: var(--primary-dark); }
        
        header { position: fixed; top: 0; left: 0; right: 0; z-index: 1000; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 12px 0; box-shadow: var(--shadow); }
        .navbar { max-width: 1400px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .logo-container img { height: 45px; width: auto; border-radius: 8px; }
        .logo-text { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; color: var(--gray-800); }
        .logo-text span { color: var(--primary); }
        .nav-links { display: flex; list-style: none; gap: 8px; align-items: center; }
        .nav-links a { display: flex; padding: 10px 18px; color: var(--gray-600); font-weight: 500; border-radius: 8px; transition: var(--transition); }
        .nav-links a:hover, .nav-links a.active { color: var(--primary); background: var(--primary-light); }
        .nav-links .login-btn { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white !important; margin-left: 8px; }
        .mobile-menu-btn { display: none; background: none; border: none; font-size: 1.5rem; color: var(--gray-600); cursor: pointer; }
        @media (max-width: 1024px) { .mobile-menu-btn { display: block; } .nav-links { display: none; position: fixed; top: 70px; left: 0; right: 0; background: white; flex-direction: column; padding: 20px; box-shadow: var(--shadow); } .nav-links.active { display: flex; } .nav-links li { width: 100%; } .nav-links a { padding: 15px 20px; } }
        
        .page-hero { background: linear-gradient(135deg, var(--dark) 0%, #374151 100%); padding: 140px 0 60px; text-align: center; position: relative; overflow: hidden; }
        .page-hero::before { content: ''; position: absolute; inset: 0; background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
        .page-hero h1 { color: white !important; font-size: 1.8rem; margin-bottom: 10px; position: relative; }
        .page-hero p { color: rgba(255,255,255,0.85) !important; font-size: 1rem; position: relative; }
        .breadcrumb { margin-bottom: 10px; }
        .breadcrumb a { color: rgba(255,255,255,0.9); text-decoration: none; }
        .breadcrumb a:hover { text-decoration: underline; }
        
        .main-content { padding: 60px 0; }
        .container { max-width: 1400px; margin: 0 auto; padding: 0 24px; }
        
        .book-detail-grid { display: grid; grid-template-columns: 350px 1fr; gap: 50px; }
        .book-cover-large {
            background: linear-gradient(135deg, var(--dark), var(--primary));
            border-radius: var(--radius);
            overflow: hidden;
            aspect-ratio: 3/4;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
            position: relative;
        }
        .book-cover-large::before { content: ''; position: absolute; inset: 0; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%); }
        .book-cover-large img { width: 100%; height: 100%; object-fit: cover; position: absolute; }
        .book-cover-large svg { width: 100px; height: 100px; fill: white; opacity: 0.5; position: relative; z-index: 1; }
        
        .staff-pick-badge { background: linear-gradient(135deg, var(--primary), var(--accent)); color: white; padding: 20px; border-radius: var(--radius); margin-top: 25px; }
        .staff-pick-badge h4 { margin-bottom: 8px; font-size: 1rem; }
        .staff-pick-badge p { opacity: 0.9; font-size: 0.9rem; }
        
        .book-info h1 { font-size: 2.2rem; margin-bottom: 10px; color: var(--dark); }
        .book-author { font-size: 1.2rem; color: var(--gray-600); margin-bottom: 25px; }
        
        .availability-badge { display: inline-flex; align-items: center; gap: 8px; padding: 10px 24px; background: #10b981; color: white; border-radius: 25px; font-weight: 600; margin-bottom: 30px; }
        .availability-badge.unavailable { background: var(--primary); }
        
        .book-meta-list { list-style: none; margin-bottom: 30px; background: var(--gray-100); border-radius: var(--radius); overflow: hidden; }
        .book-meta-list li { padding: 16px 20px; border-bottom: 1px solid var(--gray-200); display: flex; gap: 15px; }
        .book-meta-list li:last-child { border-bottom: none; }
        .book-meta-list strong { min-width: 140px; color: var(--dark); font-weight: 600; }
        .book-meta-list span { color: var(--gray-600); }
        
        .book-description { background: var(--gray-100); padding: 25px; border-radius: var(--radius); margin-bottom: 30px; }
        .book-description h3 { margin-bottom: 15px; color: var(--dark); }
        .book-description p { color: var(--gray-600); line-height: 1.8; }
        
        .action-buttons { display: flex; gap: 15px; flex-wrap: wrap; }
        
        @media (max-width: 768px) { .book-detail-grid { grid-template-columns: 1fr; } .book-cover-large { max-width: 300px; margin: 0 auto; } }
        
        footer { background: var(--dark); color: white; padding: 40px 0 20px; }
        footer p { color: rgba(255,255,255,0.6); text-align: center; }
    </style>
</head>
<body>
    <header>
        <nav class="navbar">
            <a href="index.php" class="logo-container">
                <img src="assets/images/logo.jpg" alt="OSTSC Library">
                <span class="logo-text">OSTSC <span>Library</span></span>
            </a>
            <button class="mobile-menu-btn" onclick="document.querySelector('.nav-links').classList.toggle('active')">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="opac.php" class="active">Books</a></li>
                <li><a href="eresources.php">E-Resources</a></li>
                <li><a href="events.php">Events</a></li>
                <li><a href="rooms.php">Study Rooms</a></li>
                <li><a href="about.php">About</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="admin/dashboard.php" class="login-btn"><i class="fas fa-cog"></i> Dashboard</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="login-btn"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="page-hero">
        <div class="container">
            <p class="breadcrumb"><a href="index.php">Home</a> / <a href="opac.php">Catalog</a> / Book Details</p>
            <h1><?php echo htmlspecialchars($book['title']); ?></h1>
            <p>by <?php echo htmlspecialchars($book['author'] ?? 'Unknown Author'); ?></p>
        </div>
    </div>

    <section class="main-content">
        <div class="container">
            <div class="book-detail-grid">
                <div>
                    <div class="book-cover-large">
                        <?php if (!empty($book['cover_image'])): ?>
                            <img src="<?php echo htmlspecialchars($book['cover_image']); ?>" alt="">
                        <?php else: ?>
                            <svg viewBox="0 0 24 24"><path d="M18 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 18H6V4h2v8l2.5-1.5L13 12V4h5v16z"/></svg>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($staff_pick): ?>
                    <div class="staff-pick-badge">
                        <h4><i class="fas fa-star"></i> Staff Pick</h4>
                        <p><?php echo htmlspecialchars($staff_pick['recommendation'] ?? 'Highly recommended by our staff!'); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div>
                    <span class="availability-badge <?php echo $available_count == 0 ? 'unavailable' : ''; ?>">
                        <i class="fas <?php echo $available_count > 0 ? 'fa-check-circle' : 'fa-clock'; ?>"></i>
                        <?php echo $available_count > 0 ? "Available ({$available_count} copies)" : 'Not Available'; ?>
                    </span>
                    
                    <ul class="book-meta-list">
                        <li><strong><i class="fas fa-map-marker" style="color:var(--primary);margin-right:10px;"></i>Shelf Number:</strong> <span><?php echo htmlspecialchars($book['shelf_number'] ?? 'N/A'); ?></span></li>
                        <li><strong><i class="fas fa-folder" style="color:var(--primary);margin-right:10px;"></i>Category:</strong> <span><?php echo htmlspecialchars($book['category_name'] ?? 'Uncategorized'); ?></span></li>
                        <li><strong><i class="fas fa-language" style="color:var(--primary);margin-right:10px;"></i>Language:</strong> <span><?php echo htmlspecialchars($book['language'] ?? 'Amharic'); ?></span></li>
                        <li><strong><i class="fas fa-barcode" style="color:var(--primary);margin-right:10px;"></i>ISBN:</strong> <span><?php echo htmlspecialchars($book['isbn'] ?? 'N/A'); ?></span></li>
                        <li><strong><i class="fas fa-building" style="color:var(--primary);margin-right:10px;"></i>Publisher:</strong> <span><?php echo htmlspecialchars($book['publisher'] ?? 'N/A'); ?></span></li>
                        <li><strong><i class="fas fa-calendar" style="color:var(--primary);margin-right:10px;"></i>Year:</strong> <span><?php echo htmlspecialchars($book['publish_year'] ?? 'N/A'); ?></span></li>
                        <li><strong><i class="fas fa-file" style="color:var(--primary);margin-right:10px;"></i>Pages:</strong> <span><?php echo htmlspecialchars($book['pages'] ?? 'N/A'); ?></span></li>
                        <li><strong><i class="fas fa-bookmark" style="color:var(--primary);margin-right:10px;"></i>Edition:</strong> <span><?php echo htmlspecialchars($book['edition'] ?? 'N/A'); ?></span></li>
                    </ul>
                    
                    <?php if (!empty($book['description'])): ?>
                    <div class="book-description">
                        <h3><i class="fas fa-align-left" style="color:var(--primary);margin-right:10px;"></i>Description</h3>
                        <p><?php echo nl2br(htmlspecialchars($book['description'])); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="action-buttons">
                        <?php if ($available_count > 0): ?>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <a href="admin/loans.php?borrow=<?php echo $book_id; ?>" class="btn btn-primary"><i class="fas fa-book"></i> Borrow This Book</a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Login to Borrow</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <?php
                                $has_reservation = $db->fetchOne("SELECT id FROM book_reservations WHERE user_id = ? AND book_id = ? AND status IN ('pending', 'available')", [$_SESSION['user_id'], $book_id]);
                                ?>
                                <?php if ($has_reservation): ?>
                                    <span class="btn btn-outline" style="border-color:#10b981;color:#10b981;"><i class="fas fa-check"></i> Already Reserved</span>
                                <?php else: ?>
                                    <a href="my-reservations.php?reserve=<?php echo $book_id; ?>" class="btn btn-primary"><i class="fas fa-bookmark"></i> Reserve This Book</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-primary"><i class="fas fa-bookmark"></i> Login to Reserve</a>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="wishlist.php?add=<?php echo $book_id; ?>" class="btn btn-outline"><i class="fas fa-heart"></i> Add to Wishlist</a>
                        <?php endif; ?>
                        
                        <a href="opac.php" class="btn" style="background:var(--gray-100);color:var(--dark);"><i class="fas fa-arrow-left"></i> Back to Catalog</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> OSTSC Library. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>
