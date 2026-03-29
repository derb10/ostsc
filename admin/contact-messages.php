<?php
$current_page = 'messages';
$page_title = 'Contact Messages';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'mark_read') {
            $db->update('contact_messages', ['status' => 'read'], 'id = ?', [intval($_POST['id'])]);
            $message = 'Marked as read!';
        } elseif ($_POST['action'] === 'mark_replied') {
            $db->update('contact_messages', ['status' => 'replied'], 'id = ?', [intval($_POST['id'])]);
            $message = 'Marked as replied!';
        } elseif ($_POST['action'] === 'delete') {
            $db->delete('contact_messages', 'id = ?', [intval($_POST['id'])]);
            $message = 'Message deleted!';
        } elseif ($_POST['action'] === 'mark_all_read') {
            $db->query("UPDATE contact_messages SET status = 'read' WHERE status = 'unread'");
            $message = 'All messages marked as read!';
        }
    }
}

$filter = $_GET['filter'] ?? 'all';
$where = "WHERE 1=1";
if ($filter === 'unread') $where .= " AND status = 'unread'";
elseif ($filter === 'read') $where .= " AND status = 'read'";
elseif ($filter === 'replied') $where .= " AND status = 'replied'";

$messages = $db->fetchAll("SELECT * FROM contact_messages {$where} ORDER BY created_at DESC");

$stats['unread'] = $db->fetchOne("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'")['count'];
$stats['total'] = $db->fetchOne("SELECT COUNT(*) as count FROM contact_messages")['count'];
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-envelope"></i> Contact Messages</h1>
        <p class="breadcrumb">Home / Communication / Messages</p>
    </div>
    <div class="header-actions">
        <?php if ($stats['unread'] > 0): ?>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn btn-dark"><i class="fas fa-check-double"></i> Mark All Read</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>

<div class="admin-stats">
    <div class="stat-card warning">
        <h3>Unread Messages</h3>
        <div class="number"><?= $stats['unread'] ?></div>
    </div>
    <div class="stat-card">
        <h3>Total Messages</h3>
        <div class="number"><?= $stats['total'] ?></div>
    </div>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3>Messages</h3>
        <div style="display:flex; gap:10px;">
            <a href="?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-dark' ?>">All</a>
            <a href="?filter=unread" class="btn btn-sm <?= $filter === 'unread' ? 'btn-primary' : 'btn-dark' ?>">Unread</a>
            <a href="?filter=read" class="btn btn-sm <?= $filter === 'read' ? 'btn-primary' : 'btn-dark' ?>">Read</a>
            <a href="?filter=replied" class="btn btn-sm <?= $filter === 'replied' ? 'btn-primary' : 'btn-dark' ?>">Replied</a>
        </div>
    </div>
    
    <div style="display:grid; gap:15px;">
        <?php foreach ($messages as $msg): ?>
        <div style="border:1px solid var(--border-color);border-radius:8px;padding:20px;<?= $msg['status'] === 'unread' ? 'background:#fff;' : 'background:#f8f9fa;' ?>">
            <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:10px;">
                <div>
                    <strong><?= htmlspecialchars($msg['name']) ?></strong>
                    <span style="color:#000000;margin-left:10px;"><?= htmlspecialchars($msg['email']) ?></span>
                </div>
                <div style="display:flex;gap:5px;align-items:center;">
                    <?php if ($msg['status'] === 'unread'): ?>
                    <span class="badge badge-danger">New</span>
                    <?php elseif ($msg['status'] === 'replied'): ?>
                    <span class="badge badge-success">Replied</span>
                    <?php endif; ?>
                    <span style="color:#999;font-size:0.8rem;"><?= date('M d, Y H:i', strtotime($msg['created_at'])) ?></span>
                </div>
            </div>
            <h4 style="margin:10px 0;color:var(--oromo-black);"><?= htmlspecialchars($msg['subject'] ?? 'No Subject') ?></h4>
            <p style="color:#555;line-height:1.6;"><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
            <div style="margin-top:15px;display:flex;gap:10px;">
                <?php if ($msg['status'] !== 'read'): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="mark_read">
                    <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-dark"><i class="fas fa-check"></i> Mark Read</button>
                </form>
                <?php endif; ?>
                <a href="mailto:<?= htmlspecialchars($msg['email']) ?>?subject=Re: <?= htmlspecialchars($msg['subject'] ?? 'Your message') ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-reply"></i> Reply via Email
                </a>
                <?php if ($msg['status'] !== 'replied'): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="mark_replied">
                    <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-dark"><i class="fas fa-check-double"></i> Mark Replied</button>
                </form>
                <?php endif; ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this message?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                    <button type="submit" class="btn btn-sm" style="background:#dc3545;color:white;"><i class="fas fa-trash"></i></button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($messages)): ?>
        <p style="text-align:center;color:#000000;padding:40px;">No messages found</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'template_end.php'; ?>
