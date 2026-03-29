<?php
$current_page = 'circulation-rules';
$page_title = 'Circulation Rules';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $db->insert('circulation_rules', [
                'rule_number' => intval($_POST['rule_number']),
                'title' => trim($_POST['title']),
                'description' => trim($_POST['description']),
                'is_active' => isset($_POST['is_active']) ? 1 : 0
            ]);
            $message = 'Rule added successfully!';
        } elseif ($_POST['action'] === 'edit') {
            $db->update('circulation_rules', [
                'rule_number' => intval($_POST['rule_number']),
                'title' => trim($_POST['title']),
                'description' => trim($_POST['description']),
                'is_active' => isset($_POST['is_active']) ? 1 : 0
            ], 'id = ?', [intval($_POST['id'])]);
            $message = 'Rule updated successfully!';
        } elseif ($_POST['action'] === 'delete') {
            $db->delete('circulation_rules', 'id = ?', [intval($_POST['id'])]);
            $message = 'Rule deleted successfully!';
        }
    }
}

$rules = $db->fetchAll("SELECT * FROM circulation_rules ORDER BY rule_number");

$edit_rule = null;
if (isset($_GET['edit'])) {
    $edit_rule = $db->fetchOne("SELECT * FROM circulation_rules WHERE id = ?", [intval($_GET['edit'])]);
}
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-gavel"></i> Circulation Rules</h1>
        <p class="breadcrumb">Home / Circulation / Rules</p>
    </div>
    <div class="header-actions">
        <button onclick="openModal('addModal')" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Rule</button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>

<div class="admin-card">
    <div class="card-header">
        <h3>Library Circulation Rules (<?= count($rules) ?> rules)</h3>
    </div>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px;">
        <?php foreach ($rules as $rule): ?>
        <div style="border: 1px solid var(--border-color); border-radius: 8px; padding: 20px; background: <?= $rule['is_active'] ? '#fff' : '#f8f9fa' ?>;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                <span class="badge <?= $rule['is_active'] ? 'badge-success' : 'badge-warning' ?>">
                    Rule #<?= $rule['rule_number'] ?>
                </span>
                <div>
                    <a href="?edit=<?= $rule['id'] ?>" class="btn btn-sm btn-dark"><i class="fas fa-edit"></i></a>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this rule?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $rule['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-primary" style="background:#dc3545;"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </div>
            <h4 style="margin: 10px 0; color: var(--oromo-black);"><?= htmlspecialchars($rule['title']) ?></h4>
            <p style="color: #666; font-size: 0.9rem; margin: 0;"><?= htmlspecialchars($rule['description']) ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus"></i> Add New Rule</h3>
            <button onclick="closeModal('addModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Rule Number</label>
                <input type="number" name="rule_number" required value="<?= count($rules) + 1 ?>">
            </div>
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4" required></textarea>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_active" checked>
                    Active (enforce this rule)
                </label>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Rule</button>
        </form>
    </div>
</div>

<?php if ($edit_rule): ?>
<div id="editModal" class="modal active">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Rule #<?= $edit_rule['rule_number'] ?></h3>
            <a href="circulation-rules.php"><button class="modal-close">&times;</button></a>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= $edit_rule['id'] ?>">
            <div class="form-group">
                <label>Rule Number</label>
                <input type="number" name="rule_number" required value="<?= $edit_rule['rule_number'] ?>">
            </div>
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" required value="<?= htmlspecialchars($edit_rule['title']) ?>">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4" required><?= htmlspecialchars($edit_rule['description']) ?></textarea>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_active" <?= $edit_rule['is_active'] ? 'checked' : '' ?>>
                    Active (enforce this rule)
                </label>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Rule</button>
            <a href="circulation-rules.php" class="btn btn-dark">Cancel</a>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once 'template_end.php'; ?>
