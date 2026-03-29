<?php
$current_page = 'authorities';
$page_title = 'Authorities Control';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $db->insert('authorities', [
                'type' => $_POST['type'],
                'name' => trim($_POST['name']),
                'normalized_name' => strtolower(trim($_POST['name']))
            ]);
            $message = 'Authority added!';
        } elseif ($_POST['action'] === 'merge') {
            $source = $db->fetchOne("SELECT * FROM authorities WHERE id = ?", [intval($_POST['source_id'])]);
            $target_id = intval($_POST['target_id']);
            
            if ($source['type'] === 'author') {
                $db->query("UPDATE books SET author = ? WHERE author = ?", [$db->fetchOne("SELECT name FROM authorities WHERE id = ?", [$target_id])['name'], $source['name']]);
            }
            
            $db->delete('authorities', 'id = ?', [$source['id']]);
            $message = 'Authorities merged!';
        } elseif ($_POST['action'] === 'delete') {
            $db->delete('authorities', 'id = ?', [intval($_POST['id'])]);
            $message = 'Deleted!';
        }
    }
}

$type = $_GET['type'] ?? 'author';
$authorities = $db->fetchAll("SELECT * FROM authorities WHERE type = ? ORDER BY use_count DESC", [$type]);
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-user-edit"></i> Authority Control</h1>
        <p class="breadcrumb">Home / Cataloging / Authorities</p>
    </div>
    <div class="header-actions">
        <button onclick="openModal('addModal')" class="btn btn-primary"><i class="fas fa-plus"></i> Add Authority</button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>

<div class="admin-stats">
    <div class="stat-card">
        <h3>Authors</h3>
        <div class="number"><?= $db->fetchOne("SELECT COUNT(*) as count FROM authorities WHERE type = 'author'")['count'] ?></div>
    </div>
    <div class="stat-card">
        <h3>Subjects</h3>
        <div class="number"><?= $db->fetchOne("SELECT COUNT(*) as count FROM authorities WHERE type = 'subject'")['count'] ?></div>
    </div>
    <div class="stat-card">
        <h3>Series</h3>
        <div class="number"><?= $db->fetchOne("SELECT COUNT(*) as count FROM authorities WHERE type = 'series'")['count'] ?></div>
    </div>
    <div class="stat-card">
        <h3>Publishers</h3>
        <div class="number"><?= $db->fetchOne("SELECT COUNT(*) as count FROM authorities WHERE type = 'publisher'")['count'] ?></div>
    </div>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3><?= ucfirst($type) ?> Authorities</h3>
        <div style="display:flex; gap:10px;">
            <a href="?type=author" class="btn btn-sm <?= $type === 'author' ? 'btn-primary' : 'btn-dark' ?>">Authors</a>
            <a href="?type=subject" class="btn btn-sm <?= $type === 'subject' ? 'btn-primary' : 'btn-dark' ?>">Subjects</a>
            <a href="?type=series" class="btn btn-sm <?= $type === 'series' ? 'btn-primary' : 'btn-dark' ?>">Series</a>
            <a href="?type=publisher" class="btn btn-sm <?= $type === 'publisher' ? 'btn-primary' : 'btn-dark' ?>">Publishers</a>
        </div>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Use Count</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($authorities as $auth): ?>
            <tr>
                <td><?= htmlspecialchars($auth['name']) ?></td>
                <td><?= $auth['use_count'] ?> records</td>
                <td><?= date('M d, Y', strtotime($auth['created_at'])) ?></td>
                <td>
                    <button onclick="openMergeModal(<?= $auth['id'] ?>, '<?= htmlspecialchars($auth['name'], ENT_QUOTES) ?>')" class="btn btn-sm btn-dark">
                        <i class="fas fa-object-ungroup"></i> Merge
                    </button>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $auth['id'] ?>">
                        <button type="submit" class="btn btn-sm" style="background:#dc3545;color:white;"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($authorities)): ?>
            <tr><td colspan="4" style="text-align:center;">No authorities found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus"></i> Add <?= ucfirst($type) ?></h3>
            <button onclick="closeModal('addModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="type" value="<?= $type ?>">
            <div class="form-group">
                <label>Name *</label>
                <input type="text" name="name" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add</button>
        </form>
    </div>
</div>

<div id="mergeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-object-ungroup"></i> Merge Authority</h3>
            <button onclick="closeModal('mergeModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="merge">
            <input type="hidden" name="source_id" id="merge_source_id">
            <p>Merge <strong id="merge_source_name"></strong> into:</p>
            <div class="form-group">
                <label>Target Authority</label>
                <select name="target_id" id="merge_target_select" required>
                    <option value="">Select target...</option>
                    <?php foreach ($authorities as $auth): ?>
                    <option value="<?= $auth['id'] ?>"><?= htmlspecialchars($auth['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-object-ungroup"></i> Merge</button>
        </form>
    </div>
</div>

<script>
function openMergeModal(id, name) {
    document.getElementById('merge_source_id').value = id;
    document.getElementById('merge_source_name').textContent = name;
    openModal('mergeModal');
}
</script>

<?php require_once 'template_end.php'; ?>
