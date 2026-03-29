<?php
require_once '../config/config.php';
require_once '../config/session.php';
requireAdmin();

require_once '../config/database.php';
$db = Database::getInstance();

$page_title = 'Dashboard';

$stats = [];
$stats['books'] = $db->fetchOne("SELECT COUNT(*) as count FROM books WHERE withdrawn = 0")['count'];
$stats['members'] = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'member'")['count'];
$stats['active_loans'] = $db->fetchOne("SELECT COUNT(*) as count FROM loans WHERE status = 'active'")['count'];
$stats['overdue'] = $db->fetchOne("SELECT COUNT(*) as count FROM loans WHERE (status = 'active' OR status = 'overdue') AND due_date < CURDATE()")['count'];
$stats['pending_reservations'] = $db->fetchOne("SELECT COUNT(*) as count FROM room_reservations WHERE status = 'pending'")['count'];
$stats['pending_feedback'] = $db->fetchOne("SELECT COUNT(*) as count FROM feedback WHERE status = 'pending'")['count'];
$stats['new_messages'] = $db->fetchOne("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'")['count'];
$stats['reservations_today'] = $db->fetchOne("SELECT COUNT(*) as count FROM room_reservations WHERE reservation_date = CURDATE()")['count'];
$stats['total_fines'] = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM fines WHERE status = 'pending'")['total'];
$stats['new_members_this_month'] = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'member' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")['count'];

$recent_loans = $db->fetchAll("SELECT l.*, b.title, u.name as user_name 
    FROM loans l 
    JOIN items i ON l.item_id = i.id 
    JOIN books b ON i.book_id = b.id 
    JOIN users u ON l.user_id = u.id 
    ORDER BY l.created_at DESC LIMIT 10");

$recent_registrations = $db->fetchAll("SELECT * FROM users WHERE role = 'member' ORDER BY created_at DESC LIMIT 5");

$upcoming_events = $db->fetchAll("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date LIMIT 5");

$low_stock_books = $db->fetchAll("SELECT b.title, b.author, COUNT(i.id) as item_count,
    (SELECT COUNT(*) FROM loans l WHERE l.item_id = i.id AND l.status = 'active') as borrowed_count
    FROM books b 
    JOIN items i ON b.id = i.book_id 
    GROUP BY b.id 
    HAVING item_count <= 2
    LIMIT 5");

require_once 'template_start.php';
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
        <p class="breadcrumb">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>!</p>
    </div>
    <div class="header-actions">
        <a href="books.php?add=1" class="btn btn-primary"><i class="fas fa-plus"></i> Add Book</a>
        <a href="members.php?add=1" class="btn btn-dark"><i class="fas fa-user-plus"></i> Add Member</a>
    </div>
</div>

<div class="admin-stats">
    <div class="stat-card">
        <h3>Total Books</h3>
        <div class="number"><?= number_format($stats['books']) ?></div>
    </div>
    <div class="stat-card success">
        <h3>Active Members</h3>
        <div class="number"><?= number_format($stats['members']) ?><small style="font-size:0.5em;">+<?= $stats['new_members_this_month'] ?> this month</small></div>
    </div>
    <div class="stat-card">
        <h3>Active Loans</h3>
        <div class="number"><?= number_format($stats['active_loans']) ?></div>
    </div>
    <div class="stat-card <?= $stats['overdue'] > 0 ? 'danger' : 'success' ?>">
        <h3>Overdue</h3>
        <div class="number"><?= number_format($stats['overdue']) ?></div>
    </div>
    <div class="stat-card warning">
        <h3>Pending Fines</h3>
        <div class="number"><?= number_format($stats['total_fines'], 0) ?> ETB</div>
    </div>
    <div class="stat-card">
        <h3>Today's Reservations</h3>
        <div class="number"><?= $stats['reservations_today'] ?></div>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-exchange-alt"></i> Recent Loans</h3>
            <a href="loans.php" class="btn btn-sm btn-dark">View All</a>
        </div>
        <table class="data-table">
            <thead>
                <tr><th>Book</th><th>Member</th><th>Due Date</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($recent_loans as $loan): 
                    $is_overdue = strtotime($loan['due_date']) < time() && $loan['status'] === 'active';
                ?>
                <tr>
                    <td><?= htmlspecialchars(substr($loan['title'], 0, 30)) ?>...</td>
                    <td><?= htmlspecialchars($loan['user_name']) ?></td>
                    <td><?= date('M d', strtotime($loan['due_date'])) ?></td>
                    <td>
                        <?php if ($is_overdue): ?>
                        <span class="badge badge-danger">Overdue</span>
                        <?php else: ?>
                        <span class="badge badge-success"><?= ucfirst($loan['status']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_loans)): ?>
                <tr><td colspan="4" style="text-align:center;">No recent loans</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div>
        <div class="admin-card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3><i class="fas fa-bell"></i> Quick Alerts</h3>
            </div>
            <div style="padding:10px;">
                <?php if ($stats['overdue'] > 0): ?>
                <div style="padding:10px;background:#f8d7da;border-radius:5px;margin-bottom:10px;color:#721c24;">
                    <i class="fas fa-exclamation-triangle"></i> <?= $stats['overdue'] ?> overdue book(s)
                </div>
                <?php endif; ?>
                <?php if ($stats['pending_reservations'] > 0): ?>
                <div style="padding:10px;background:#fff3cd;border-radius:5px;margin-bottom:10px;color:#856404;">
                    <i class="fas fa-door-open"></i> <?= $stats['pending_reservations'] ?> pending room reservation(s)
                </div>
                <?php endif; ?>
                <?php if ($stats['pending_feedback'] > 0): ?>
                <div style="padding:10px;background:#d1ecf1;border-radius:5px;margin-bottom:10px;color:#0c5460;">
                    <i class="fas fa-comment"></i> <?= $stats['pending_feedback'] ?> pending feedback(s)
                </div>
                <?php endif; ?>
                <?php if ($stats['new_messages'] > 0): ?>
                <div style="padding:10px;background:#d4edda;border-radius:5px;margin-bottom:10px;color:#155724;">
                    <i class="fas fa-envelope"></i> <?= $stats['new_messages'] ?> unread message(s)
                </div>
                <?php endif; ?>
                <?php if ($stats['overdue'] == 0 && $stats['pending_reservations'] == 0 && $stats['pending_feedback'] == 0 && $stats['new_messages'] == 0): ?>
                <p style="color:#28a745;text-align:center;"><i class="fas fa-check-circle"></i> All caught up!</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="admin-card">
            <div class="card-header">
                <h3><i class="fas fa-calendar"></i> Upcoming Events</h3>
            </div>
            <?php foreach ($upcoming_events as $event): ?>
            <div style="padding:10px;border-bottom:1px solid var(--border-color);">
                <strong><?= htmlspecialchars($event['title']) ?></strong><br>
                <small style="color:#000000;"><?= date('M d, Y', strtotime($event['event_date'])) ?> at <?= $event['start_time'] ?></small>
            </div>
            <?php endforeach; ?>
            <?php if (empty($upcoming_events)): ?>
            <p style="padding:20px;text-align:center;color:#000000;">No upcoming events</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="admin-card" style="margin-top:20px;">
    <div class="card-header">
        <h3><i class="fas fa-clipboard-list"></i> Recent Registrations</h3>
        <a href="members.php" class="btn btn-sm btn-dark">View All</a>
    </div>
    <table class="data-table">
        <thead>
            <tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php foreach ($recent_registrations as $user): ?>
            <tr>
                <td><?= htmlspecialchars($user['name']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td><?= htmlspecialchars($user['phone'] ?? 'N/A') ?></td>
                <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                <td><span class="badge badge-<?= $user['status'] === 'active' ? 'success' : 'warning' ?>"><?= ucfirst($user['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($recent_registrations)): ?>
            <tr><td colspan="5" style="text-align:center;">No recent registrations</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if (!empty($low_stock_books)): ?>
<div class="admin-card" style="margin-top:20px;">
    <div class="card-header">
        <h3><i class="fas fa-exclamation-circle"></i> Low Stock Books</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr><th>Book</th><th>Author</th><th>Total Items</th><th>Borrowed</th><th>Available</th></tr>
        </thead>
        <tbody>
            <?php foreach ($low_stock_books as $book): ?>
            <tr>
                <td><?= htmlspecialchars($book['title']) ?></td>
                <td><?= htmlspecialchars($book['author'] ?? 'N/A') ?></td>
                <td><?= $book['item_count'] ?></td>
                <td><?= $book['borrowed_count'] ?></td>
                <td><?= $book['item_count'] - $book['borrowed_count'] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div class="quick-actions" style="margin-top:20px;justify-content:center;">
    <a href="loans.php?new=1" class="btn btn-primary"><i class="fas fa-hand-holding"></i> New Loan</a>
    <a href="rooms-admin.php" class="btn btn-dark"><i class="fas fa-door-open"></i> Room Reservations</a>
    <a href="reports.php" class="btn btn-dark"><i class="fas fa-chart-bar"></i> View Reports</a>
    <a href="settings.php" class="btn btn-outline"><i class="fas fa-cog"></i> Settings</a>
</div>

<?php require_once 'template_end.php'; ?>
