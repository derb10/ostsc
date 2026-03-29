<?php
$current_page = 'eresources';
$page_title = 'E-Resources Management';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $data = [
            'title' => trim($_POST['title']),
            'description' => trim($_POST['description']),
            'resource_type' => $_POST['resource_type'],
            'access_type' => $_POST['access_type'],
            'url' => trim($_POST['url']),
            'publisher' => trim($_POST['publisher']),
            'status' => $_POST['status'] ?? 'active'
        ];
        
        if ($action === 'add') {
            $db->insert('eresources', $data);
            $message = 'E-Resource added successfully!';
        } else {
            $id = intval($_POST['id']);
            $db->update('eresources', $data, 'id = ?', [$id]);
            $message = 'E-Resource updated successfully!';
        }
    }
}

if (isset($_GET['add'])) {
    $resource = null;
} elseif (isset($_GET['edit'])) {
    $resource = $db->fetchOne("SELECT * FROM eresources WHERE id = ?", [intval($_GET['edit'])]);
}

$resources = $db->fetchAll("SELECT * FROM eresources ORDER BY title");
$stats['total'] = count($resources);
$stats['active'] = $db->fetchOne("SELECT COUNT(*) as c FROM eresources WHERE status = 'active'")['c'] ?? 0;
$stats['journals'] = $db->fetchOne("SELECT COUNT(*) as c FROM eresources WHERE resource_type = 'ejournal'")['c'] ?? 0;
$stats['ebooks'] = $db->fetchOne("SELECT COUNT(*) as c FROM eresources WHERE resource_type = 'ebook'")['c'] ?? 0;
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-database"></i> E-Resources</h1>
        <p class="breadcrumb">Home / Services / E-Resources</p>
    </div>
    <div class="header-actions">
        <a href="eresources-admin.php?add=1" class="btn btn-primary"><i class="fas fa-plus"></i> Add Resource</a>
    </div>
</div>

<div class="admin-stats">
    <div class="stat-card info">
        <h3><i class="fas fa-database"></i> Total Resources</h3>
        <div class="number"><?= $stats['total'] ?></div>
    </div>
    <div class="stat-card success">
        <h3><i class="fas fa-check-circle"></i> Active</h3>
        <div class="number"><?= $stats['active'] ?></div>
    </div>
    <div class="stat-card primary">
        <h3><i class="fas fa-newspaper"></i> E-Journals</h3>
        <div class="number"><?= $stats['journals'] ?></div>
    </div>
    <div class="stat-card warning">
        <h3><i class="fas fa-book"></i> E-Books</h3>
        <div class="number"><?= $stats['ebooks'] ?></div>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if (isset($_GET['add']) || isset($resource)): ?>

<div class="admin-card">
    <div class="card-header">
        <h3><i class="fas fa-plus-circle"></i> <?= $resource ? 'Edit E-Resource' : 'Add New E-Resource' ?></h3>
        <a href="eresources-admin.php" class="btn btn-sm btn-dark"><i class="fas fa-arrow-left"></i> Cancel</a>
    </div>
    
    <form method="POST">
        <input type="hidden" name="action" value="<?= $resource ? 'edit' : 'add' ?>">
        <?php if ($resource): ?><input type="hidden" name="id" value="<?= $resource['id'] ?>"><?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title" required value="<?= htmlspecialchars($resource['title'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Publisher</label>
                <input type="text" name="publisher" value="<?= htmlspecialchars($resource['publisher'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="3"><?= htmlspecialchars($resource['description'] ?? '') ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Resource Type</label>
                <select name="resource_type" required>
                    <option value="ebook" <?= ($resource['resource_type'] ?? '') === 'ebook' ? 'selected' : '' ?>>E-Book</option>
                    <option value="ejournal" <?= ($resource['resource_type'] ?? '') === 'ejournal' ? 'selected' : '' ?>>E-Journal</option>
                    <option value="database" <?= ($resource['resource_type'] ?? '') === 'database' ? 'selected' : '' ?>>Database</option>
                    <option value="video" <?= ($resource['resource_type'] ?? '') === 'video' ? 'selected' : '' ?>>Video</option>
                    <option value="audio" <?= ($resource['resource_type'] ?? '') === 'audio' ? 'selected' : '' ?>>Audio</option>
                </select>
            </div>
            <div class="form-group">
                <label>Access Type</label>
                <select name="access_type" required>
                    <option value="open" <?= ($resource['access_type'] ?? '') === 'open' ? 'selected' : '' ?>>Open Access</option>
                    <option value="subscription" <?= ($resource['access_type'] ?? '') === 'subscription' ? 'selected' : '' ?>>Subscription</option>
                    <option value="restricted" <?= ($resource['access_type'] ?? '') === 'restricted' ? 'selected' : '' ?>>Restricted</option>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>URL</label>
                <input type="url" name="url" placeholder="https://" value="<?= htmlspecialchars($resource['url'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="active" <?= ($resource['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($resource['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $resource ? 'Update Resource' : 'Add Resource' ?></button>
        </div>
    </form>
</div>

<?php else: ?>

<div class="admin-card">
    <table class="data-table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Type</th>
                <th>Access</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($resources as $r): ?>
            <tr>
                <td>
                    <?= htmlspecialchars($r['title']) ?>
                    <?php if ($r['url']): ?>
                    <a href="<?= htmlspecialchars($r['url']) ?>" target="_blank" style="color: var(--primary); margin-left: 8px;">
                        <i class="fas fa-external-link-alt"></i>
                    </a>
                    <?php endif; ?>
                </td>
                <td>
                    <?php 
                    $type_icons = ['ebook' => 'fa-book', 'ejournal' => 'fa-newspaper', 'database' => 'fa-database', 'video' => 'fa-video', 'audio' => 'fa-headphones'];
                    $type_colors = ['ebook' => '#10b981', 'ejournal' => '#3b82f6', 'database' => '#f59e0b', 'video' => '#ef4444', 'audio' => '#8b5cf6'];
                    ?>
                    <span style="color: <?= $type_colors[$r['resource_type']] ?? '#6b7280' ?>">
                        <i class="fas <?= $type_icons[$r['resource_type']] ?? 'fa-file' ?>"></i>
                        <?= ucfirst(str_replace('_', ' ', $r['resource_type'])) ?>
                    </span>
                </td>
                <td>
                    <?php 
                    $access_colors = ['open' => '#10b981', 'subscription' => '#3b82f6', 'restricted' => '#f59e0b'];
                    $access_labels = ['open' => 'Open', 'subscription' => 'Subscription', 'restricted' => 'Restricted'];
                    ?>
                    <span class="badge" style="background: <?= $access_colors[$r['access_type']] ?? '#6b7280' ?>20; color: <?= $access_colors[$r['access_type']] ?? '#6b7280' ?>">
                        <?= $access_labels[$r['access_type']] ?? 'Unknown' ?>
                    </span>
                </td>
                <td>
                    <?php if ($r['status'] === 'active'): ?>
                        <span class="badge badge-success">Active</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Inactive</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:8px;">
                        <a href="eresources-admin.php?edit=<?= $r['id'] ?>" class="btn btn-sm btn-dark"><i class="fas fa-edit"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($resources)): ?>
            <tr><td colspan="5" style="text-align:center;padding:40px;color:#9ca3af;">
                <i class="fas fa-database" style="font-size:2rem;margin-bottom:10px;display:block;"></i>
                No e-resources yet. <a href="eresources-admin.php?add=1">Add the first one</a>
            </td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once 'template_end.php'; ?>
