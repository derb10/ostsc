<?php
$current_page = 'loans';
$page_title = 'Circulation Management';
require_once 'template_start.php';

// Load ReadingTracker for reading history tracking
require_once __DIR__ . '/../includes/ReadingTracker.php';
$tracker = new ReadingTracker();

$message = '';
$error = '';

// Auto-update overdue status
$db->query("UPDATE loans SET status = 'overdue' WHERE status = 'active' AND due_date < CURDATE()");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $max_books = intval($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'max_books_per_member'")['setting_value'] ?? 5);
        $loan_duration = intval($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'loan_duration_days'")['setting_value'] ?? 14);
        $max_renewals = intval($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'max_renewal_count'")['setting_value'] ?? 2);
        
        if ($_POST['action'] === 'checkout') {
            $member_id = intval($_POST['member_id']);
            $item_id = intval($_POST['item_id']);
            
            if ($member_id <= 0 || $item_id <= 0) {
                $error = "Please select both member and item";
            } else {
                $unpaid_fines = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM fines WHERE user_id = ? AND status = 'pending'", [$member_id])['total'];
                if ($unpaid_fines > 0) {
                    $error = "Cannot checkout: Member has unpaid fines of " . number_format($unpaid_fines, 2) . " ETB. Fines must be paid first.";
                } else {
                    $active_loans = $db->fetchOne("SELECT COUNT(*) as count FROM loans WHERE user_id = ? AND status = 'active'", [$member_id])['count'];
                    if ($active_loans >= $max_books) {
                        $error = "Member has reached maximum loan limit ({$max_books} books)";
                    } else {
                        $item = $db->fetchOne("SELECT * FROM items WHERE id = ?", [$item_id]);
                        if (!$item || $item['status'] !== 'available') {
                            $error = "Item is not available for checkout";
                        } else {
                            $due_date = date('Y-m-d', strtotime("+{$loan_duration} days"));
                            $loan_id = $db->insert('loans', [
                                'item_id' => $item_id,
                                'user_id' => $member_id,
                                'loan_date' => date('Y-m-d'),
                                'due_date' => $due_date,
                                'status' => 'active'
                            ]);
                            $db->update('items', ['status' => 'borrowed'], 'id = ?', [$item_id]);
                            
                            // Track reading history
                            $tracker->trackBorrow($loan_id, $member_id, $item['book_id'], $item_id);
                            
                            $message = "Book checked out successfully! Due: " . date('M d, Y', strtotime($due_date));
                        }
                    }
                }
            }
        } elseif ($_POST['action'] === 'return') {
            $loan_id = intval($_POST['loan_id']);
            if ($loan_id > 0) {
                $loan = $db->fetchOne("SELECT * FROM loans WHERE id = ?", [$loan_id]);
                if ($loan) {
                    $item = $db->fetchOne("SELECT * FROM items WHERE id = ?", [$loan['item_id']]);
                    $db->update('loans', [
                        'status' => 'returned',
                        'return_date' => date('Y-m-d')
                    ], 'id = ?', [$loan_id]);
                    $db->update('items', ['status' => 'available'], 'id = ?', [$loan['item_id']]);
                    
                    // Track reading history - book returned
                    if ($item) {
                        $tracker->trackReturn($loan_id, $loan['user_id'], $item['book_id']);
                        $tracker->updateChallengeProgress($loan['user_id']);
                    }
                    
                    $message = "Book returned successfully!";
                }
            }
        } elseif ($_POST['action'] === 'renew') {
            $loan_id = intval($_POST['loan_id']);
            if ($loan_id > 0) {
                $loan = $db->fetchOne("SELECT * FROM loans WHERE id = ?", [$loan_id]);
                if ($loan) {
                    if ($loan['renewal_count'] >= $max_renewals) {
                        $error = "Maximum renewals ({$max_renewals}) reached";
                    } else {
                        $new_due = date('Y-m-d', strtotime($loan['due_date'] . " +{$loan_duration} days"));
                        $db->update('loans', [
                            'due_date' => $new_due,
                            'renewal_count' => $loan['renewal_count'] + 1
                        ], 'id = ?', [$loan_id]);
                        $message = "Book renewed! New due date: " . date('M d, Y', strtotime($new_due));
                    }
                }
            }
        }
    }
}

$filter = $_GET['filter'] ?? 'active';
$where = "WHERE 1=1";
if ($filter === 'active') $where .= " AND l.status = 'active'";
elseif ($filter === 'overdue') $where .= " AND (l.status = 'overdue' OR (l.status = 'active' AND l.due_date < CURDATE()))";
elseif ($filter === 'returned') $where .= " AND l.status = 'returned'";

$loans = $db->fetchAll("SELECT l.*, b.title, u.name as user_name, u.card_number, i.barcode 
    FROM loans l 
    JOIN items i ON l.item_id = i.id 
    JOIN books b ON i.book_id = b.id 
    JOIN users u ON l.user_id = u.id 
    {$where} 
    ORDER BY l.created_at DESC LIMIT 100");

$members = $db->fetchAll("SELECT id, name, email, card_number FROM users WHERE role = 'member' AND status = 'active' ORDER BY name");
$available_items = $db->fetchAll("SELECT i.*, b.title, b.author FROM items i JOIN books b ON i.book_id = b.id WHERE i.status = 'available' ORDER BY b.title");

// Get counts for filter tabs
$active_count = $db->fetchOne("SELECT COUNT(*) as c FROM loans WHERE status = 'active'")['c'];
$overdue_count = $db->fetchOne("SELECT COUNT(*) as c FROM loans WHERE status = 'overdue' OR (status = 'active' AND due_date < CURDATE())")['c'];
$returned_count = $db->fetchOne("SELECT COUNT(*) as c FROM loans WHERE status = 'returned'")['c'];
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-exchange-alt"></i> Circulation Management</h1>
        <p class="breadcrumb">Home / Circulation / Loans</p>
    </div>
    <div class="header-actions">
        <button onclick="openModal('checkoutModal')" class="btn btn-primary"><i class="fas fa-hand-holding"></i> New Checkout</button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="admin-card">
    <div class="card-header">
        <h3><i class="fas fa-list"></i> Circulation Records</h3>
        <div style="display:flex;gap:10px;">
            <a href="?filter=active" class="btn btn-sm <?= $filter === 'active' ? 'btn-primary' : 'btn-dark' ?>">
                Active <span class="badge <?= $active_count > 0 ? 'badge-success' : 'badge-secondary' ?>" style="margin-left:5px;"><?= $active_count ?></span>
            </a>
            <a href="?filter=overdue" class="btn btn-sm <?= $filter === 'overdue' ? 'btn-primary' : ($overdue_count > 0 ? 'btn-danger' : 'btn-dark') ?>">
                Overdue <span class="badge <?= $overdue_count > 0 ? 'badge-danger' : 'badge-secondary' ?>" style="margin-left:5px;"><?= $overdue_count ?></span>
            </a>
            <a href="?filter=returned" class="btn btn-sm <?= $filter === 'returned' ? 'btn-primary' : 'btn-dark' ?>">
                Returned <span class="badge badge-secondary" style="margin-left:5px;"><?= $returned_count ?></span>
            </a>
        </div>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Book</th>
                <th>Barcode</th>
                <th>Member</th>
                <th>Loan Date</th>
                <th>Due Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($loans as $loan): 
                $is_overdue = strtotime($loan['due_date']) < time() && $loan['status'] === 'active';
            ?>
            <tr>
                <td><?= htmlspecialchars(substr($loan['title'], 0, 35)) ?><?= strlen($loan['title']) > 35 ? '...' : '' ?></td>
                <td><code style="background:#f3f4f6;padding:2px 6px;border-radius:4px;"><?= htmlspecialchars($loan['barcode']) ?></code></td>
                <td>
                    <?= htmlspecialchars($loan['user_name']) ?><br>
                    <small style="color:#6b7280;"><?= htmlspecialchars($loan['card_number'] ?? '') ?></small>
                </td>
                <td><?= date('M d, Y', strtotime($loan['loan_date'])) ?></td>
                <td><?= date('M d, Y', strtotime($loan['due_date'])) ?></td>
                <td>
                    <?php if ($is_overdue): ?>
                    <span class="badge badge-danger"><i class="fas fa-exclamation-circle"></i> Overdue</span>
                    <?php elseif ($loan['status'] === 'active'): ?>
                    <span class="badge badge-success">Active</span>
                    <?php elseif ($loan['status'] === 'returned'): ?>
                    <span class="badge badge-info">Returned</span>
                    <?php else: ?>
                    <span class="badge badge-warning"><?= ucfirst($loan['status']) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($loan['status'] === 'active'): ?>
                    <div style="display:flex;gap:5px;flex-wrap:wrap;">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="return">
                            <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-undo"></i> Return</button>
                        </form>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="renew">
                            <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-dark"><i class="fas fa-redo"></i> Renew</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($loans)): ?>
            <tr><td colspan="7" style="text-align:center;padding:40px;color:#9ca3af;">
                <i class="fas fa-inbox" style="font-size:2rem;margin-bottom:10px;display:block;"></i>
                No circulation records found
            </td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Checkout Modal -->
<div id="checkoutModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-hand-holding"></i> New Checkout</h3>
            <button onclick="closeModal('checkoutModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST" class="checkout-form">
            <input type="hidden" name="action" value="checkout">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Member *</label>
                <select name="member_id" id="memberSelect" required onchange="checkMemberFines(this.value)">
                    <option value="">-- Select Member --</option>
                    <?php foreach ($members as $m): 
                        $member_fines = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM fines WHERE user_id = ? AND status = 'pending'", [$m['id']])['total'];
                    ?>
                    <option value="<?= $m['id'] ?>" data-fines="<?= $member_fines ?>"><?= htmlspecialchars($m['name']) ?> (<?= htmlspecialchars($m['card_number'] ?? $m['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <div id="fineWarning" style="display:none;margin-top:10px;padding:12px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;color:#dc2626;font-size:0.85rem;">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Unpaid Fines:</strong> <span id="fineAmount">0.00</span> ETB - Checkout blocked
                </div>
            </div>
            <div class="form-group">
                <label><i class="fas fa-book"></i> Item *</label>
                <select name="item_id" required>
                    <option value="">-- Select Available Item --</option>
                    <?php foreach ($available_items as $item): ?>
                    <option value="<?= $item['id'] ?>"><?= htmlspecialchars($item['title']) ?> - <?= htmlspecialchars($item['barcode']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label><i class="fas fa-calendar"></i> Loan Duration</label>
                <input type="text" value="<?= $loan_duration ?> days (<?= $max_books ?> max books per member)" disabled style="background:#f3f4f6;">
            </div>
            <button type="submit" class="btn btn-primary" id="checkoutBtn" style="width:100%;"><i class="fas fa-check"></i> Complete Checkout</button>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function checkMemberFines(memberId) {
    var select = document.getElementById('memberSelect');
    var option = select.options[select.selectedIndex];
    var fines = parseFloat(option.getAttribute('data-fines')) || 0;
    var warning = document.getElementById('fineWarning');
    var fineAmount = document.getElementById('fineAmount');
    var checkoutBtn = document.getElementById('checkoutBtn');
    
    if (fines > 0) {
        warning.style.display = 'block';
        fineAmount.textContent = fines.toFixed(2);
        checkoutBtn.disabled = true;
        checkoutBtn.style.opacity = '0.5';
        checkoutBtn.innerHTML = '<i class="fas fa-ban"></i> Cannot Checkout';
    } else {
        warning.style.display = 'none';
        checkoutBtn.disabled = false;
        checkoutBtn.style.opacity = '1';
        checkoutBtn.innerHTML = '<i class="fas fa-check"></i> Complete Checkout';
    }
}
</script>

<?php require_once 'template_end.php'; ?>
