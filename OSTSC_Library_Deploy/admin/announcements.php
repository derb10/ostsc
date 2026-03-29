<?php
$current_page = 'announcements';
$page_title = 'Announcements';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $db->insert('announcements', [
                'title' => trim($_POST['title']),
                'content' => trim($_POST['content']),
                'type' => $_POST['type'],
                'is_published' => isset($_POST['is_published']) ? 1 : 0,
                'start_date' => $_POST['start_date'] ?: null,
                'end_date' => $_POST['end_date'] ?: null,
                'created_by' => $_SESSION['user_id']
            ]);
            $message = 'Announcement created!';
        } elseif ($_POST['action'] === 'delete') {
            $db->delete('announcements', 'id = ?', [intval($_POST['id'])]);
            $message = 'Announcement deleted!';
        } elseif ($_POST['action'] === 'toggle') {
            $ann = $db->fetchOne("SELECT * FROM announcements WHERE id = ?", [intval($_POST['id'])]);
            $db->update('announcements', ['is_published' => $ann['is_published'] ? 0 : 1], 'id = ?', [intval($_POST['id'])]);
            $message = 'Status updated!';
        }
    }
}

$announcements = $db->fetchAll("SELECT a.*, u.name as created_by_name 
    FROM announcements a 
    LEFT JOIN users u ON a.created_by = u.id 
    ORDER BY a.created_at DESC");
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-bullhorn"></i> Announcements</h1>
        <p class="breadcrumb">Home / Services / Announcements</p>
    </div>
    <div class="header-actions">
        <button onclick="openModal('addModal')" class="btn btn-primary"><i class="fas fa-plus"></i> New Announcement</button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>

<div class="admin-card">
    <div class="card-header">
        <h3>All Announcements (<?= count($announcements) ?>)</h3>
    </div>
    <div style="display: grid; gap: 15px;">
        <?php foreach ($announcements as $ann): ?>
        <div style="border: 1px solid var(--border-color); border-radius: 8px; padding: 20px; 
            <?php if (!$ann['is_published']): ?>opacity: 0.6; background: #f8f9fa;<?php endif; ?>">
            <div style="display: flex; justify-content: space-between; align-items: start;">
                <div>
                    <span class="badge badge-<?= $ann['type'] === 'event' ? 'info' : ($ann['type'] === 'holiday' ? 'warning' : 'success') ?>">
                        <?= ucfirst($ann['type']) ?>
                    </span>
                    <?php if (!$ann['is_published']): ?>
                    <span class="badge badge-secondary">Draft</span>
                    <?php endif; ?>
                    <h3 style="margin: 10px 0; color: var(--oromo-black);"><?= htmlspecialchars($ann['title']) ?></h3>
                </div>
                <div style="display:flex; gap:5px;">
                    <form method="POST">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-dark" title="<?= $ann['is_published'] ? 'Unpublish' : 'Publish' ?>">
                            <i class="fas fa-<?= $ann['is_published'] ? 'eye-slash' : 'eye' ?>"></i>
                        </button>
                    </form>
                    <form method="POST" onsubmit="return confirm('Delete?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                        <button type="submit" class="btn btn-sm" style="background:#dc3545;color:white;"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </div>
            <p style="color: #666; margin: 10px 0;"><?= nl2br(htmlspecialchars($ann['content'])) ?></p>
            <div style="font-size: 0.8rem; color: #999; margin-top: 10px;">
                <span><i class="fas fa-user"></i> <?= htmlspecialchars($ann['created_by_name'] ?? 'Admin') ?></span>
                <span style="margin-left:15px;"><i class="fas fa-calendar"></i> <?= date('M d, Y H:i', strtotime($ann['created_at'])) ?></span>
                <?php if ($ann['start_date']): ?>
                <span style="margin-left:15px;"><i class="fas fa-clock"></i> <?= date('M d', strtotime($ann['start_date'])) ?> - <?= date('M d, Y', strtotime($ann['end_date'])) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($announcements)): ?>
        <p style="text-align:center; color:#666;">No announcements yet</p>
        <?php endif; ?>
    </div>
</div>

<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus"></i> New Announcement</h3>
            <button onclick="closeModal('addModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title" required>
            </div>
            <div class="form-group">
                <label>Content *</label>
                <textarea name="content" rows="5" required></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Type</label>
                    <select name="type">
                        <option value="info">Information</option>
                        <option value="event">Event</option>
                        <option value="holiday">Holiday</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>&nbsp;</label>
                    <label style="display:flex;align-items:center;gap:8px;">
                        <input type="checkbox" name="is_published" checked>
                        Publish Now
                    </label>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date">
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Announcement</button>
        </form>
    </div>
</div>

<?php require_once 'template_end.php'; ?>
