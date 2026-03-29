<?php
$current_page = 'members';
$page_title = 'Member Management';
require_once 'template_start.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $email = trim($_POST['email']);
            
            // Check for duplicate email
            $existing = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
            if ($existing) {
                $error = 'A member with this email already exists!';
            } else {
                $card_number = 'OSCL-' . strtoupper(substr(md5(time()), 0, 6));
                $data = [
                    'name' => trim($_POST['name']),
                    'email' => $email,
                    'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
                    'phone' => trim($_POST['phone']),
                    'card_number' => $card_number,
                    'address' => trim($_POST['address']),
                    'occupation' => trim($_POST['occupation']),
                    'institution' => trim($_POST['institution']),
                    'role' => 'member',
                    'status' => 'active'
                ];
                $db->insert('users', $data);
                $message = 'Member added successfully! Card: ' . $card_number;
            }
        } elseif ($_POST['action'] === 'update') {
            $id = intval($_POST['id']);
            $email = trim($_POST['email']);
            
            // Check for duplicate email (excluding current member)
            $existing = $db->fetchOne("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $id]);
            if ($existing) {
                $error = 'A member with this email already exists!';
            } else {
                $data = [
                    'name' => trim($_POST['name']),
                    'email' => $email,
                    'phone' => trim($_POST['phone']),
                    'address' => trim($_POST['address']),
                    'occupation' => trim($_POST['occupation']),
                    'institution' => trim($_POST['institution']),
                    'status' => $_POST['status']
                ];
                if (!empty($_POST['password'])) {
                    $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                }
                $db->update('users', $data, 'id = ?', [$id]);
                $message = 'Member updated successfully!';
            }
        } elseif ($_POST['action'] === 'delete') {
            $db->delete('users', 'id = ?', [intval($_POST['id'])]);
            $message = 'Member deleted successfully!';
        }
    }
}

$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;
$search = $_GET['search'] ?? '';
$filter_status = $_GET['status'] ?? '';

$where = "WHERE role = 'member'";
$params = [];
if ($search) {
    $where .= " AND (name LIKE ? OR email LIKE ? OR card_number LIKE ?)";
    $params = ["%{$search}%", "%{$search}%", "%{$search}%"];
}
if ($filter_status) {
    $where .= " AND status = ?";
    $params[] = $filter_status;
}

$total = $db->fetchOne("SELECT COUNT(*) as count FROM users {$where}", $params)['count'];
$members = $db->fetchAll("SELECT * FROM users {$where} ORDER BY created_at DESC LIMIT ? OFFSET ?", [...$params, $per_page, $offset]);

$edit_member = null;
if (isset($_GET['edit'])) {
    $edit_member = $db->fetchOne("SELECT * FROM users WHERE id = ?", [intval($_GET['edit'])]);
}
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-users"></i> Members</h1>
        <p class="breadcrumb">Home / Members / All Members</p>
    </div>
    <div class="header-actions">
        <a href="members.php?add=1" class="btn btn-primary"><i class="fas fa-user-plus"></i> Add Member</a>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
<?php endif; ?>
<?php if (isset($error)): ?>
<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if (isset($_GET['add']) || $edit_member): ?>

<div class="admin-card">
    <div class="card-header">
        <h3><i class="fas fa-user-edit"></i> <?= $edit_member ? 'Edit Member' : 'Add New Member' ?></h3>
        <a href="members.php" class="btn btn-sm btn-dark"><i class="fas fa-arrow-left"></i> Cancel</a>
    </div>
    
    <form method="POST">
        <input type="hidden" name="action" value="<?= $edit_member ? 'update' : 'add' ?>">
        <?php if ($edit_member): ?>
        <input type="hidden" name="id" value="<?= $edit_member['id'] ?>">
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($edit_member['name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($edit_member['email'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><?= $edit_member ? 'New Password' : 'Password' ?> <?= $edit_member ? '(leave blank to keep)' : '*' ?></label>
                <input type="password" name="password" <?= !$edit_member ? 'required' : '' ?> placeholder="<?= $edit_member ? 'Leave blank to keep current' : '' ?>">
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($edit_member['phone'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Institution / Organization</label>
                <input type="text" name="institution" value="<?= htmlspecialchars($edit_member['institution'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Occupation</label>
                <input type="text" name="occupation" value="<?= htmlspecialchars($edit_member['occupation'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label>Address</label>
            <textarea name="address" rows="2"><?= htmlspecialchars($edit_member['address'] ?? '') ?></textarea>
        </div>
        
        <?php if ($edit_member): ?>
        <div class="form-group">
            <label>Status</label>
            <select name="status">
                <option value="active" <?= ($edit_member['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="suspended" <?= ($edit_member['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
        </div>
        <?php endif; ?>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $edit_member ? 'Update Member' : 'Add Member' ?></button>
        </div>
    </form>
</div>

<?php else: ?>

<div class="admin-card">
    <div class="search-box">
        <form method="GET" style="display:flex;gap:12px;width:100%;">
            <input type="text" name="search" placeholder="Search by name, email, or card number..." value="<?= htmlspecialchars($search) ?>">
            <select name="status" style="padding:12px;border:2px solid #e5e7eb;border-radius:12px;">
                <option value="">All Status</option>
                <option value="active" <?= $filter_status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="suspended" <?= $filter_status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <?php if ($search || $filter_status): ?>
            <a href="members.php" class="btn btn-dark"><i class="fas fa-times"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Card Number</th>
                <th>Phone</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($members as $m): ?>
            <tr>
                <td><?= htmlspecialchars($m['name']) ?></td>
                <td><?= htmlspecialchars($m['email']) ?></td>
                <td><?= htmlspecialchars($m['card_number'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($m['phone'] ?? 'N/A') ?></td>
                <td>
                    <?php if ($m['status'] === 'active'): ?>
                        <span class="badge badge-success">Active</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Suspended</span>
                    <?php endif; ?>
                </td>
                <td><?= date('M d, Y', strtotime($m['created_at'])) ?></td>
                <td>
                    <div style="display:flex;gap:8px;">
                        <a href="members.php?edit=<?= $m['id'] ?>" class="btn btn-sm btn-dark"><i class="fas fa-edit"></i></a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this member?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                            <button type="submit" class="btn btn-sm" style="background:#ef4444;color:white;"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($members)): ?>
            <tr><td colspan="7" style="text-align:center;padding:40px;color:#9ca3af;">
                <i class="fas fa-users" style="font-size:2rem;margin-bottom:10px;display:block;"></i>
                No members found. <a href="members.php?add=1">Add the first member</a>
            </td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if ($total > $per_page): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= ceil($total / $per_page); $i++): ?>
            <a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter_status ? '&status=' . urlencode($filter_status) : '' ?>" <?= $i == $page ? 'class="active"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once 'template_end.php'; ?>
