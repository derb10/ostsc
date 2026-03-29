<?php
$current_page = 'cataloging';
$page_title = 'Cataloging';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add' || $_POST['action'] === 'edit') {
            $data = [
                'title' => trim($_POST['title']),
                'author' => trim($_POST['author']),
                'isbn' => trim($_POST['isbn']),
                'publisher' => trim($_POST['publisher']),
                'publish_year' => intval($_POST['publish_year']),
                'pages' => intval($_POST['pages']),
                'language' => trim($_POST['language']) ?: 'Amharic',
                'shelf_number' => trim($_POST['shelf_number']),
                'classification' => trim($_POST['classification']),
                'item_type' => $_POST['item_type'],
                'category_id' => intval($_POST['category_id']) ?: null,
                'description' => trim($_POST['description']),
                'opac_visible' => isset($_POST['opac_visible']) ? 1 : 0,
                'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
                'is_new_arrival' => isset($_POST['is_new_arrival']) ? 1 : 0,
                'children_section' => isset($_POST['children_section']) ? 1 : 0
            ];
            
            if ($_POST['action'] === 'add') {
                $book_id = $db->insert('books', $data);
                $db->insert('items', ['book_id' => $book_id, 'status' => 'available', 'barcode' => 'BK' . str_pad($book_id, 6, '0', STR_PAD_LEFT)]);
                
                if ($data['author']) {
                    $existing = $db->fetchOne("SELECT * FROM authorities WHERE type = 'author' AND name = ?", [$data['author']]);
                    if ($existing) {
                        $db->query("UPDATE authorities SET use_count = use_count + 1 WHERE id = ?", [$existing['id']]);
                    } else {
                        $db->insert('authorities', ['type' => 'author', 'name' => $data['author'], 'normalized_name' => strtolower($data['author'])]);
                    }
                }
                $message = 'Book cataloged successfully!';
            } else {
                $db->update('books', $data, 'id = ?', [intval($_POST['id'])]);
                $message = 'Book updated successfully!';
            }
        } elseif ($_POST['action'] === 'delete') {
            $db->delete('books', 'id = ?', [intval($_POST['id'])]);
            $message = 'Book deleted!';
        } elseif ($_POST['action'] === 'bulk_classify') {
            $ids = explode(',', $_POST['ids']);
            foreach ($ids as $id) {
                $db->update('books', [
                    'shelf_number' => trim($_POST['shelf_number']),
                    'classification' => trim($_POST['classification'])
                ], 'id = ?', [intval($id)]);
            }
            $message = 'Bulk classification applied!';
        }
    }
}

$categories = $db->fetchAll("SELECT * FROM categories ORDER BY name");
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;
$search = $_GET['search'] ?? '';

$where = "WHERE 1=1";
$params = [];
if ($search) {
    $where .= " AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
    $params = ["%{$search}%", "%{$search}%", "%{$search}%"];
}

$total = $db->fetchOne("SELECT COUNT(*) as count FROM books b {$where}", $params)['count'];
$books = $db->fetchAll("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id {$where} ORDER BY b.created_at DESC LIMIT {$per_page} OFFSET {$offset}", $params);

$edit_book = null;
if (isset($_GET['edit'])) {
    $edit_book = $db->fetchOne("SELECT * FROM books WHERE id = ?", [intval($_GET['edit'])]);
}
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-tags"></i> Cataloging</h1>
        <p class="breadcrumb">Home / Cataloging</p>
    </div>
    <div class="header-actions">
        <button onclick="openModal('bulkModal')" class="btn btn-dark"><i class="fas fa-layer-group"></i> Bulk Classification</button>
        <button onclick="openModal('addModal')" class="btn btn-primary"><i class="fas fa-plus"></i> New Catalog Entry</button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>

<div class="admin-card">
    <div class="card-header">
        <h3>Catalog Records (<?= $total ?>)</h3>
        <form method="GET" class="search-box" style="margin:0;">
            <input type="text" name="search" placeholder="Search title, author, ISBN..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-dark"><i class="fas fa-search"></i></button>
        </form>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th><input type="checkbox" id="selectAll"></th>
                <th>Title</th>
                <th>Author</th>
                <th>ISBN</th>
                <th>Classification</th>
                <th>Shelf</th>
                <th>Type</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($books as $b): ?>
            <tr>
                <td><input type="checkbox" class="book-check" value="<?= $b['id'] ?>"></td>
                <td><?= htmlspecialchars(substr($b['title'], 0, 40)) ?></td>
                <td><?= htmlspecialchars($b['author'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($b['isbn'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($b['classification'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($b['shelf_number'] ?? 'N/A') ?></td>
                <td><span class="badge badge-info"><?= ucfirst($b['item_type']) ?></span></td>
                <td>
                    <a href="?edit=<?= $b['id'] ?>" class="btn btn-sm btn-dark"><i class="fas fa-edit"></i></a>
                    <a href="../opac-detail.php?id=<?= $b['id'] ?>" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-eye"></i></a>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this record?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $b['id'] ?>">
                        <button type="submit" class="btn btn-sm" style="background:#dc3545;color:white;"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if ($total > $per_page): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= ceil($total / $per_page); $i++): ?>
        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" <?= $i == $page ? 'class="active"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<div id="addModal" class="modal">
    <div class="modal-content" style="max-width:800px;">
        <div class="modal-header">
            <h3><i class="fas fa-plus"></i> <?= $edit_book ? 'Edit' : 'New' ?> Catalog Entry</h3>
            <button onclick="closeModal('addModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="<?= $edit_book ? 'edit' : 'add' ?>">
            <?php if ($edit_book): ?><input type="hidden" name="id" value="<?= $edit_book['id'] ?>"><?php endif; ?>
            
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title" required value="<?= htmlspecialchars($edit_book['title'] ?? '') ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Author</label>
                    <input type="text" name="author" value="<?= htmlspecialchars($edit_book['author'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>ISBN</label>
                    <input type="text" name="isbn" value="<?= htmlspecialchars($edit_book['isbn'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Publisher</label>
                    <input type="text" name="publisher" value="<?= htmlspecialchars($edit_book['publisher'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Year</label>
                    <input type="number" name="publish_year" value="<?= htmlspecialchars($edit_book['publish_year'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Classification (DDC)</label>
                    <input type="text" name="classification" placeholder="e.g., 621.39" value="<?= htmlspecialchars($edit_book['classification'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Shelf Number</label>
                    <input type="text" name="shelf_number" value="<?= htmlspecialchars($edit_book['shelf_number'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Language</label>
                    <select name="language">
                        <option value="Amharic" <?= ($edit_book['language'] ?? '') === 'Amharic' ? 'selected' : '' ?>>Amharic</option>
                        <option value="English" <?= ($edit_book['language'] ?? '') === 'English' ? 'selected' : '' ?>>English</option>
                        <option value="Oromiffa" <?= ($edit_book['language'] ?? '') === 'Oromiffa' ? 'selected' : '' ?>>Oromiffa</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Item Type</label>
                    <select name="item_type">
                        <option value="book" <?= ($edit_book['item_type'] ?? '') === 'book' ? 'selected' : '' ?>>Book</option>
                        <option value="reference" <?= ($edit_book['item_type'] ?? '') === 'reference' ? 'selected' : '' ?>>Reference</option>
                        <option value="journal" <?= ($edit_book['item_type'] ?? '') === 'journal' ? 'selected' : '' ?>>Journal</option>
                        <option value="thesis" <?= ($edit_book['item_type'] ?? '') === 'thesis' ? 'selected' : '' ?>>Thesis</option>
                        <option value="dvd" <?= ($edit_book['item_type'] ?? '') === 'dvd' ? 'selected' : '' ?>>DVD/CD</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= ($edit_book['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3"><?= htmlspecialchars($edit_book['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Options</label>
                <div style="display:flex;gap:20px;flex-wrap:wrap;">
                    <label><input type="checkbox" name="opac_visible" <?= !isset($edit_book) || $edit_book['opac_visible'] ? 'checked' : '' ?>> Visible in OPAC</label>
                    <label><input type="checkbox" name="is_featured" <?= isset($edit_book['is_featured']) && $edit_book['is_featured'] ? 'checked' : '' ?>> Featured</label>
                    <label><input type="checkbox" name="is_new_arrival" <?= isset($edit_book['is_new_arrival']) && $edit_book['is_new_arrival'] ? 'checked' : '' ?>> New Arrival</label>
                    <label><input type="checkbox" name="children_section" <?= isset($edit_book['children_section']) && $edit_book['children_section'] ? 'checked' : '' ?>> Children's Section</label>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $edit_book ? 'Update' : 'Save' ?> Record</button>
            <?php if ($edit_book): ?><a href="cataloging.php" class="btn btn-dark">Cancel</a><?php endif; ?>
        </form>
    </div>
</div>

<div id="bulkModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-layer-group"></i> Bulk Classification</h3>
            <button onclick="closeModal('bulkModal')" class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="bulk_classify">
            <input type="hidden" name="ids" id="selectedIds">
            <p>Apply classification to selected items:</p>
            <div class="form-group">
                <label>Classification (DDC)</label>
                <input type="text" name="classification" placeholder="e.g., 621.39">
            </div>
            <div class="form-group">
                <label>Shelf Number Prefix</label>
                <input type="text" name="shelf_number" placeholder="e.g., CS-">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Apply to Selected</button>
        </form>
    </div>
</div>

<?php if ($edit_book): ?>
<script>openModal('addModal');</script>
<?php endif; ?>

<script>
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('.book-check').forEach(cb => cb.checked = this.checked);
});

document.querySelector('form[action="bulk_classify"]').addEventListener('submit', function(e) {
    const selected = Array.from(document.querySelectorAll('.book-check:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        e.preventDefault();
        alert('Please select at least one item');
        return;
    }
    document.getElementById('selectedIds').value = selected.join(',');
});
</script>

<?php require_once 'template_end.php'; ?>
