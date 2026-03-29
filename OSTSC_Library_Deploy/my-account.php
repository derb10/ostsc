<?php
require_once 'config/config.php';
require_once 'config/session.php';
requireLogin();
require_once 'config/database.php';
$db = Database::getInstance();
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_reservation'])) {
    $res_id = intval($_POST['reservation_id']);
    $res = $db->fetchOne("SELECT * FROM room_reservations WHERE id = ? AND user_id = ? AND status IN ('pending', 'approved')", [$res_id, $user_id]);
    if ($res) {
        $hours_until = (strtotime($res['reservation_date'] . ' ' . $res['start_time']) - time()) / 3600;
        if ($hours_until >= 2) {
            $db->update('room_reservations', ['status' => 'cancelled'], 'id = ?', [$res_id]);
            $_SESSION['success_message'] = 'Room reservation cancelled successfully.';
        } else {
            $_SESSION['error_message'] = 'Cannot cancel reservation less than 2 hours before start time.';
        }
    }
    header('Location: my-account.php');
    exit;
}

$my_loans = $db->fetchAll("SELECT l.*, b.title, i.barcode, DATEDIFF(l.due_date, CURDATE()) as days_left
    FROM loans l JOIN items i ON l.item_id = i.id JOIN books b ON i.book_id = b.id
    WHERE l.user_id = ? AND l.status IN ('active', 'overdue') ORDER BY l.due_date ASC", [$user_id]);

$my_history = $db->fetchAll("SELECT l.*, b.title, i.barcode
    FROM loans l JOIN items i ON l.item_id = i.id JOIN books b ON i.book_id = b.id
    WHERE l.user_id = ? AND l.status = 'returned' ORDER BY l.return_date DESC LIMIT 10", [$user_id]);

$my_wishlist = $db->fetchAll("SELECT w.*, b.title, b.author, b.cover_image
    FROM wishlists w JOIN books b ON w.book_id = b.id WHERE w.user_id = ? ORDER BY w.created_at DESC", [$user_id]);

$my_reservations = $db->fetchAll("SELECT r.*, rm.name as room_name, rm.room_number
    FROM room_reservations r JOIN rooms rm ON r.room_id = rm.id
    WHERE r.user_id = ? AND r.status IN ('pending', 'approved') ORDER BY r.reservation_date DESC", [$user_id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - Oromia Science Cafe Library</title>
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
        body { font-family: 'Inter', sans-serif; background: var(--gray-100); color: var(--gray-800); line-height: 1.6; }
        h1, h2, h3 { font-family: 'Lora', serif; font-weight: 700; }
        
        header { position: fixed; top: 0; left: 0; right: 0; z-index: 1000; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 12px 0; box-shadow: var(--shadow); }
        .navbar { max-width: 1400px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .logo-container img { height: 45px; width: auto; border-radius: 8px; }
        .logo-text { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; color: var(--gray-800); }
        .logo-text span { color: var(--primary); }
        .nav-links { display: flex; list-style: none; gap: 8px; align-items: center; }
        .nav-links a { display: flex; padding: 10px 18px; color: var(--gray-600); font-weight: 500; border-radius: 8px; transition: var(--transition); }
        .nav-links a:hover, .nav-links a.active { color: var(--primary); background: var(--primary-light); }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 8px; font-weight: 600; text-decoration: none; transition: var(--transition); border: none; cursor: pointer; font-size: 0.9rem; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-dark { background: var(--dark); color: white; }
        .mobile-menu-btn { display: none; background: none; border: none; font-size: 1.5rem; color: var(--gray-600); cursor: pointer; }
        @media (max-width: 1024px) { .mobile-menu-btn { display: block; } .nav-links { display: none; position: fixed; top: 70px; left: 0; right: 0; background: white; flex-direction: column; padding: 20px; box-shadow: var(--shadow); } .nav-links.active { display: flex; } }
        
        .page-hero { background: linear-gradient(135deg, var(--dark) 0%, var(--primary-dark) 100%); padding: 140px 0 60px; color: white; }
        .page-hero::before { content: ''; position: absolute; inset: 0; background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
        .user-profile { display: flex; align-items: center; gap: 25px; position: relative; }
        .user-avatar { width: 90px; height: 90px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 2.5rem; font-weight: bold; border: 4px solid rgba(255,255,255,0.3); }
        .user-info h1 { font-size: 2rem; margin-bottom: 5px; }
        .user-info p { opacity: 0.8; }
        
        .main-content { padding: 60px 0; }
        .container { max-width: 1400px; margin: 0 auto; padding: 0 24px; }
        
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 30px; }
        .dashboard-card { background: white; border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow); }
        .dashboard-card h3 { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid var(--gray-100); color: var(--dark); }
        .dashboard-card h3 .count { background: var(--primary); color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.85rem; }
        
        .loan-item, .history-item, .wishlist-item, .reservation-item { padding: 20px; border: 2px solid var(--gray-100); border-radius: 12px; margin-bottom: 12px; transition: var(--transition); }
        .loan-item:hover, .history-item:hover { border-color: var(--primary); }
        .loan-item.overdue { border-left: 5px solid #ef4444; background: #fef2f2; }
        .loan-item.due-soon { border-left: 5px solid #f59e0b; }
        .item-title { font-weight: 600; margin-bottom: 8px; color: var(--dark); }
        .item-meta { color: var(--gray-600); font-size: 0.9rem; display: flex; align-items: center; gap: 8px; }
        .due-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; margin-top: 12px; }
        .due-badge.overdue { background: #ef4444; color: white; }
        .due-badge.soon { background: #f59e0b; color: white; }
        .due-badge.normal { background: #10b981; color: white; }
        
        .wishlist-item { display: flex; gap: 15px; align-items: center; }
        .wishlist-item .book-thumb { width: 50px; height: 70px; background: linear-gradient(135deg, var(--dark), var(--primary)); border-radius: 6px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .wishlist-item .book-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .wishlist-item .book-thumb svg { width: 30px; height: 30px; fill: white; opacity: 0.5; }
        
        .quick-actions { margin-top: 50px; }
        .quick-actions h2 { margin-bottom: 25px; color: var(--dark); }
        .quick-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px; }
        .quick-card { background: white; padding: 30px 20px; border-radius: var(--radius); text-align: center; box-shadow: var(--shadow); transition: var(--transition); border: 2px solid transparent; text-decoration: none; color: var(--dark); }
        .quick-card:hover { border-color: var(--primary); transform: translateY(-5px); }
        .quick-card i { font-size: 2rem; color: var(--primary); margin-bottom: 15px; }
        .quick-card h4 { margin-bottom: 5px; font-size: 1rem; }
        .quick-card p { font-size: 0.85rem; color: var(--gray-600); }
        
        footer { background: var(--dark); color: white; padding: 40px 0 20px; }
        footer p { color: rgba(255,255,255,0.6); text-align: center; }
    </style>
</head>
<body>
    <header>
        <nav class="navbar">
            <a href="index.php" class="logo-container">
                <img src="assets/images/logo.jpg" alt="Oromia Science Cafe Library">
                <span class="logo-text"><span>Oromia Science Cafe</span></span>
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
            <div class="user-profile">
                <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
                <div class="user-info">
                    <h1><?php echo htmlspecialchars($_SESSION['user_name']); ?></h1>
                    <p><i class="fas fa-envelope" style="margin-right:8px;"></i><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
                </div>
            </div>
        </div>
    </div>

    <section class="main-content">
        <div class="container">
            <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert" style="background:#dcfce7;color:#10b981;padding:16px 20px;border-radius:12px;margin-bottom:20px;display:flex;align-items:center;gap:12px;">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <?php unset($_SESSION['success_message']); endif; ?>
            <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert" style="background:#fef2f2;color:#ef4444;padding:16px 20px;border-radius:12px;margin-bottom:20px;display:flex;align-items:center;gap:12px;">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($_SESSION['error_message']) ?>
            </div>
            <?php unset($_SESSION['error_message']); endif; ?>
            
            <div class="dashboard-grid">
                <div class="dashboard-card">
                    <h3><i class="fas fa-book-reader" style="color:var(--primary);margin-right:10px;"></i>Current Loans <span class="count"><?php echo count($my_loans); ?></span></h3>
                    <?php if (empty($my_loans)): ?>
                        <div style="text-align:center;padding:40px;color:var(--gray-600);">
                            <i class="fas fa-inbox" style="font-size:3rem;color:var(--gray-400);margin-bottom:15px;"></i>
                            <p>No active loans</p>
                            <a href="opac.php" class="btn btn-primary" style="margin-top:15px;"><i class="fas fa-search"></i> Browse Books</a>
                        </div>
                    <?php else: foreach ($my_loans as $loan):
                        $is_overdue = $loan['days_left'] < 0;
                        $due_soon = $loan['days_left'] >= 0 && $loan['days_left'] <= 3;
                    ?>
                        <div class="loan-item <?php echo $is_overdue ? 'overdue' : ($due_soon ? 'due-soon' : ''); ?>">
                            <div class="item-title"><?php echo htmlspecialchars($loan['title']); ?></div>
                            <div class="item-meta"><i class="fas fa-barcode" style="color:var(--primary);"></i><?php echo htmlspecialchars($loan['barcode']); ?></div>
                            <div class="item-meta"><i class="fas fa-calendar" style="color:var(--primary);"></i>Borrowed: <?php echo date('M d, Y', strtotime($loan['loan_date'])); ?></div>
                            <div class="item-meta"><i class="fas fa-clock" style="color:var(--primary);"></i>Due: <?php echo date('M d, Y', strtotime($loan['due_date'])); ?></div>
                            <span class="due-badge <?php echo $is_overdue ? 'overdue' : ($due_soon ? 'soon' : 'normal'); ?>">
                                <?php if ($is_overdue): ?><i class="fas fa-exclamation-circle"></i><?php echo abs($loan['days_left']); ?> days overdue
                                <?php elseif ($due_soon): ?><i class="fas fa-clock"></i>Due in <?php echo $loan['days_left']; ?> days
                                <?php else: ?><i class="fas fa-check-circle"></i><?php echo $loan['days_left']; ?> days remaining<?php endif; ?>
                            </span>
                        </div>
                    <?php endforeach; endif; ?>
                </div>

                <div class="dashboard-card">
                    <h3><i class="fas fa-heart" style="color:var(--primary);margin-right:10px;"></i>Wishlist <span class="count"><?php echo count($my_wishlist); ?></span></h3>
                    <?php if (empty($my_wishlist)): ?>
                        <div style="text-align:center;padding:40px;color:var(--gray-600);">
                            <i class="fas fa-heart-broken" style="font-size:3rem;color:var(--gray-400);margin-bottom:15px;"></i>
                            <p>Your wishlist is empty</p>
                            <a href="opac.php" class="btn btn-primary" style="margin-top:15px;"><i class="fas fa-search"></i> Browse Books</a>
                        </div>
                    <?php else: foreach ($my_wishlist as $item): ?>
                        <div class="wishlist-item">
                            <div class="book-thumb">
                                <?php if ($item['cover_image']): ?><img src="<?php echo htmlspecialchars($item['cover_image']); ?>" alt=""><?php else: ?><svg viewBox="0 0 24 24"><path d="M18 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg><?php endif; ?>
                            </div>
                            <div style="flex:1;">
                                <div class="item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                <div class="item-meta"><?php echo htmlspecialchars($item['author'] ?? 'Unknown'); ?></div>
                            </div>
                            <a href="opac-detail.php?id=<?php echo $item['book_id']; ?>" class="btn btn-dark" style="padding:8px 15px;font-size:0.85rem;"><i class="fas fa-eye"></i></a>
                        </div>
                    <?php endforeach; endif; ?>
                </div>

                <div class="dashboard-card">
                    <h3><i class="fas fa-door-open" style="color:var(--primary);margin-right:10px;"></i>Room Reservations <span class="count"><?php echo count($my_reservations); ?></span></h3>
                    <?php if (empty($my_reservations)): ?>
                        <div style="text-align:center;padding:40px;color:var(--gray-600);">
                            <i class="fas fa-calendar-times" style="font-size:3rem;color:var(--gray-400);margin-bottom:15px;"></i>
                            <p>No room reservations</p>
                            <a href="rooms.php" class="btn btn-primary" style="margin-top:15px;"><i class="fas fa-plus"></i> Book a Room</a>
                        </div>
                    <?php else: foreach ($my_reservations as $res):
                        $can_cancel = (strtotime($res['reservation_date'] . ' ' . $res['start_time']) - time()) >= 7200;
                    ?>
                        <div class="reservation-item">
                            <div class="item-title"><i class="fas fa-door-open" style="color:var(--primary);margin-right:8px;"></i><?php echo htmlspecialchars($res['room_name']); ?></div>
                            <div class="item-meta"><i class="fas fa-hashtag"></i><?php echo htmlspecialchars($res['room_number']); ?></div>
                            <div class="item-meta"><i class="fas fa-calendar-day"></i><?php echo date('M d, Y', strtotime($res['reservation_date'])); ?></div>
                            <div class="item-meta"><i class="fas fa-clock"></i><?php echo date('g:i A', strtotime($res['start_time'])); ?> - <?php echo date('g:i A', strtotime($res['end_time'])); ?></div>
                            <span class="due-badge <?php echo $res['status'] === 'approved' ? 'normal' : 'soon'; ?>">
                                <i class="fas <?php echo $res['status'] === 'approved' ? 'fa-check' : 'fa-hourglass-half'; ?>"></i><?php echo ucfirst($res['status']); ?>
                            </span>
                            <?php if ($can_cancel): ?>
                            <form method="POST" style="margin-top:12px;">
                                <input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>">
                                <button type="submit" name="cancel_reservation" class="btn btn-sm" style="background:#ef4444;color:white;padding:8px 16px;" onclick="return confirm('Cancel this room reservation?');">
                                    <i class="fas fa-times"></i> Cancel Reservation
                                </button>
                            </form>
                            <?php else: ?>
                            <span style="display:block;margin-top:8px;font-size:0.8rem;color:#ef4444;"><i class="fas fa-info-circle"></i> Too late to cancel (within 2 hours)</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; endif; ?>
                </div>

                <div class="dashboard-card">
                    <h3><i class="fas fa-history" style="color:var(--primary);margin-right:10px;"></i>Reading History</h3>
                    <?php if (empty($my_history)): ?>
                        <div style="text-align:center;padding:40px;color:var(--gray-600);">
                            <i class="fas fa-book-open" style="font-size:3rem;color:var(--gray-400);margin-bottom:15px;"></i>
                            <p>No reading history yet</p>
                        </div>
                    <?php else: foreach ($my_history as $item): ?>
                        <div class="history-item">
                            <div class="item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                            <div class="item-meta"><i class="fas fa-undo"></i>Returned: <?php echo date('M d, Y', strtotime($item['return_date'])); ?></div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>

                <div class="dashboard-card">
                    <h3><i class="fas fa-shield-alt" style="color:var(--primary);margin-right:10px;"></i>Account Security</h3>
                    <p style="color:var(--gray-600);margin-bottom:20px;">For security, sensitive operations require password confirmation.</p>
                    <div style="display:flex;flex-direction:column;gap:15px;">
                        <a href="change-password.php" class="btn btn-dark" style="justify-content:center;">
                            <i class="fas fa-key"></i> Change Password
                        </a>
                        <a href="edit-profile.php" class="btn btn-secondary" style="justify-content:center;">
                            <i class="fas fa-user-edit"></i> Edit Profile
                        </a>
                    </div>
                </div>
            </div>

            <div class="quick-actions">
                <h2><i class="fas fa-bolt" style="color:var(--primary);margin-right:10px;"></i>Quick Actions</h2>
                <div class="quick-grid">
                    <a href="opac.php" class="quick-card"><i class="fas fa-search"></i><h4>Browse Books</h4><p>Explore catalog</p></a>
                    <a href="rooms.php" class="quick-card"><i class="fas fa-door-open"></i><h4>Book Room</h4><p>Reserve a study room</p></a>
                    <a href="events.php" class="quick-card"><i class="fas fa-calendar-alt"></i><h4>Events</h4><p>View upcoming events</p></a>
                    <a href="eresources.php" class="quick-card"><i class="fas fa-laptop"></i><h4>E-Resources</h4><p>Digital collections</p></a>
                    <a href="circulation-rules.php" class="quick-card"><i class="fas fa-book"></i><h4>Library Rules</h4><p>Borrowing guidelines</p></a>
                    <a href="help.php" class="quick-card"><i class="fas fa-question-circle"></i><h4>Help</h4><p>FAQs & support</p></a>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Oromia Science Cafe Library. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>
