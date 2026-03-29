<?php
$current_page = 'acquisitions';
$page_title = 'Acquisitions';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $db->insert('acquisitions', [
                'title' => trim($_POST['title']),
                'author' => trim($_POST['author']),
                'isbn' => trim($_POST['isbn']),
                'publisher' => trim($_POST['publisher']),
                'suggested_by' => $_SESSION['user_id'],
                'vendor' => trim($_POST['vendor']),
                'cost' => floatval($_POST['cost']) ?: null,
                'notes' => trim($_POST['notes']),
                'status' => 'pending'
            ]);
            $message = 'Acquisition request added!';
        } elseif ($_POST['action'] === 'update_status') {
            $id = intval($_POST['id']);
            $status = $_POST['status'];
            $data = ['status' => $status];
            if ($status === 'ordered') $data['order_date'] = date('Y-m-d');
            if ($status === 'received') {
                $data['received_date'] = date('Y-m-d');
                $acq = $db->fetchOne("SELECT * FROM acquisitions WHERE id = ?", [$id]);
                $book_id = $db->insert('books', [
                    'title' => $acq['title'],
                    'author' => $acq['author'],
                    'isbn' => $acq['isbn'],
                    'publisher' => $acq['publisher'],
                    'opac_visible' => 1
                ]);
                $db->insert('items', ['book_id' => $book_id, 'status' => 'available', 'barcode' => 'BK' . str_pad($book_id, 6, '0', STR_PAD_LEFT)]);
            }
            $db->update('acquisitions', $data, 'id = ?', [$id]);
            $message = 'Status updated!';
        } elseif ($_POST['action'] === 'delete') {
            $db->delete('acquisitions', 'id = ?', [intval($_POST['id'])]);
            $message = 'Deleted!';
        }
    }
}

$filter = $_GET['filter'] ?? 'all';
$where = "WHERE 1=1";
if ($filter !== 'all') $where .= " AND a.status = '" . $filter . "'";

$acquisitions = $db->fetchAll("SELECT a.*, u.name as suggested_by_name 
    FROM acquisitions a 
    LEFT JOIN users u ON a.suggested_by = u.id 
    {$where} ORDER BY a.created_at DESC");

$stats['pending'] = $db->fetchOne("SELECT COUNT(*) as count FROM acquisitions WHERE status = 'pending'")['count'];
$stats['ordered'] = $db->fetchOne("SELECT COUNT(*) as count FROM acquisitions WHERE status = 'ordered'")['count'];
$stats['received'] = $db->fetchOne("SELECT COUNT(*) as count FROM acquisitions WHERE status = 'received'")['count'];
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-shopping-cart"></i> Acquisitions</h1>
        <p class="breadcrumb">Home / Circulation / Acquisitions</p>
    </div>
    <div class="header-actions">
        <button onclick="openModal('addModal')" class="btn btn-primary"><i class="fas fa-plus"></i> New Request</button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>

<div class="admin-stats">
    <div class="stat-card warning">
        <h3>Pending Requests</h3>
        <div class="number"><?= $stats['pending'] ?></div>
    </div>
    <div class="stat-card">
        <h3>Ordered</h3>
        <div class="number"><?= $stats['ordered'] ?></div>
    </div>
    <div class="stat-card success">
        <h3>Received</h3>
        <div class="number"><?= $stats['received'] ?></div>
    </div>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3>Acquisition Requests</h3>
        <div style="display:flex; gap:10px;">
            <a href="?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-dark' ?>">All</a>
            <a href="?filter=pending" class="btn btn-sm <?= $filter === 'pending' ? 'btn-primary' : 'btn-dark' ?>">Pending</a>
            <a href="?filter=ordered" class="btn btn-sm <?= $filter === 'ordered' ? 'btn-primary' : 'btn-dark' ?>">Ordered</a>
            <a href="?filter=received" class="btn btn-sm <?= $filter === 'received' ? 'btn-primary' : 'btn-dark' ?>">Received</a>
        </div>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Author</th>
                <th>ISBN</th>
                <th>Publisher</th>
                <th>Vendor</th>
                <th>Cost</th>
                <th>Status</th>
                <th>Requested</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($acquisitions as $a): ?>
            <tr>
                <td><?= htmlspecialchars($a['title']) ?></td>
                <td><?= htmlspecialchars($a['author'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($a['isbn'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($a['publisher'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($a['vendor'] ?? 'N/A') ?></td>
                <td><?= $a['cost'] ? number_format($a['cost'], 2) . ' ETB' : 'N/A' ?></td>
                <td>
                    <?php
                    $status_colors = ['pending' => 'warning', 'ordered' => 'info', 'received' => 'success', 'cancelled' => 'danger'];
                    ?>
                    <span class="badge badge-<?= $status_colors[$a['status']] ?>"><?= ucfirst($a['status']) ?></span>
                </td>
                <td><?= date('M d, Y', strtotime($a['created_at'])) ?></td>
                <td>
                    <?php if ($a['status'] === 'pending'): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id" value="<?= $a['id'] ?>">
                        <input type="hidden" name="status" value="ordered">
                        <button type="submit" class="btn btn-sm btn-dark"><i class="fas fa-shopping-cart"></i> Order</button>
                    </form>
                    <?php elseif ($a['status'] === 'ordered'): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id" value="<?= $a['id'] ?>">
                        <input type="hidden" name="status" value="received">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-check"></i> Receive</button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $a['id'] ?>">
                        <button type="submit" class="btn btn-sm" style="background:#dc3545;color:white;"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($acquisitions)): ?>
            <tr><td colspan="9" style="text-align:center;">No acquisition requests</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus"></i> New Acquisition Request</h3>
            <button onclick="closeModal('addModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Author</label>
                    <input type="text" name="author">
                </div>
                <div class="form-group">
                    <label>ISBN</label>
                    <input type="text" name="isbn">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Publisher</label>
                    <input type="text" name="publisher">
                </div>
                <div class="form-group">
                    <label>Vendor</label>
                    <input type="text" name="vendor">
                </div>
            </div>
            <div class="form-group">
                <label>Estimated Cost (ETB)</label>
                <input type="number" step="0.01" name="cost">
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Submit Request</button>
        </form>
    </div>
</div>

<?php require_once 'template_end.php'; ?>
