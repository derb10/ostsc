<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

if (isset($_GET['reserve'])) {
    $book_id = intval($_GET['reserve']);
    $_POST['action'] = 'reserve';
    $_POST['book_id'] = $book_id;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'reserve') {
        $book_id = intval($_POST['book_id'] ?? 0);
        if ($book_id > 0) {
            $book = $db->fetchOne("SELECT * FROM books WHERE id = ? AND withdrawn = 0", [$book_id]);
            if ($book) {
                $existing = $db->fetchOne("SELECT * FROM book_reservations WHERE user_id = ? AND book_id = ? AND status IN ('pending', 'available')", [$user_id, $book_id]);
                if ($existing) { $error = 'You already have a reservation for this book.'; }
                else {
                    $max_holds = intval($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'max_holds_per_user'")['setting_value'] ?? 3);
                    $current_holds = $db->fetchOne("SELECT COUNT(*) as count FROM book_reservations WHERE user_id = ? AND status IN ('pending', 'available')", [$user_id])['count'];
                    if ($current_holds >= $max_holds) { $error = "Maximum reservations reached ($max_holds)."; }
                    else {
                        $hold_expiry = intval($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'hold_expiry_days'")['setting_value'] ?? 7);
                        $expiry_date = date('Y-m-d', strtotime("+$hold_expiry days"));
                        $db->insert('book_reservations', ['book_id' => $book_id, 'user_id' => $user_id, 'expiry_date' => $expiry_date, 'status' => 'pending']);
                        $message = 'Book reserved successfully!';
                    }
                }
            } else { $error = 'Book not found.'; }
        }
    }
    if ($action === 'cancel') {
        $reservation_id = intval($_POST['reservation_id'] ?? 0);
        $db->update('book_reservations', ['status' => 'cancelled'], 'id = ?', [$reservation_id]);
        $message = 'Reservation cancelled.';
    }
}

$reservations = $db->fetchAll("SELECT br.*, b.title, b.author, b.cover_image FROM book_reservations br JOIN books b ON br.book_id = b.id WHERE br.user_id = ? ORDER BY br.reservation_date DESC", [$user_id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reservations - OSTSC Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/enhancements.css">
    <style>
        :root { --primary: #dc2626; --primary-dark: #991b1b; --primary-light: #fef2f2; --accent: #f59e0b; --dark: #1f2937; --white: #ffffff; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --gray-600: #4b5563; --shadow: 0 4px 20px rgba(0,0,0,0.08); --radius: 16px; --transition: all 0.3s ease; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--gray-100); color: #1f2937; line-height: 1.6; }
        h1, h2, h3, h4 { font-family: 'Lora', serif; font-weight: 700; }
        header { position: fixed; top: 0; left: 0; right: 0; z-index: 1000; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 12px 0; box-shadow: var(--shadow); }
        .navbar { max-width: 1400px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .logo-container img { height: 45px; width: auto; border-radius: 8px; }
        .logo-text { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; color: #1f2937; }
        .logo-text span { color: var(--primary); }
        .nav-links { display: flex; list-style: none; gap: 8px; align-items: center; }
        .nav-links a { display: flex; padding: 10px 18px; color: #4b5563; font-weight: 500; border-radius: 8px; transition: var(--transition); }
        .nav-links a:hover, .nav-links a.active { color: var(--primary); background: var(--primary-light); }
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
        
        .main-content { padding: 60px 0; }
        .container { max-width: 1000px; margin: 0 auto; padding: 0 24px; }
        
        .alert { padding: 16px 20px; border-radius: var(--radius); margin-bottom: 25px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        
        .reservation-card { background: white; border-radius: var(--radius); padding: 25px; margin-bottom: 20px; box-shadow: var(--shadow); display: flex; justify-content: space-between; align-items: center; border-left: 5px solid; transition: var(--transition); }
        .reservation-card:hover { transform: translateX(5px); }
        .reservation-card.pending { border-left-color: #f59e0b; }
        .reservation-card.available { border-left-color: #10b981; }
        .reservation-card.fulfilled { border-left-color: #3b82f6; }
        .reservation-card.cancelled { border-left-color: #6b7280; opacity: 0.7; }
        .reservation-card.expired { border-left-color: #ef4444; }
        
        .reservation-info { flex: 1; }
        .reservation-info h3 { margin-bottom: 5px; color: var(--dark); }
        .reservation-info p { color: var(--gray-600); margin-bottom: 8px; }
        .reservation-meta { display: flex; gap: 20px; font-size: 0.85rem; color: #6b7280; flex-wrap: wrap; }
        .reservation-meta span { display: flex; align-items: center; gap: 6px; }
        .reservation-meta i { color: var(--primary); }
        
        .status-badge { padding: 8px 16px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-available { background: #d1fae5; color: #065f46; }
        .status-fulfilled { background: #dbeafe; color: #1e40af; }
        .status-cancelled { background: #f3f4f6; color: #4b5563; }
        .status-expired { background: #fee2e2; color: #991b1b; }
        
        .empty-state { text-align: center; padding: 80px 40px; background: white; border-radius: var(--radius); box-shadow: var(--shadow); }
        .empty-state i { font-size: 4rem; color: var(--gray-200); margin-bottom: 20px; }
        .empty-state h3 { margin-bottom: 10px; color: var(--dark); }
        .empty-state p { color: var(--gray-600); margin-bottom: 20px; }
        
        .info-box { background: white; border-radius: var(--radius); padding: 25px; margin-top: 40px; box-shadow: var(--shadow); }
        .info-box h4 { margin-bottom: 15px; color: var(--dark); display: flex; align-items: center; gap: 10px; }
        .info-box h4 i { color: var(--primary); }
        .info-box ul { padding-left: 25px; color: var(--gray-600); }
        .info-box li { margin-bottom: 10px; }
        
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
                <li><a href="opac.php"><i class="fas fa-book"></i> Catalog</a></li>
                <li><a href="my-account.php" class="active"><i class="fas fa-user"></i> My Account</a></li>
                <li><a href="logout.php" class="btn btn-primary"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="page-hero">
        <div class="container">
            <h1><i class="fas fa-bookmark"></i> My Reservations</h1>
            <p>Track your book reservations and holds</p>
        </div>
    </div>

    <section class="main-content">
        <div class="container">
            <?php if ($message): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            
            <div style="margin-bottom:25px;"><a href="my-account.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Account</a></div>
            
            <?php if (empty($reservations)): ?>
                <div class="empty-state">
                    <i class="fas fa-bookmark"></i>
                    <h3>No Reservations</h3>
                    <p>You haven't reserved any books yet.</p>
                    <a href="opac.php" class="btn btn-primary"><i class="fas fa-search"></i> Browse Catalog</a>
                </div>
            <?php else: ?>
                <h2 style="margin-bottom:20px;">Your Reservations (<?php echo count($reservations); ?>)</h2>
                <?php foreach ($reservations as $res): ?>
                <div class="reservation-card <?php echo $res['status']; ?>">
                    <div class="reservation-info">
                        <h3><?php echo htmlspecialchars($res['title']); ?></h3>
                        <p><?php echo htmlspecialchars($res['author'] ?? 'Unknown Author'); ?></p>
                        <div class="reservation-meta">
                            <span><i class="fas fa-calendar"></i> Reserved: <?php echo date('M d, Y', strtotime($res['reservation_date'])); ?></span>
                            <?php if (!empty($res['expiry_date'])): ?>
                            <span><i class="fas fa-clock"></i> Expires: <?php echo date('M d, Y', strtotime($res['expiry_date'])); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:15px;">
                        <span class="status-badge status-<?php echo $res['status']; ?>"><i class="fas <?php echo $res['status'] === 'available' ? 'fa-check' : ($res['status'] === 'pending' ? 'fa-hourglass-half' : 'fa-times'); ?>"></i> <?php echo ucfirst($res['status']); ?></span>
                        <?php if ($res['status'] === 'pending'): ?>
                        <form method="POST" style="display:inline;"><input type="hidden" name="action" value="cancel"><input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>"><button type="submit" class="btn btn-outline" style="padding:8px 15px;font-size:0.85rem;border-color:#ef4444;color:#ef4444;"><i class="fas fa-times"></i> Cancel</button></form>
                        <?php elseif ($res['status'] === 'available'): ?>
                        <a href="admin/loans.php?action=checkout&item_id=<?php echo $res['item_id'] ?? ''; ?>" class="btn btn-primary" style="padding:8px 15px;font-size:0.85rem;"><i class="fas fa-book"></i> Borrow Now</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="info-box">
                <h4><i class="fas fa-info-circle"></i> How Reservations Work</h4>
                <ul>
                    <li>You can reserve up to 3 books at a time</li>
                    <li>Reservations are held for 7 days once available</li>
                    <li>You'll be notified when your reserved book becomes available</li>
                    <li>Cancel your reservation anytime if you no longer need the book</li>
                </ul>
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
