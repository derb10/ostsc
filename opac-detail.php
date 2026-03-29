<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'includes/LibraryEnhancer.php';

$db = Database::getInstance();
$enhancer = new LibraryEnhancer();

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

// Fetch book reviews
$reviews = $db->fetchAll("
    SELECT br.*, u.name as user_name
    FROM book_reviews br
    JOIN users u ON br.user_id = u.id
    WHERE br.book_id = ? AND br.status = 'approved'
    ORDER BY br.created_at DESC
    LIMIT 5
", [$book_id]);

$ratingStats = $db->fetchOne("
    SELECT AVG(rating) as avg, COUNT(*) as count 
    FROM book_reviews WHERE book_id = ? AND status = 'approved'
", [$book_id]);

$avgRating = round($ratingStats['avg'] ?? 0, 1);
$reviewCount = $ratingStats['count'] ?? 0;

// Get related books
$relatedBooks = $enhancer->getRelatedBooks($book_id, 6);

// Get cover from OpenLibrary if not set
if (empty($book['cover_image']) && !empty($book['isbn'])) {
    $olCover = $enhancer->fetchOpenLibraryCover($book['isbn']);
    if ($olCover) $book['fetched_cover'] = $olCover;
}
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
        
        .rating-display { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
        .rating-stars { display: flex; gap: 4px; }
        .rating-stars i { color: #f59e0b; font-size: 1.2rem; }
        .rating-stars i.empty { color: #e5e7eb; }
        .rating-count { color: var(--gray-600); font-size: 0.9rem; }
        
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
        
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 24px; border-radius: 10px; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: all 0.3s ease; border: none; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(220,38,38,0.4); color: white; }
        .btn-outline { background: transparent; border: 2px solid var(--gray-200); color: var(--gray-600); }
        .btn-outline:hover { border-color: var(--primary); color: var(--primary); }
        
        /* Reviews Section */
        .reviews-section { margin-top: 60px; padding-top: 40px; border-top: 1px solid var(--gray-200); }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .section-header h2 { font-size: 1.5rem; color: var(--dark); }
        
        .write-review-box { background: var(--gray-100); padding: 24px; border-radius: var(--radius); margin-bottom: 30px; }
        .write-review-box h3 { margin-bottom: 16px; font-size: 1.1rem; }
        .star-rating-input { display: flex; gap: 8px; margin-bottom: 16px; }
        .star-rating-input i { font-size: 2rem; color: #e5e7eb; cursor: pointer; transition: color 0.2s; }
        .star-rating-input i.active { color: #f59e0b; }
        .star-rating-input i:hover { color: #f59e0b; }
        .review-form input, .review-form textarea { width: 100%; padding: 12px 16px; border: 2px solid var(--gray-200); border-radius: 8px; font-size: 1rem; margin-bottom: 12px; }
        .review-form textarea { resize: vertical; min-height: 100px; }
        .review-form input:focus, .review-form textarea:focus { outline: none; border-color: var(--primary); }
        
        .review-card { background: white; border: 1px solid var(--gray-200); padding: 24px; border-radius: var(--radius); margin-bottom: 16px; }
        .review-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
        .reviewer-info { display: flex; align-items: center; gap: 12px; }
        .reviewer-avatar { width: 48px; height: 48px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.2rem; }
        .reviewer-name { font-weight: 600; color: var(--dark); }
        .review-date { font-size: 0.85rem; color: var(--gray-400); }
        .review-rating { color: #f59e0b; font-size: 0.9rem; }
        .review-title { font-weight: 600; color: var(--dark); margin-bottom: 8px; }
        .review-text { color: var(--gray-600); line-height: 1.7; }
        .verified-badge { background: #d1fae5; color: #059669; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; margin-left: 8px; }
        
        /* Related Books */
        .related-books { margin-top: 60px; padding-top: 40px; border-top: 1px solid var(--gray-200); }
        .related-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 24px; margin-top: 24px; }
        .related-card { background: white; border: 1px solid var(--gray-200); border-radius: var(--radius); overflow: hidden; transition: all 0.3s ease; }
        .related-card:hover { transform: translateY(-4px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .related-cover { height: 200px; display: flex; align-items: center; justify-content: center; background: var(--gray-100); }
        .related-cover img { width: 100%; height: 100%; object-fit: cover; }
        .related-cover i { font-size: 3rem; color: var(--gray-400); }
        .related-info { padding: 16px; }
        .related-title { font-weight: 600; color: var(--dark); font-size: 0.95rem; margin-bottom: 4px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .related-author { font-size: 0.85rem; color: var(--gray-600); }
        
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
                        <?php 
                        $coverUrl = !empty($book['cover_image']) ? $book['cover_image'] : ($book['fetched_cover'] ?? '');
                        if (!empty($coverUrl)): ?>
                            <img src="<?php echo htmlspecialchars($coverUrl); ?>" alt="">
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
                
                <div class="book-info">
                    <?php if ($avgRating > 0): ?>
                    <div class="rating-display">
                        <div class="rating-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= round($avgRating) ? '' : 'empty'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="rating-count"><?php echo $avgRating; ?> (<?php echo $reviewCount; ?> <?php echo $reviewCount == 1 ? 'review' : 'reviews'; ?>)</span>
                    </div>
                    <?php endif; ?>
                    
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
            
            <!-- Reviews Section -->
            <div class="reviews-section">
                <div class="section-header">
                    <h2><i class="fas fa-star" style="color:#f59e0b;margin-right:8px;"></i>Reviews & Ratings</h2>
                    <?php if ($reviewCount > 0): ?>
                    <span style="color:var(--gray-600);"><?php echo $reviewCount; ?> <?php echo $reviewCount == 1 ? 'review' : 'reviews'; ?></span>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                <div class="write-review-box" id="write-review">
                    <h3>Write a Review</h3>
                    <form class="review-form" id="reviewForm">
                        <input type="hidden" name="book_id" value="<?php echo $book_id; ?>">
                        <div class="star-rating-input" id="starRating">
                            <i class="fas fa-star" data-rating="1"></i>
                            <i class="fas fa-star" data-rating="2"></i>
                            <i class="fas fa-star" data-rating="3"></i>
                            <i class="fas fa-star" data-rating="4"></i>
                            <i class="fas fa-star" data-rating="5"></i>
                        </div>
                        <input type="hidden" name="rating" id="ratingValue" value="0" required>
                        <input type="text" name="review_title" placeholder="Review Title (optional)">
                        <textarea name="review_text" placeholder="Share your thoughts about this book..."></textarea>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Review</button>
                    </form>
                </div>
                <?php else: ?>
                <div class="write-review-box">
                    <p style="text-align:center;padding:20px;color:var(--gray-600);">
                        <a href="login.php">Login</a> to write a review
                    </p>
                </div>
                <?php endif; ?>
                
                <div id="reviewsList">
                    <?php if (empty($reviews)): ?>
                    <div style="text-align:center;padding:40px;color:var(--gray-400);">
                        <i class="fas fa-comment-slash" style="font-size:3rem;margin-bottom:16px;display:block;"></i>
                        <p>No reviews yet. Be the first to review this book!</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="reviewer-info">
                                <div class="reviewer-avatar"><?php echo strtoupper(substr($review['user_name'], 0, 1)); ?></div>
                                <div>
                                    <div class="reviewer-name"><?php echo htmlspecialchars($review['user_name']); ?></div>
                                    <div class="review-date"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></div>
                                </div>
                            </div>
                            <div class="review-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $review['rating'] ? '' : 'empty'; ?>" style="color:#f59e0b;"></i>
                                <?php endfor; ?>
                                <?php if ($review['is_verified_borrower']): ?>
                                <span class="verified-badge"><i class="fas fa-check-circle"></i> Verified Borrower</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!empty($review['review_title'])): ?>
                        <div class="review-title"><?php echo htmlspecialchars($review['review_title']); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($review['review_text'])): ?>
                        <div class="review-text"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Related Books -->
            <?php if (!empty($relatedBooks)): ?>
            <div class="related-books">
                <div class="section-header">
                    <h2><i class="fas fa-books" style="color:var(--primary);margin-right:8px;"></i>Related Books</h2>
                </div>
                <div class="related-grid">
                    <?php foreach ($relatedBooks as $rel): ?>
                    <?php 
                    $relCover = !empty($rel['cover_image']) ? $rel['cover_image'] : ($rel['fetched_cover'] ?? '');
                    ?>
                    <a href="opac-detail.php?id=<?php echo $rel['id']; ?>" class="related-card">
                        <div class="related-cover">
                            <?php if (!empty($relCover)): ?>
                            <img src="<?php echo htmlspecialchars($relCover); ?>" alt="">
                            <?php else: ?>
                            <i class="fas fa-book"></i>
                            <?php endif; ?>
                        </div>
                        <div class="related-info">
                            <div class="related-title"><?php echo htmlspecialchars($rel['title']); ?></div>
                            <div class="related-author"><?php echo htmlspecialchars($rel['author'] ?? 'Unknown'); ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> OSTSC Library. All Rights Reserved.</p>
        </div>
    </footer>
    
    <script>
    // Star rating input
    const stars = document.querySelectorAll('.star-rating-input i');
    let selectedRating = 0;
    
    stars.forEach(star => {
        star.addEventListener('click', function() {
            selectedRating = parseInt(this.dataset.rating);
            document.getElementById('ratingValue').value = selectedRating;
            updateStars();
        });
        
        star.addEventListener('mouseenter', function() {
            const rating = parseInt(this.dataset.rating);
            stars.forEach((s, i) => {
                s.classList.toggle('active', i < rating);
            });
        });
    });
    
    document.querySelector('.star-rating-input').addEventListener('mouseleave', updateStars);
    
    function updateStars() {
        stars.forEach((s, i) => {
            s.classList.toggle('active', i < selectedRating);
        });
    }
    
    // Submit review
    document.getElementById('reviewForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        if (selectedRating === 0) {
            alert('Please select a rating');
            return;
        }
        
        const formData = new FormData(this);
        formData.set('rating', selectedRating);
        
        try {
            const response = await fetch('/api/reviews.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    book_id: formData.get('book_id'),
                    rating: formData.get('rating'),
                    review_title: formData.get('review_title'),
                    review_text: formData.get('review_text')
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert('Review submitted successfully!');
                location.reload();
            } else {
                alert(data.error || 'Failed to submit review');
            }
        } catch (err) {
            alert('Error: ' + err.message);
        }
    });
    </script>
</body>
</html>
