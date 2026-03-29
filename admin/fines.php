<?php
$current_page = 'fines';
$page_title = 'Fine Management';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $db->insert('fines', [
                'user_id' => intval($_POST['user_id']),
                'loan_id' => intval($_POST['loan_id']) ?: null,
                'amount' => floatval($_POST['amount']),
                'reason' => trim($_POST['reason']),
                'status' => 'pending'
            ]);
            $message = 'Fine added successfully!';
        } elseif ($_POST['action'] === 'pay') {
            $db->update('fines', [
                'status' => 'paid',
                'paid_date' => date('Y-m-d')
            ], 'id = ?', [intval($_POST['id'])]);
            $message = 'Fine marked as paid!';
        } elseif ($_POST['action'] === 'waive') {
            $db->update('fines', ['status' => 'waived'], 'id = ?', [intval($_POST['id'])]);
            $message = 'Fine waived!';
        } elseif ($_POST['action'] === 'delete') {
            $db->delete('fines', 'id = ?', [intval($_POST['id'])]);
            $message = 'Fine deleted!';
        } elseif ($_POST['action'] === 'calculate_overdue') {
            $overdue_loans = $db->fetchAll("SELECT l.*, u.id as uid FROM loans l JOIN users u ON l.user_id = u.id WHERE l.status = 'active' AND l.due_date < CURDATE()");
            $fine_per_day = floatval($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'overdue_fine_per_day'")['setting_value'] ?? 5);
            
            foreach ($overdue_loans as $loan) {
                $days_overdue = (strtotime(date('Y-m-d')) - strtotime($loan['due_date'])) / (60 * 60 * 24);
                $fine_amount = $days_overdue * $fine_per_day;
                
                $existing = $db->fetchOne("SELECT * FROM fines WHERE loan_id = ? AND status = 'pending'", [$loan['id']]);
                if (!$existing) {
                    $db->insert('fines', [
                        'user_id' => $loan['uid'],
                        'loan_id' => $loan['id'],
                        'amount' => $fine_amount,
                        'reason' => 'Overdue book - ' . round($days_overdue) . ' days late'
                    ]);
                }
            }
            $message = 'Overdue fines calculated!';
        }
    }
}

$filter = $_GET['filter'] ?? 'all';
$where = "WHERE 1=1";
if ($filter === 'pending') $where .= " AND f.status = 'pending'";
elseif ($filter === 'paid') $where .= " AND f.status = 'paid'";
elseif ($filter === 'waived') $where .= " AND f.status = 'waived'";

$fines = $db->fetchAll("SELECT f.*, u.name as user_name, u.email, b.title as book_title 
    FROM fines f 
    JOIN users u ON f.user_id = u.id 
    LEFT JOIN loans l ON f.loan_id = l.id 
    LEFT JOIN items i ON l.item_id = i.id 
    LEFT JOIN books b ON i.book_id = b.id 
    {$where} ORDER BY f.created_at DESC");

$stats['total_pending'] = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM fines WHERE status = 'pending'")['total'];
$stats['total_paid'] = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM fines WHERE status = 'paid'")['total'];
$stats['pending_count'] = $db->fetchOne("SELECT COUNT(*) as count FROM fines WHERE status = 'pending'")['count'];

$members = $db->fetchAll("SELECT id, name, email FROM users WHERE role = 'member' ORDER BY name");
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-money-bill"></i> Fine Management</h1>
        <p class="breadcrumb">Home / Circulation / Fines</p>
    </div>
    <div class="header-actions">
        <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="calculate_overdue">
            <button type="submit" class="btn btn-primary"><i class="fas fa-calculator"></i> Calculate Overdue Fines</button>
        </form>
        <button onclick="openModal('addModal')" class="btn btn-dark"><i class="fas fa-plus"></i> Add Manual Fine</button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>

<div class="admin-stats">
    <div class="stat-card warning">
        <h3>Pending Fines</h3>
        <div class="number"><?= number_format($stats['total_pending'], 2) ?> ETB</div>
    </div>
    <div class="stat-card success">
        <h3>Collected Fines</h3>
        <div class="number"><?= number_format($stats['total_paid'], 2) ?> ETB</div>
    </div>
    <div class="stat-card danger">
        <h3>Pending Count</h3>
        <div class="number"><?= $stats['pending_count'] ?></div>
    </div>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3>All Fines</h3>
        <div style="display:flex; gap:10px;">
            <a href="?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-dark' ?>">All</a>
            <a href="?filter=pending" class="btn btn-sm <?= $filter === 'pending' ? 'btn-primary' : 'btn-dark' ?>">Pending</a>
            <a href="?filter=paid" class="btn btn-sm <?= $filter === 'paid' ? 'btn-primary' : 'btn-dark' ?>">Paid</a>
            <a href="?filter=waived" class="btn btn-sm <?= $filter === 'waived' ? 'btn-primary' : 'btn-dark' ?>">Waived</a>
        </div>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Member</th>
                <th>Book</th>
                <th>Amount</th>
                <th>Reason</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($fines as $fine): ?>
            <tr>
                <td>#<?= $fine['id'] ?></td>
                <td><?= htmlspecialchars($fine['user_name']) ?></td>
                <td><?= htmlspecialchars($fine['book_title'] ?? 'N/A') ?></td>
                <td><strong><?= number_format($fine['amount'], 2) ?> ETB</strong></td>
                <td><?= htmlspecialchars($fine['reason'] ?? 'N/A') ?></td>
                <td>
                    <?php if ($fine['status'] === 'pending'): ?>
                        <span class="badge badge-warning">Pending</span>
                    <?php elseif ($fine['status'] === 'paid'): ?>
                        <span class="badge badge-success">Paid</span>
                    <?php else: ?>
                        <span class="badge badge-info">Waived</span>
                    <?php endif; ?>
                </td>
                <td><?= date('M d, Y', strtotime($fine['created_at'])) ?></td>
                <td>
                    <?php if ($fine['status'] === 'pending'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="pay">
                            <input type="hidden" name="id" value="<?= $fine['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-check"></i> Paid</button>
                        </form>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="waive">
                            <input type="hidden" name="id" value="<?= $fine['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-dark"><i class="fas fa-undo"></i> Waive</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($fines)): ?>
            <tr><td colspan="8" style="text-align:center;">No fines found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus"></i> Add Manual Fine</h3>
            <button onclick="closeModal('addModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Member</label>
                <select name="user_id" required>
                    <option value="">Select Member</option>
                    <?php foreach ($members as $m): ?>
                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?> (<?= htmlspecialchars($m['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Amount (ETB)</label>
                <input type="number" step="0.01" name="amount" required>
            </div>
            <div class="form-group">
                <label>Reason</label>
                <input type="text" name="reason" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Fine</button>
        </form>
    </div>
</div>

<?php require_once 'template_end.php'; ?>
