<?php
require_once 'config/config.php';
require_once 'config/session.php';
requireLogin();
require_once 'config/database.php';
$db = Database::getInstance();

if (isset($_GET['add'])) {
    $book_id = intval($_GET['add']);
    $existing = $db->fetchOne("SELECT id FROM wishlists WHERE user_id = ? AND book_id = ?", [$_SESSION['user_id'], $book_id]);
    if (!$existing) { $db->insert('wishlists', ['user_id' => $_SESSION['user_id'], 'book_id' => $book_id]); }
    header('Location: wishlist.php');
    exit;
}

if (isset($_GET['remove'])) {
    $id = intval($_GET['remove']);
    $db->delete('wishlists', 'id = ? AND user_id = ?', [$id, $_SESSION['user_id']]);
    header('Location: wishlist.php');
    exit;
}

$wishlists = $db->fetchAll("SELECT w.*, b.title, b.author, b.cover_image, b.shelf_number FROM wishlists w JOIN books b ON w.book_id = b.id WHERE w.user_id = ? ORDER BY w.created_at DESC", [$_SESSION['user_id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - Oromia Science Cafe Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/enhancements.css">
    <style>
        :root { --primary: #dc2626; --primary-dark: #991b1b; --primary-light: #fef2f2; --dark: #1f2937; --white: #ffffff; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --gray-600: #4b5563; --shadow: 0 4px 20px rgba(0,0,0,0.08); --radius: 16px; --transition: all 0.3s ease; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--gray-100); color: #1f2937; line-height: 1.6; }
        h1, h2, h3 { font-family: 'Lora', serif; font-weight: 700; }
        header { position: fixed; top: 0; left: 0; right: 0; z-index: 1000; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 12px 0; box-shadow: var(--shadow); }
        .navbar { max-width: 1400px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .logo-container img { height: 45px; width: auto; border-radius: 8px; }
        .logo-text { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; color: #1f2937; }
        .logo-text span { color: var(--primary); }
        .nav-links { display: flex; list-style: none; gap: 8px; align-items: center; }
        .nav-links a { display: flex; padding: 10px 18px; color: #4b5563; font-weight: 500; border-radius: 8px; transition: var(--transition); }
        .nav-links a:hover { color: var(--primary); background: var(--primary-light); }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 8px; font-weight: 600; text-decoration: none; transition: var(--transition); border: none; cursor: pointer; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-outline { background: transparent; border: 2px solid #1f2937; color: #1f2937; }
        .btn-dark { background: #1f2937; color: white; }
        .mobile-menu-btn { display: none; background: none; border: none; font-size: 1.5rem; color: #4b5563; cursor: pointer; }
        @media (max-width: 1024px) { .mobile-menu-btn { display: block; } .nav-links { display: none; position: fixed; top: 70px; left: 0; right: 0; background: white; flex-direction: column; padding: 20px; box-shadow: var(--shadow); } .nav-links.active { display: flex; } }
        
        .page-hero { background: linear-gradient(135deg, var(--dark) 0%, var(--primary-dark) 100%); padding: 140px 0 60px; text-align: center; position: relative; overflow: hidden; }
        .page-hero::before { content: ''; position: absolute; inset: 0; background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
        .page-hero h1 { color: white; font-size: 2.5rem; margin-bottom: 10px; position: relative; }
        .page-hero p { color: rgba(255,255,255,0.85); font-size: 1.1rem; position: relative; }
        .breadcrumb { margin-bottom: 10px; }
        .breadcrumb a { color: rgba(255,255,255,0.9); text-decoration: none; }
        
        .main-content { padding: 60px 0; }
        .container { max-width: 1000px; margin: 0 auto; padding: 0 24px; }
        
        .wishlist-item { display: flex; gap: 25px; background: white; padding: 25px; border-radius: var(--radius); margin-bottom: 20px; box-shadow: var(--shadow); align-items: center; transition: var(--transition); border: 2px solid transparent; }
        .wishlist-item:hover { border-color: var(--primary); transform: translateX(5px); }
        .wishlist-cover { width: 100px; height: 130px; background: linear-gradient(135deg, var(--dark), var(--primary)); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; overflow: hidden; }
        .wishlist-cover img { width: 100%; height: 100%; object-fit: cover; }
        .wishlist-cover svg { width: 50px; height: 50px; fill: white; opacity: 0.5; }
        .wishlist-info { flex: 1; }
        .wishlist-info h3 { margin-bottom: 8px; color: var(--dark); }
        .wishlist-info p { color: var(--gray-600); font-size: 0.95rem; display: flex; align-items: center; gap: 8px; }
        .wishlist-actions { display: flex; gap: 12px; }
        
        .empty-state { text-align: center; padding: 80px 40px; background: white; border-radius: var(--radius); box-shadow: var(--shadow); }
        .empty-state i { font-size: 4rem; color: var(--gray-200); margin-bottom: 20px; }
        .empty-state h3 { margin-bottom: 10px; color: var(--dark); }
        .empty-state p { color: var(--gray-600); margin-bottom: 20px; }
        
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
            <button class="mobile-menu-btn" onclick="document.querySelector('.nav-links').classList.toggle('active')"><i class="fas fa-bars"></i></button>
            <ul class="nav-links">
                <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="my-account.php"><i class="fas fa-user"></i> My Account</a></li>
                <li><a href="logout.php" class="btn btn-primary"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="page-hero">
        <div class="container">
            <p class="breadcrumb"><a href="admin/dashboard.php">Dashboard</a> / Wishlist</p>
            <h1><i class="fas fa-heart"></i> My Wishlist</h1>
            <p><?php echo count($wishlists); ?> books saved</p>
        </div>
    </div>

    <section class="main-content">
        <div class="container">
            <?php if (empty($wishlists)): ?>
                <div class="empty-state">
                    <i class="fas fa-heart-broken"></i>
                    <h3>Your wishlist is empty</h3>
                    <p>Start adding books to your wishlist by browsing our catalog.</p>
                    <a href="opac.php" class="btn btn-primary"><i class="fas fa-search"></i> Browse Books</a>
                </div>
            <?php else: ?>
                <?php foreach ($wishlists as $item): ?>
                <div class="wishlist-item">
                    <div class="wishlist-cover">
                        <?php if ($item['cover_image']): ?><img src="<?php echo htmlspecialchars($item['cover_image']); ?>" alt=""><?php else: ?><svg viewBox="0 0 24 24"><path d="M18 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg><?php endif; ?>
                    </div>
                    <div class="wishlist-info">
                        <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                        <p><i class="fas fa-user" style="color:var(--primary);"></i> <?php echo htmlspecialchars($item['author'] ?? 'Unknown'); ?></p>
                        <p><i class="fas fa-map-marker" style="color:var(--primary);"></i> Shelf: <?php echo htmlspecialchars($item['shelf_number'] ?? 'N/A'); ?></p>
                    </div>
                    <div class="wishlist-actions">
                        <a href="opac-detail.php?id=<?php echo $item['book_id']; ?>" class="btn btn-primary"><i class="fas fa-eye"></i> View</a>
                        <a href="?remove=<?php echo $item['id']; ?>" class="btn btn-dark" onclick="return confirm('Remove from wishlist?')"><i class="fas fa-trash"></i></a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> OSTSC Library. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>
