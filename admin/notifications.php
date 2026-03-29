<?php
$current_page = 'notifications';
$page_title = 'Notifications';
require_once 'template_start.php';

if (isset($_GET['action']) && $_GET['action'] === 'mark_read' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $db->update('notifications', ['is_read' => 1], 'id = ? AND user_id = ?', [$id, $_SESSION['user_id']]);
    header('Location: notifications.php');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'mark_all_read') {
    $db->update('notifications', ['is_read' => 1], 'user_id = ? AND is_read = 0', [$_SESSION['user_id']]);
    header('Location: notifications.php');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $db->delete('notifications', 'id = ? AND user_id = ?', [$id, $_SESSION['user_id']]);
    header('Location: notifications.php');
    exit;
}

$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

$filter = $_GET['filter'] ?? 'all';

$where = "WHERE user_id = ?";
$params = [$_SESSION['user_id']];

if ($filter === 'unread') {
    $where .= " AND is_read = 0";
} elseif ($filter === 'read') {
    $where .= " AND is_read = 1";
}

$total = $db->fetchOne("SELECT COUNT(*) as count FROM notifications {$where}", $params)['count'];
$notifications = $db->fetchAll("SELECT * FROM notifications {$where} ORDER BY created_at DESC LIMIT ? OFFSET ?", [...$params, $per_page, $offset]);
$unread_count = $db->fetchOne("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0", [$_SESSION['user_id']])['count'];
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-bell"></i> Notifications</h1>
        <p class="breadcrumb">Home / Communication / Notifications</p>
    </div>
    <div class="header-actions">
        <?php if ($unread_count > 0): ?>
        <a href="?action=mark_all_read" class="btn btn-outline"><i class="fas fa-check-double"></i> Mark All as Read</a>
        <?php endif; ?>
    </div>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3>All Notifications</h3>
        <div style="display:flex;gap:10px;">
            <a href="?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-dark' ?>">All</a>
            <a href="?filter=unread" class="btn btn-sm <?= $filter === 'unread' ? 'btn-primary' : 'btn-dark' ?>">Unread (<?= $unread_count ?>)</a>
            <a href="?filter=read" class="btn btn-sm <?= $filter === 'read' ? 'btn-primary' : 'btn-dark' ?>">Read</a>
        </div>
    </div>
    
    <?php if (empty($notifications)): ?>
    <div style="padding:60px 20px;text-align:center;color:#9ca3af;">
        <i class="fas fa-bell-slash" style="font-size:4rem;margin-bottom:20px;display:block;"></i>
        <h3 style="color:#6b7280;margin-bottom:10px;">No Notifications</h3>
        <p style="color:#9ca3af;">You're all caught up! New notifications will appear here.</p>
    </div>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:50px;">Status</th>
                <th style="width:100px;">Type</th>
                <th>Title</th>
                <th>Message</th>
                <th style="width:150px;">Time</th>
                <th style="width:120px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($notifications as $notif): ?>
            <?php
            $type_class = match($notif['type'] ?? 'info') {
                'overdue' => 'badge-danger',
                'warning' => 'badge-warning',
                'success' => 'badge-success',
                'reservation' => 'badge-info',
                'system' => 'badge-primary',
                default => 'badge-info'
            };
            $type_label = ucfirst($notif['type'] ?? 'info');
            
            $time_ago = '';
            $notif_time = strtotime($notif['created_at']);
            $diff = time() - $notif_time;
            if ($diff < 60) $time_ago = 'Just now';
            elseif ($diff < 3600) $time_ago = floor($diff/60) . ' minutes ago';
            elseif ($diff < 86400) $time_ago = floor($diff/3600) . ' hours ago';
            elseif ($diff < 604800) $time_ago = floor($diff/86400) . ' days ago';
            else $time_ago = date('M d, Y', $notif_time);
            ?>
            <tr style="<?= $notif['is_read'] ? '' : 'background:#fef2f2;font-weight:500;' ?>">
                <td>
                    <?php if (!$notif['is_read']): ?>
                    <span style="display:inline-block;width:10px;height:10px;background:var(--primary);border-radius:50%;"></span>
                    <?php else: ?>
                    <i class="fas fa-check" style="color:#10b981;"></i>
                    <?php endif; ?>
                </td>
                <td><span class="badge <?= $type_class ?>"><?= $type_label ?></span></td>
                <td><?= htmlspecialchars($notif['title']) ?></td>
                <td><?= htmlspecialchars(substr($notif['message'], 0, 100)) ?><?= strlen($notif['message']) > 100 ? '...' : '' ?></td>
                <td><?= $time_ago ?></td>
                <td>
                    <?php if (!$notif['is_read']): ?>
                    <a href="?action=mark_read&id=<?= $notif['id'] ?>" class="btn btn-sm btn-dark" title="Mark as Read"><i class="fas fa-check"></i></a>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($notif['link'] ?? '#') ?>" class="btn btn-sm btn-primary" title="View"><i class="fas fa-eye"></i></a>
                    <a href="?action=delete&id=<?= $notif['id'] ?>" class="btn btn-sm btn-dark" title="Delete" onclick="return confirm('Delete this notification?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if ($total > $per_page): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= ceil($total / $per_page); $i++): ?>
        <a href="?page=<?= $i ?>&filter=<?= $filter ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3><i class="fas fa-info-circle"></i> About Notifications</h3>
    </div>
    <p style="color:#6b7280;line-height:1.8;">
        The notification system keeps you informed about important library events including:<br>
        <br>
        <i class="fas fa-check-circle" style="color:#10b981;width:20px;"></i> <strong>Due Date Reminders</strong> - Get notified before your borrowed books are due<br>
        <i class="fas fa-exclamation-circle" style="color:#ef4444;width:20px;"></i> <strong>Overdue Alerts</strong> - Stay informed about overdue items and accumulated fines<br>
        <i class="fas fa-bookmark" style="color:#3b82f6;width:20px;"></i> <strong>Reservation Updates</strong> - Know when your reserved books are available<br>
        <i class="fas fa-cog" style="color:#8b5cf6;width:20px;"></i> <strong>System Announcements</strong> - Library news and updates<br>
        <br>
        Notifications are automatically processed daily. For immediate alerts, ensure your email is verified and notifications are enabled in your account settings.
    </p>
</div>

<?php require_once 'template_end.php'; ?>
