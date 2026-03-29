<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/LibraryEnhancer.php';

$db = null;
$categories = [];
$books = [];
$total = 0;
$search = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? '';
$language = $_GET['language'] ?? '';
$item_type = $_GET['item_type'] ?? '';
$sort = $_GET['sort'] ?? 'recent';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 12;
$suggestion = null;
$popular_books = [];
$enhancer = null;

$categoryCounts = [];
try {
    $db = Database::getInstance();
    $enhancer = new LibraryEnhancer();
    $categories = $db->fetchAll("SELECT * FROM categories ORDER BY name");
    
    $categoryCountsRaw = $db->fetchAll("SELECT category_id, COUNT(*) as count FROM books WHERE opac_visible = 1 AND withdrawn = 0 GROUP BY category_id");
    foreach ($categoryCountsRaw as $cc) {
        $categoryCounts[$cc['category_id']] = $cc['count'];
    }
    
    $where = "WHERE b.opac_visible = 1 AND b.withdrawn = 0";
    $params = [];
    
    if ($search) {
        $where .= " AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.classification LIKE ?)";
        $params = ["%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%"];
    }
    if ($category) {
        $where .= " AND b.category_id = ?";
        $params[] = intval($category);
    }
    if ($language) {
        $where .= " AND b.language = ?";
        $params[] = $language;
    }
    if ($item_type) {
        $where .= " AND b.item_type = ?";
        $params[] = $item_type;
    }
    
    $countSql = "SELECT COUNT(*) as count FROM books b {$where}";
    $total = $db->fetchOne($countSql, $params)['count'] ?? 0;
    
    // Track search for analytics
    if ($search) {
        $enhancer->trackSearch($search, $total, $_SESSION['user_id'] ?? null, 'quick');
        
        // Get "Did You Mean" suggestion if no results
        if ($total == 0) {
            $suggestion = $enhancer->getSearchSuggestion($search);
        }
    }
    
    $orderBy = match($sort) {
        'title' => 'b.title ASC',
        'author' => 'b.author ASC',
        'year' => 'b.publish_year DESC',
        'rating' => 'b.average_rating DESC',
        default => 'b.created_at DESC'
    };
    
    $offset = ($page - 1) * $per_page;
    
    $sql = "SELECT b.*, c.name as cat_name,
        (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail,
        (SELECT COUNT(*) FROM items WHERE book_id = b.id) as total_items
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.id
        {$where}
        ORDER BY {$orderBy}
        LIMIT {$per_page} OFFSET {$offset}";
    
    $books = $db->fetchAll($sql, $params);
    
    // Enrich books with cover images from OpenLibrary (if not already set)
    foreach ($books as &$book) {
        if (empty($book['cover_image']) && !empty($book['isbn'])) {
            $coverUrl = $enhancer->fetchOpenLibraryCover($book['isbn']);
            if ($coverUrl) {
                $book['fetched_cover'] = $coverUrl;
            }
        }
    }
    unset($book);
    
    // Get popular books for recommendations when search returns few results
    if ($total > 0 && $total < 5) {
        $popular_books = $enhancer->getPopularBooks(6);
    }
    
} catch (Exception $e) {
    $total = 0;
    $books = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Catalog - Oromia Science Cafe Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=5">
    <link rel="stylesheet" href="assets/css/enhancements.css?v=5">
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
            --radius-lg: 20px;
            --transition: all 0.3s ease;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--white);
            color: var(--gray-800);
            line-height: 1.6;
        }
        h1, h2, h3, h4 { font-family: 'Lora', serif; font-weight: 700; }
        a { color: var(--primary); text-decoration: none; transition: var(--transition); }
        a:hover { color: var(--primary-dark); }

        /* Header */
        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            padding: 12px 0;
            box-shadow: var(--shadow);
        }
        .navbar {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .logo-container {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .logo-container img {
            width: 45px;
            height: 45px;
            animation: float 3s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }
        .logo-text {
            font-family: 'Lora', serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--gray-800);
        }
        .logo-text span { color: var(--primary); }
        .nav-links {
            display: flex;
            list-style: none;
            gap: 8px;
            align-items: center;
        }
        .nav-links a {
            display: flex;
            padding: 10px 18px;
            color: var(--gray-600);
            font-weight: 500;
            border-radius: 8px;
            transition: var(--transition);
        }
        .nav-links a:hover, .nav-links a.active {
            color: var(--primary);
            background: var(--primary-light);
        }
        .nav-links .login-btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white !important;
            margin-left: 8px;
        }
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--gray-600);
            cursor: pointer;
        }
        @media (max-width: 1024px) {
            .mobile-menu-btn { display: block; }
            .nav-links {
                display: none;
                position: fixed;
                top: 70px;
                left: 0;
                right: 0;
                background: white;
                flex-direction: column;
                padding: 20px;
                box-shadow: var(--shadow);
            }
            .nav-links.active { display: flex; }
            .nav-links li { width: 100%; }
            .nav-links a { padding: 15px 20px; border-radius: 8px; }
        }

        /* Hero */
        .catalog-hero {
            background: linear-gradient(135deg, var(--dark) 0%, #374151 100%);
            padding: 140px 0 80px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .catalog-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .catalog-hero h1 {
            color: white !important;
            font-size: 2.8rem;
            margin-bottom: 16px;
            position: relative;
        }
        .catalog-hero p {
            color: rgba(255,255,255,0.85) !important;
            font-size: 1.15rem;
            position: relative;
        }

        /* Search */
        .hero-search {
            display: flex;
            max-width: 650px;
            margin: 35px auto 0;
            background: white;
            border-radius: 50px;
            padding: 6px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.25);
            position: relative;
        }
        .hero-search input {
            flex: 1;
            border: none;
            padding: 16px 28px;
            font-size: 1rem;
            outline: none;
            border-radius: 50px;
        }
        .hero-search button {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .hero-search button:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 25px rgba(220,38,38,0.4);
        }

        /* Main Content */
        .main-content {
            max-width: 1400px;
            margin: -40px auto 60px;
            padding: 0 24px;
            position: relative;
            z-index: 1;
        }

        /* Filters */
        .filters-panel {
            background: white;
            border-radius: var(--radius-lg);
            padding: 28px;
            box-shadow: var(--shadow);
            height: fit-content;
            position: sticky;
            top: 90px;
        }
        .filter-section {
            margin-bottom: 28px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--gray-200);
        }
        .filter-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .filter-title {
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .filter-title i { color: var(--primary); }
        .filter-option {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
            color: var(--gray-600);
        }
        .filter-option:hover { background: var(--gray-100); }
        .filter-option.active {
            background: var(--primary-light);
            color: var(--primary);
            font-weight: 500;
        }
        .filter-checkbox {
            width: 20px;
            height: 20px;
            border: 2px solid var(--gray-200);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            flex-shrink: 0;
        }
        .filter-option.active .filter-checkbox {
            background: var(--primary);
            border-color: var(--primary);
        }
        .filter-option.active .filter-checkbox::after {
            content: '✓';
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        .filter-option input { display: none; }
        .filter-count {
            margin-left: auto;
            font-size: 0.8rem;
            color: var(--gray-400);
            background: var(--gray-100);
            padding: 2px 8px;
            border-radius: 10px;
        }
        .filter-option.active .filter-count {
            background: var(--primary-light);
            color: var(--primary);
        }
        
        .catalog-card-cover {
            height: 220px;
            position: relative;
            overflow: hidden;
        }
        .catalog-card-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        .catalog-card:hover .catalog-card-cover img {
            transform: scale(1.05);
        }
        .catalog-card-cover .placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--gray-400), var(--gray-200));
        }
        
        .preview-btn {
            position: absolute;
            bottom: 12px;
            left: 50%;
            transform: translateX(-50%) translateY(20px);
            opacity: 0;
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }
        .catalog-card:hover .preview-btn {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
        }
        .preview-btn:hover {
            background: var(--primary);
        }

        /* Grid Layout */
        .catalog-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
        }
        @media (max-width: 1024px) {
            .catalog-layout { grid-template-columns: 1fr; }
            .filters-panel { position: static; }
        }

        /* Results */
        .results-header {
            background: white;
            border-radius: var(--radius);
            padding: 20px 24px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }
        .results-count { font-size: 1rem; color: var(--gray-600); }
        .results-count strong { color: var(--gray-800); }
        .sort-select {
            padding: 10px 40px 10px 16px;
            border: 2px solid var(--gray-200);
            border-radius: 10px;
            font-size: 0.9rem;
            cursor: pointer;
            outline: none;
            background: white;
            color: var(--gray-600);
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 16 16'%3E%3Cpath fill='%2364748b' d='M4 6l4 4 4-4H4z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
        }
        .sort-select:focus { border-color: var(--primary); }

        /* Book Cards */
        .catalog-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 24px;
        }
        .catalog-card {
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-200);
        }
        .catalog-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }
        .catalog-card-cover {
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .book-cover {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #dc2626, #991b1b);
            position: relative;
        }
        .book-cover.computer { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        .book-cover.philosophy { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }
        .book-cover.science { background: linear-gradient(135deg, #10b981, #059669); }
        .book-cover.literature { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .book-cover.history { background: linear-gradient(135deg, #78716c, #57534e); }
        .book-cover.technology { background: linear-gradient(135deg, #64748b, #475569); }
        .book-cover.ethiopian { background: linear-gradient(135deg, #c2410c, #9a3412); }
        .book-cover.children { background: linear-gradient(135deg, #ec4899, #db2777); }
        .book-cover.reference { background: linear-gradient(135deg, #71717a, #52525b); }
        .book-cover .book-icon {
            font-size: 3.5rem;
            color: rgba(255,255,255,0.3);
            margin-bottom: 10px;
        }
        .book-cover .book-spine {
            width: 15px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 2px;
            transform: rotate(-15deg);
            position: absolute;
            left: 15px;
        }
        .book-cover .category-label {
            color: rgba(255,255,255,0.9);
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-align: center;
            padding: 0 10px;
        }
        .avail-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .avail-badge.available { background: #10b981; color: white; }
        .avail-badge.unavailable { background: #ef4444; color: white; }
        .catalog-card-info { padding: 20px; }
        .catalog-card-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 6px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .catalog-card-author { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 12px; }
        .catalog-card-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 0.8rem;
            color: var(--gray-400);
            margin-bottom: 16px;
        }
        .catalog-card-meta span { display: flex; align-items: center; gap: 5px; }
        .catalog-card-meta i { color: var(--gray-600); }
        .catalog-card-actions {
            display: flex;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            text-decoration: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            flex: 1;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(220,38,38,0.4);
            color: white;
        }
        .btn-secondary {
            background: var(--gray-100);
            color: var(--gray-600);
            padding: 10px 14px;
        }
        .btn-secondary:hover { background: var(--gray-200); }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 48px;
        }
        .pagination a, .pagination span {
            padding: 10px 16px;
            border: 2px solid var(--gray-200);
            border-radius: 10px;
            color: var(--gray-600);
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
        }
        .pagination a:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }
        .pagination .active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        /* Footer */
        footer {
            background: var(--dark);
            color: white;
            padding: 60px 24px 30px;
        }
        .footer-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr repeat(3, 1fr);
            gap: 50px;
        }
        @media (max-width: 768px) {
            .footer-grid { grid-template-columns: 1fr; gap: 30px; }
        }
        .footer-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        .footer-logo img { width: 45px; height: 45px; }
        .footer-logo span {
            font-family: 'Lora', serif;
            font-size: 1.4rem;
            font-weight: 700;
        }
        .footer-logo span span { color: var(--primary); }
        footer p { color: var(--gray-400); line-height: 1.7; }
        footer h4 { margin-bottom: 20px; font-family: 'Inter', sans-serif; }
        footer ul { list-style: none; }
        footer li { margin-bottom: 12px; }
        footer a { color: var(--gray-400); }
        footer a:hover { color: var(--primary); padding-left: 5px; }
        .footer-bottom {
            max-width: 1400px;
            margin: 50px auto 0;
            padding-top: 25px;
            border-top: 1px solid rgba(255,255,255,0.1);
            text-align: center;
            color: var(--gray-400);
        }

        /* Scroll animations */
        .scroll-animate { opacity: 0; transform: translateY(30px); transition: all 0.6s ease; }
        .scroll-animate.visible { opacity: 1; transform: translateY(0); }
    </style>
</head>
<body>
    <!-- Header -->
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
                <li><a href="index.php"><i class="fas fa-home me-2"></i> Home</a></li>
                <li><a href="opac.php" class="active"><i class="fas fa-book me-2"></i> Catalog</a></li>
                <li><a href="eresources.php"><i class="fas fa-database me-2"></i> E-Resources</a></li>
                <li><a href="events.php"><i class="fas fa-calendar-alt me-2"></i> Events</a></li>
                <li><a href="rooms.php"><i class="fas fa-door-open me-2"></i> Study Rooms</a></li>
                <li><a href="login.php" class="login-btn"><i class="fas fa-user-circle me-2"></i> Login</a></li>
            </ul>
        </nav>
    </header>

    <!-- Hero -->
    <section class="catalog-hero">
        <div class="container">
            <nav aria-label="breadcrumb" style="margin-bottom:15px;">
                <a href="index.php" style="color:rgba(255,255,255,0.7);text-decoration:none;">Home</a>
                <span style="color:rgba(255,255,255,0.4);margin:0 8px;">/</span>
                <span style="color:white;">Library Catalog</span>
            </nav>
            <h1><i class="fas fa-search"></i> Library Catalog</h1>
            <p>Search our collection of <?= number_format($total) ?> books, journals, and digital resources</p>
            <form class="hero-search" action="opac.php" method="GET">
                <input type="text" name="search" placeholder="Search by title, author, ISBN, or keyword..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit"><i class="fas fa-search"></i> Search</button>
            </form>
            <?php if ($search || $category || $language): ?>
            <div style="margin-top: 16px; position: relative;">
                <a href="opac.php" class="btn btn-primary" style="display: inline-flex; border-radius: 50px; background: white; color: var(--primary);">
                    <i class="fas fa-times"></i> Clear Filters
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Main Content -->
    <div class="main-content">
        <div class="catalog-layout">
            <!-- Filters -->
            <aside class="filters-panel scroll-animate">
                <form method="GET" action="opac.php" id="filterForm">
                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                    
                    <div class="filter-section">
                        <h4 class="filter-title"><i class="fas fa-th-large"></i> Categories</h4>
                        <div class="filter-options">
                            <label class="filter-option <?= empty($category) ? 'active' : '' ?>">
                                <span class="filter-checkbox"></span>
                                <span>All Categories</span>
                                <span class="filter-count"><?= number_format($total) ?></span>
                                <input type="radio" name="category" value="" <?= empty($category) ? 'checked' : '' ?>>
                            </label>
                            <?php foreach ($categories as $cat): 
                                $count = $categoryCounts[$cat['id']] ?? 0;
                                if ($count > 0):
                            ?>
                            <label class="filter-option <?= $category == $cat['id'] ? 'active' : '' ?>">
                                <span class="filter-checkbox"></span>
                                <span><?= htmlspecialchars($cat['name']) ?></span>
                                <span class="filter-count"><?= $count ?></span>
                                <input type="radio" name="category" value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'checked' : '' ?>>
                            </label>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    </div>
                    
                    <div class="filter-section">
                        <h4 class="filter-title"><i class="fas fa-language"></i> Language</h4>
                        <div class="filter-options">
                            <label class="filter-option <?= empty($language) ? 'active' : '' ?>">
                                <span class="filter-checkbox"></span>
                                <span>All Languages</span>
                                <input type="radio" name="language" value="" <?= empty($language) ? 'checked' : '' ?>>
                            </label>
                            <label class="filter-option <?= $language === 'English' ? 'active' : '' ?>">
                                <span class="filter-checkbox"></span>
                                <span>English</span>
                                <input type="radio" name="language" value="English" <?= $language === 'English' ? 'checked' : '' ?>>
                            </label>
                            <label class="filter-option <?= $language === 'Amharic' ? 'active' : '' ?>">
                                <span class="filter-checkbox"></span>
                                <span>አማርኛ</span>
                                <input type="radio" name="language" value="Amharic" <?= $language === 'Amharic' ? 'checked' : '' ?>>
                            </label>
                        </div>
                    </div>
                    
                    <div class="filter-section">
                        <h4 class="filter-title"><i class="fas fa-bookmark"></i> Item Type</h4>
                        <div class="filter-options">
                            <label class="filter-option <?= empty($item_type) ? 'active' : '' ?>">
                                <span class="filter-checkbox"></span>
                                <span>All Types</span>
                                <input type="radio" name="item_type" value="" <?= empty($item_type) ? 'checked' : '' ?>>
                            </label>
                            <label class="filter-option <?= $item_type === 'book' ? 'active' : '' ?>">
                                <span class="filter-checkbox"></span>
                                <span><i class="fas fa-book"></i> Books</span>
                                <input type="radio" name="item_type" value="book" <?= $item_type === 'book' ? 'checked' : '' ?>>
                            </label>
                            <label class="filter-option <?= $item_type === 'reference' ? 'active' : '' ?>">
                                <span class="filter-checkbox"></span>
                                <span><i class="fas fa-bookmark"></i> Reference</span>
                                <input type="radio" name="item_type" value="reference" <?= $item_type === 'reference' ? 'checked' : '' ?>>
                            </label>
                            <label class="filter-option <?= $item_type === 'journal' ? 'active' : '' ?>">
                                <span class="filter-checkbox"></span>
                                <span><i class="fas fa-newspaper"></i> Journals</span>
                                <input type="radio" name="item_type" value="journal" <?= $item_type === 'journal' ? 'checked' : '' ?>>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                </form>
            </aside>
            
            <!-- Results -->
            <main>
                <div class="results-header scroll-animate">
                    <div class="results-count">
                        Showing <strong><?= number_format($total) ?></strong> results
                        <?php if ($search): ?> for "<strong><?= htmlspecialchars($search) ?></strong>" <?php endif; ?>
                    </div>
                    <form method="GET" action="opac.php" style="display: flex; gap: 12px; align-items: center;">
                        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                        <input type="hidden" name="category" value="<?= $category ?>">
                        <input type="hidden" name="language" value="<?= $language ?>">
                        <select name="sort" class="sort-select" onchange="this.form.submit()">
                            <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Most Recent</option>
                            <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title A-Z</option>
                            <option value="author" <?= $sort === 'author' ? 'selected' : '' ?>>Author A-Z</option>
                            <option value="year" <?= $sort === 'year' ? 'selected' : '' ?>>Year</option>
                            <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
                        </select>
                    </form>
                </div>
                
                <!-- Did You Mean Suggestion -->
                <?php if ($suggestion): ?>
                <div style="background: linear-gradient(135deg, #fef3c7, #fde68a); border-left: 4px solid #f59e0b; border-radius: 8px; padding: 16px 20px; margin-bottom: 24px;">
                    <p style="margin: 0; color: #92400e;">
                        <i class="fas fa-lightbulb" style="margin-right: 8px; color: #f59e0b;"></i>
                        Did you mean: <a href="opac.php?search=<?= urlencode($suggestion) ?>" style="font-weight: bold; color: #b45309;">"<?= htmlspecialchars(ucwords($suggestion)) ?></a>?
                    </p>
                </div>
                <?php endif; ?>
                
                <?php if (empty($books)): ?>
                <div class="empty-state" style="text-align: center; padding: 80px 24px; background: white; border-radius: 16px;">
                    <i class="fas fa-search" style="font-size: 5rem; color: var(--gray-200); margin-bottom: 24px;"></i>
                    <h3 style="font-size: 1.5rem; color: var(--gray-800); margin-bottom: 12px;">No books found</h3>
                    <p style="color: var(--text-muted); margin-bottom: 28px;">Try adjusting your search or filters to find what you're looking for.</p>
                    <a href="opac.php" class="btn btn-primary"><i class="fas fa-redo"></i> Clear Search</a>
                </div>
                <?php else: ?>
                <div class="catalog-grid">
                    <?php foreach ($books as $book): 
                    $catClass = 'default';
                    $catName = strtolower($book['cat_name'] ?? '');
                    if (strpos($catName, 'computer') !== false) $catClass = 'computer';
                    elseif (strpos($catName, 'philosophy') !== false) $catClass = 'philosophy';
                    elseif (strpos($catName, 'science') !== false) $catClass = 'science';
                    elseif (strpos($catName, 'literature') !== false) $catClass = 'literature';
                    elseif (strpos($catName, 'history') !== false || strpos($catName, 'ethiopian') !== false) $catClass = 'history';
                    elseif (strpos($catName, 'technology') !== false) $catClass = 'technology';
                    elseif (strpos($catName, 'ethiopian') !== false) $catClass = 'ethiopian';
                    elseif (strpos($catName, 'elementary') !== false || strpos($catName, 'children') !== false) $catClass = 'children';
                    elseif (strpos($catName, 'reference') !== false) $catClass = 'reference';
                    
                    // Rating display
                    $rating = $book['average_rating'] ?? null;
                    $reviewCount = $book['review_count'] ?? 0;
                    
                    // Cover image priority: stored > fetched from OpenLibrary
                    $coverImg = !empty($book['cover_image']) ? $book['cover_image'] : ($book['fetched_cover'] ?? '');
                    $fallbackPlaceholder = '<div class="book-cover ' . $catClass . '"><div class="book-spine"></div><i class="fas fa-book book-icon"></i><span class="category-label">' . htmlspecialchars(substr($book['cat_name'] ?? 'Book', 0, 15)) . '</span></div>';
                    ?>
                    <div class="catalog-card scroll-animate">
                        <div class="catalog-card-cover" id="cover-<?= $book['id'] ?>">
                            <?php if (!empty($coverImg)): ?>
                            <img src="<?= htmlspecialchars($coverImg) ?>" alt="<?= htmlspecialchars($book['title']) ?>" onerror="document.getElementById('cover-<?= $book['id'] ?>').innerHTML='<?= addslashes($fallbackPlaceholder) ?>'">
                            <?php else: ?>
                            <?= $fallbackPlaceholder ?>
                            <?php endif; ?>
                            <span class="avail-badge <?= ($book['avail'] ?? 0) > 0 ? 'available' : 'unavailable' ?>">
                                <?= ($book['avail'] ?? 0) > 0 ? ($book['avail'] . ' Available') : 'Unavailable' ?>
                            </span>
                            <?php if (!empty($book['url']) || !empty($book['digital_file'])): ?>
                            <a href="opac-preview.php?id=<?= $book['id'] ?>" class="preview-btn">
                                <i class="fas fa-eye"></i> Preview Book
                            </a>
                            <?php endif; ?>
                        </div>
                        <div class="catalog-card-info">
                            <h3 class="catalog-card-title"><?= htmlspecialchars($book['title']) ?></h3>
                            <p class="catalog-card-author"><?= htmlspecialchars($book['author'] ?? 'Unknown Author') ?></p>
                            <div class="catalog-card-meta">
                                <?php if ($rating): ?>
                                <span style="color: #f59e0b;">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <i class="fas fa-star" style="font-size:0.75rem;"></i>
                                    <?php endfor; ?>
                                    <span style="color:#6b7280;font-size:0.75rem;">(<?= $reviewCount ?>)</span>
                                </span>
                                <?php endif; ?>
                                <span><i class="fas fa-language"></i> <?= htmlspecialchars($book['language'] ?? 'English') ?></span>
                                <span><i class="fas fa-calendar"></i> <?= htmlspecialchars($book['publish_year'] ?? 'N/A') ?></span>
                            </div>
                            <div class="catalog-card-actions">
                                <a href="opac-detail.php?id=<?= $book['id'] ?>" class="btn btn-primary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="#" class="btn btn-secondary" title="Add to Wishlist">
                                    <i class="fas fa-heart"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($total > $per_page): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&category=<?= $category ?>&language=<?= $language ?>&sort=<?= $sort ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($page + 2, ceil($total / $per_page)); $i++): ?>
                    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= $category ?>&language=<?= $language ?>&sort=<?= $sort ?>" 
                       class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($page < ceil($total / $per_page)): ?>
                    <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&category=<?= $category ?>&language=<?= $language ?>&sort=<?= $sort ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="footer-grid">
            <div>
                <div class="footer-logo">
                    <img src="assets/images/logo.jpg" alt="OSTSC Library">
                    <span>OSTSC <span>Library</span></span>
                </div>
                <p>Your gateway to knowledge. Committed to excellence in digital information services for the Oromia region.</p>
            </div>
            <div>
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="opac.php">Catalog</a></li>
                    <li><a href="eresources.php">E-Resources</a></li>
                    <li><a href="events.php">Events</a></li>
                    <li><a href="rooms.php">Study Rooms</a></li>
                </ul>
            </div>
            <div>
                <h4>Contact</h4>
                <ul>
                    <li>Adama, Oromia, Ethiopia</li>
                    <li>admin@ostsc.org.et</li>
                    <li>+251 22 123 4567</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> Oromia Science Cafe Library. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="assets/js/enhancements.js"></script>
    <script>
        document.querySelectorAll('.filter-option').forEach(option => {
            option.addEventListener('click', function() {
                this.querySelector('input').checked = true;
                document.getElementById('filterForm').submit();
            });
        });
    </script>
</body>
</html>
