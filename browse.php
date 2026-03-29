<?php
/**
 * OSTSC Library - A-Z Browse
 * Browse books by title, author, or subject alphabetically
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/LibraryEnhancer.php';

$db = Database::getInstance();
$enhancer = new LibraryEnhancer();

$type = $_GET['type'] ?? 'title'; // title, author, subject
$letter = $_GET['letter'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 24;

$alphabet = range('A', 'Z');
$results = [];
$total = 0;

if ($letter && strlen($letter) === 1) {
    $letter = strtoupper($letter);
    
    if ($type === 'title') {
        $offset = ($page - 1) * $per_page;
        $results = $db->fetchAll("
            SELECT b.*, c.name as cat_name,
                (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail
            FROM books b 
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.withdrawn = 0 AND b.opac_visible = 1 AND UPPER(LEFT(b.title, 1)) = ?
            ORDER BY b.title
            LIMIT ? OFFSET ?
        ", [$letter, $per_page, $offset]);
        
        $countResult = $db->fetchOne("
            SELECT COUNT(*) as count FROM books 
            WHERE withdrawn = 0 AND opac_visible = 1 AND UPPER(LEFT(title, 1)) = ?
        ", [$letter]);
        $total = $countResult['count'] ?? 0;
    } elseif ($type === 'author') {
        $offset = ($page - 1) * $per_page;
        $results = $db->fetchAll("
            SELECT b.*, c.name as cat_name,
                (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail,
                (SELECT COUNT(*) FROM books WHERE author = b.author AND withdrawn = 0) as author_book_count
            FROM books b 
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.withdrawn = 0 AND b.opac_visible = 1 
            AND b.author IS NOT NULL AND b.author != '' 
            AND UPPER(LEFT(b.author, 1)) = ?
            GROUP BY b.author
            ORDER BY b.author
            LIMIT ? OFFSET ?
        ", [$letter, $per_page, $offset]);
        
        $countResult = $db->fetchOne("
            SELECT COUNT(DISTINCT author) as count FROM books 
            WHERE withdrawn = 0 AND opac_visible = 1 
            AND author IS NOT NULL AND author != '' 
            AND UPPER(LEFT(author, 1)) = ?
        ", [$letter]);
        $total = $countResult['count'] ?? 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse by <?php echo ucfirst($type); ?> - OSTSC Library</title>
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
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --radius: 16px;
            --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--white); color: var(--gray-800); line-height: 1.6; }
        h1, h2, h3 { font-family: 'Lora', serif; font-weight: 700; }
        a { color: var(--primary); text-decoration: none; transition: var(--transition); }
        
        header { position: fixed; top: 0; left: 0; right: 0; z-index: 1000; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 12px 0; box-shadow: var(--shadow); }
        .navbar { max-width: 1400px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .logo-container img { height: 45px; border-radius: 8px; }
        .logo-text { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; color: var(--gray-800); }
        .logo-text span { color: var(--primary); }
        .nav-links { display: flex; list-style: none; gap: 8px; align-items: center; }
        .nav-links a { padding: 10px 18px; color: var(--gray-600); font-weight: 500; border-radius: 8px; }
        .nav-links a:hover, .nav-links a.active { color: var(--primary); background: var(--primary-light); }
        .nav-links .login-btn { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white !important; margin-left: 8px; }
        
        .page-hero { background: linear-gradient(135deg, var(--dark) 0%, #374151 100%); padding: 140px 0 40px; text-align: center; }
        .page-hero h1 { color: white; font-size: 2rem; margin-bottom: 8px; }
        .page-hero p { color: rgba(255,255,255,0.8); }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 40px 24px; }
        
        .type-tabs { display: flex; gap: 12px; margin-bottom: 32px; justify-content: center; }
        .type-tab { padding: 12px 28px; border-radius: 50px; font-weight: 600; border: 2px solid var(--gray-200); background: white; color: var(--gray-600); cursor: pointer; transition: all 0.3s; }
        .type-tab:hover { border-color: var(--primary); color: var(--primary); }
        .type-tab.active { background: var(--primary); border-color: var(--primary); color: white; }
        
        .alphabet-nav { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin-bottom: 40px; }
        .alphabet-nav a { width: 48px; height: 48px; display: flex; align-items: center; justify-content: center; border-radius: 8px; font-weight: 700; font-size: 1.1rem; background: white; border: 2px solid var(--gray-200); color: var(--gray-600); transition: all 0.3s; }
        .alphabet-nav a:hover { background: var(--primary-light); border-color: var(--primary); color: var(--primary); }
        .alphabet-nav a.active { background: var(--primary); border-color: var(--primary); color: white; }
        
        .browse-results { margin-top: 24px; }
        .results-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; padding: 16px 24px; background: var(--gray-100); border-radius: 12px; }
        
        .results-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 24px; }
        
        .result-card { background: white; border: 1px solid var(--gray-200); border-radius: var(--radius); overflow: hidden; transition: all 0.3s; }
        .result-card:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(0,0,0,0.1); }
        .result-cover { height: 180px; display: flex; align-items: center; justify-content: center; background: var(--gray-100); position: relative; }
        .result-cover img { width: 100%; height: 100%; object-fit: cover; }
        .result-cover i { font-size: 3rem; color: var(--gray-400); }
        .result-info { padding: 16px; }
        .result-title { font-weight: 600; color: var(--dark); font-size: 0.95rem; margin-bottom: 4px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .result-author { font-size: 0.85rem; color: var(--gray-600); margin-bottom: 8px; }
        .result-meta { font-size: 0.8rem; color: var(--gray-400); display: flex; gap: 12px; }
        .result-meta span { display: flex; align-items: center; gap: 4px; }
        .result-count { background: var(--primary-light); color: var(--primary); padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        
        .author-result { padding: 20px; }
        .author-result h3 { font-size: 1.1rem; margin-bottom: 4px; }
        .author-result h3 a { color: var(--dark); }
        .author-result h3 a:hover { color: var(--primary); }
        
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 40px; }
        .pagination a, .pagination span { padding: 10px 16px; border: 2px solid var(--gray-200); border-radius: 8px; color: var(--gray-600); }
        .pagination a:hover { background: var(--primary); border-color: var(--primary); color: white; }
        .pagination .active { background: var(--primary); border-color: var(--primary); color: white; }
        
        .empty-state { text-align: center; padding: 80px 24px; background: var(--gray-100); border-radius: var(--radius); }
        .empty-state i { font-size: 4rem; color: var(--gray-300); margin-bottom: 16px; }
        .empty-state h3 { margin-bottom: 8px; color: var(--gray-600); }
        .empty-state p { color: var(--gray-400); }
        
        footer { background: var(--dark); color: white; padding: 40px 0 20px; margin-top: 60px; }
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
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="opac.php">Books</a></li>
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
            <h1><i class="fas fa-font" style="margin-right:12px;"></i>Browse by <?php echo ucfirst($type); ?></h1>
            <p>Explore our collection alphabetically</p>
        </div>
    </div>

    <div class="container">
        <!-- Type Tabs -->
        <div class="type-tabs">
            <a href="browse.php?type=title&letter=<?php echo $letter; ?>" class="type-tab <?php echo $type === 'title' ? 'active' : ''; ?>">
                <i class="fas fa-book"></i> Titles
            </a>
            <a href="browse.php?type=author&letter=<?php echo $letter; ?>" class="type-tab <?php echo $type === 'author' ? 'active' : ''; ?>">
                <i class="fas fa-user-pen"></i> Authors
            </a>
            <a href="browse.php?type=subject&letter=<?php echo $letter; ?>" class="type-tab <?php echo $type === 'subject' ? 'active' : ''; ?>">
                <i class="fas fa-tags"></i> Subjects
            </a>
        </div>
        
        <!-- Alphabet Navigation -->
        <nav class="alphabet-nav">
            <?php foreach ($alphabet as $l): ?>
            <a href="browse.php?type=<?php echo $type; ?>&letter=<?php echo $l; ?>" 
               class="<?php echo $letter === $l ? 'active' : ''; ?>">
                <?php echo $l; ?>
            </a>
            <?php endforeach; ?>
            <a href="browse.php?type=<?php echo $type; ?>" style="font-size:0.85rem;width:auto;padding:0 16px;">
                All
            </a>
        </nav>
        
        <?php if ($letter): ?>
        <div class="results-header">
            <div>
                <h2 style="font-size:1.2rem;"><?php echo $type === 'author' ? 'Authors' : 'Books'; ?> starting with "<?php echo $letter; ?>"</h2>
                <p style="color:var(--gray-600);margin-top:4px;"><?php echo number_format($total); ?> results</p>
            </div>
        </div>
        
        <?php if ($total > 0): ?>
        <div class="results-grid">
            <?php if ($type === 'author'): ?>
            <?php foreach ($results as $r): ?>
            <div class="result-card author-result">
                <h3><a href="opac.php?search=<?php echo urlencode($r['author']); ?>"><?php echo htmlspecialchars($r['author']); ?></a></h3>
                <span class="result-count"><i class="fas fa-book"></i> <?php echo $r['author_book_count']; ?> books</span>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <?php foreach ($results as $r): ?>
            <?php 
            $coverUrl = !empty($r['cover_image']) ? $r['cover_image'] : ($r['fetched_cover'] ?? '');
            ?>
            <a href="opac-detail.php?id=<?php echo $r['id']; ?>" class="result-card">
                <div class="result-cover">
                    <?php if (!empty($coverUrl)): ?>
                    <img src="<?php echo htmlspecialchars($coverUrl); ?>" alt="">
                    <?php else: ?>
                    <i class="fas fa-book"></i>
                    <?php endif; ?>
                </div>
                <div class="result-info">
                    <div class="result-title"><?php echo htmlspecialchars($r['title']); ?></div>
                    <div class="result-author"><?php echo htmlspecialchars($r['author'] ?? 'Unknown'); ?></div>
                    <div class="result-meta">
                        <span><i class="fas fa-language"></i> <?php echo htmlspecialchars($r['language'] ?? 'N/A'); ?></span>
                        <?php if ($r['avail'] > 0): ?>
                        <span style="color:#10b981;"><i class="fas fa-check-circle"></i> Available</span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if ($total > $per_page): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="browse.php?type=<?php echo $type; ?>&letter=<?php echo $letter; ?>&page=<?php echo $page - 1; ?>">
                <i class="fas fa-chevron-left"></i>
            </a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page - 2); $i <= min($page + 2, ceil($total / $per_page)); $i++): ?>
            <a href="browse.php?type=<?php echo $type; ?>&letter=<?php echo $letter; ?>&page=<?php echo $i; ?>" 
               class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
            
            <?php if ($page < ceil($total / $per_page)): ?>
            <a href="browse.php?type=<?php echo $type; ?>&letter=<?php echo $letter; ?>&page=<?php echo $page + 1; ?>">
                <i class="fas fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-search"></i>
            <h3>No <?php echo $type === 'author' ? 'authors' : 'books'; ?> found starting with "<?php echo $letter; ?>"</h3>
            <p>Try selecting a different letter or browse our <a href="opac.php">full catalog</a>.</p>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-font"></i>
            <h3>Select a Letter to Browse</h3>
            <p>Choose a letter from the alphabet above to explore our collection</p>
        </div>
        <?php endif; ?>
    </div>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> OSTSC Library. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>
