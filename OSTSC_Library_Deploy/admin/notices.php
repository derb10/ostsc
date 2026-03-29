<?php
$current_page = 'notices';
$page_title = 'Notices Management';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create_overdue_notice') {
            $overdue_loans = $db->fetchAll("SELECT l.*, u.name, u.email FROM loans l JOIN users u ON l.user_id = u.id WHERE l.status = 'overdue' OR (l.status = 'active' AND l.due_date < CURDATE())");
            
            $count = 0;
            foreach ($overdue_loans as $loan) {
                $notice = $db->fetchOne("SELECT * FROM notices WHERE loan_id = ? AND notice_type = 'overdue' AND DATE(created_at) = CURDATE()", [$loan['id']]);
                if (!$notice) {
                    $db->insert('notices', [
                        'title' => 'Overdue Book Notice',
                        'content' => "Dear {$loan['name']}, your book is overdue. Please return it as soon as possible to avoid fines.",
                        'notice_type' => 'overdue',
                        'sent_to' => 'member',
                        'is_sent' => 0
                    ]);
                    $count++;
                }
            }
            $message = "Created $count overdue notices";
        } elseif ($_POST['action'] === 'send') {
            $db->update('notices', ['is_sent' => 1, 'sent_at' => date('Y-m-d H:i:s')], 'id = ?', [intval($_POST['id'])]);
            $message = 'Notice marked as sent!';
        } elseif ($_POST['action'] === 'delete') {
            $db->delete('notices', 'id = ?', [intval($_POST['id'])]);
            $message = 'Notice deleted!';
        }
    }
}

$notices = $db->fetchAll("SELECT * FROM notices ORDER BY created_at DESC LIMIT 50");
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-bell"></i> Notices Management</h1>
        <p class="breadcrumb">Home / Communication / Notices</p>
    </div>
    <div class="header-actions">
        <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="create_overdue_notice">
            <button type="submit" class="btn btn-primary"><i class="fas fa-exclamation-triangle"></i> Generate Overdue Notices</button>
        </form>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>

<div class="admin-card">
    <div class="card-header">
        <h3>All Notices</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Type</th>
                <th>Recipient</th>
                <th>Sent</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($notices as $notice): ?>
            <tr>
                <td><?= htmlspecialchars($notice['title']) ?></td>
                <td>
                    <?php
                    $types = ['overdue' => 'danger', 'reservation' => 'warning', 'news' => 'info', 'system' => 'success'];
                    ?>
                    <span class="badge badge-<?= $types[$notice['notice_type']] ?>"><?= ucfirst($notice['notice_type']) ?></span>
                </td>
                <td><?= ucfirst($notice['sent_to']) ?></td>
                <td><?= $notice['is_sent'] ? '<span class="badge badge-success">Sent</span>' : '<span class="badge badge-warning">Pending</span>' ?></td>
                <td><?= date('M d, Y H:i', strtotime($notice['created_at'])) ?></td>
                <td>
                    <button onclick="viewNotice(<?= htmlspecialchars(json_encode($notice)) ?>)" class="btn btn-sm btn-dark"><i class="fas fa-eye"></i></button>
                    <?php if (!$notice['is_sent']): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="send">
                        <input type="hidden" name="id" value="<?= $notice['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-paper-plane"></i></button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $notice['id'] ?>">
                        <button type="submit" class="btn btn-sm" style="background:#dc3545;color:white;"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($notices)): ?>
            <tr><td colspan="6" style="text-align:center;">No notices yet</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="noticeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-bell"></i> Notice Details</h3>
            <button onclick="closeModal('noticeModal')" class="modal-close">&times;</button>
        </div>
        <div id="noticeContent"></div>
    </div>
</div>

<script>
function viewNotice(notice) {
    document.getElementById('noticeContent').innerHTML = `
        <h4 style="margin-bottom:15px;">${notice.title}</h4>
        <p><strong>Type:</strong> ${notice.notice_type}</p>
        <p><strong>Recipient:</strong> ${notice.sent_to}</p>
        <p><strong>Status:</strong> ${notice.is_sent ? 'Sent' : 'Pending'}</p>
        <hr>
        <p>${notice.content}</p>
        <p style="color:#666;font-size:0.85rem;margin-top:15px;">
            Created: ${notice.created_at}${notice.sent_at ? '<br>Sent: ' + notice.sent_at : ''}
        </p>
    `;
    openModal('noticeModal');
}
</script>

<?php require_once 'template_end.php'; ?>
