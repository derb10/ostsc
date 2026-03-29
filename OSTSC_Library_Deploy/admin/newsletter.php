<?php
$current_page = 'newsletter';
$page_title = 'Newsletter Management';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'send') {
            $subscribers = $db->fetchAll("SELECT * FROM newsletter WHERE status = 'active'");
            $subject = trim($_POST['subject']);
            $content = trim($_POST['content']);
            
            foreach ($subscribers as $sub) {
                $db->insert('notices', [
                    'title' => $subject,
                    'content' => $content . "\n\n--\nOSTSC Library\nUnsubscribe: admin@ostsc.org.et",
                    'notice_type' => 'news',
                    'sent_to' => 'all',
                    'is_sent' => 1,
                    'sent_at' => date('Y-m-d H:i:s')
                ]);
            }
            $message = "Newsletter sent to " . count($subscribers) . " subscribers!";
        } elseif ($_POST['action'] === 'delete') {
            $db->delete('newsletter', 'id = ?', [intval($_POST['id'])]);
            $message = 'Subscriber removed!';
        } elseif ($_POST['action'] === 'export') {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename=newsletter_subscribers.csv');
            $subscribers = $db->fetchAll("SELECT email, subscribed_at, status FROM newsletter ORDER BY subscribed_at DESC");
            echo "Email,Subscribed Date,Status\n";
            foreach ($subscribers as $s) {
                echo "{$s['email']},{$s['subscribed_at']},{$s['status']}\n";
            }
            exit;
        }
    }
}

$subscribers = $db->fetchAll("SELECT * FROM newsletter WHERE status = 'active' ORDER BY subscribed_at DESC");
$stats['total'] = count($subscribers);
$stats['this_month'] = $db->fetchOne("SELECT COUNT(*) as count FROM newsletter WHERE subscribed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")['count'];
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-newspaper"></i> Newsletter</h1>
        <p class="breadcrumb">Home / Communication / Newsletter</p>
    </div>
    <div class="header-actions">
        <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="export">
            <button type="submit" class="btn btn-dark"><i class="fas fa-download"></i> Export CSV</button>
        </form>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>

<div class="admin-stats">
    <div class="stat-card">
        <h3>Total Subscribers</h3>
        <div class="number"><?= $stats['total'] ?></div>
    </div>
    <div class="stat-card success">
        <h3>This Month</h3>
        <div class="number">+<?= $stats['this_month'] ?></div>
    </div>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3>Send Newsletter</h3>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="send">
        <div class="form-group">
            <label>Subject</label>
            <input type="text" name="subject" required placeholder="Newsletter subject...">
        </div>
        <div class="form-group">
            <label>Content</label>
            <textarea name="content" rows="10" required placeholder="Write your newsletter content here..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send to All Subscribers (<?= $stats['total'] ?>)</button>
    </form>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3>Subscribers</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Email</th>
                <th>Subscribed</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subscribers as $sub): ?>
            <tr>
                <td><?= htmlspecialchars($sub['email']) ?></td>
                <td><?= date('M d, Y H:i', strtotime($sub['subscribed_at'])) ?></td>
                <td><span class="badge badge-success"><?= ucfirst($sub['status']) ?></span></td>
                <td>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this subscriber?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $sub['id'] ?>">
                        <button type="submit" class="btn btn-sm" style="background:#dc3545;color:white;"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($subscribers)): ?>
            <tr><td colspan="4" style="text-align:center;">No subscribers yet</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'template_end.php'; ?>
