<?php
$current_page = 'books';
$page_title = 'Book Management';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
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
            'item_type' => $_POST['item_type'] ?? 'book',
            'category_id' => intval($_POST['category_id']) ?: null,
            'description' => trim($_POST['description']),
            'opac_visible' => isset($_POST['opac_visible']) ? 1 : 0,
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            'is_new_arrival' => isset($_POST['is_new_arrival']) ? 1 : 0,
            'children_section' => isset($_POST['children_section']) ? 1 : 0
        ];
        
        if ($action === 'add') {
            $book_id = $db->insert('books', $data);
            $db->insert('items', ['book_id' => $book_id, 'status' => 'available', 'barcode' => 'BK' . str_pad($book_id, 6, '0', STR_PAD_LEFT)]);
            $message = 'Book added successfully!';
        } else {
            $id = intval($_POST['id']);
            $db->update('books', $data, 'id = ?', [$id]);
            $message = 'Book updated successfully!';
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        $db->update('books', ['withdrawn' => 1], 'id = ?', [$id]);
        $message = 'Book deleted successfully!';
    }
}

if (isset($_GET['edit'])) {
    $book = $db->fetchOne("SELECT * FROM books WHERE id = ?", [intval($_GET['edit'])]);
}

if (isset($_GET['add']) || isset($book)):
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-book"></i> <?= isset($book) ? 'Edit Book' : 'Add New Book' ?></h1>
        <p class="breadcrumb">Home / Cataloging / <?= isset($book) ? 'Edit Book' : 'Add Book' ?></p>
    </div>
    <div class="header-actions">
        <a href="books.php" class="btn btn-dark"><i class="fas fa-arrow-left"></i> Back to Books</a>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="admin-card">
    <form method="POST" class="form-grid">
        <input type="hidden" name="action" value="<?= isset($book) ? 'edit' : 'add' ?>">
        <?php if (isset($book)): ?>
        <input type="hidden" name="id" value="<?= $book['id'] ?>">
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title" required value="<?= htmlspecialchars($book['title'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Author</label>
                <input type="text" name="author" value="<?= htmlspecialchars($book['author'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>ISBN</label>
                <input type="text" name="isbn" value="<?= htmlspecialchars($book['isbn'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Publisher</label>
                <input type="text" name="publisher" value="<?= htmlspecialchars($book['publisher'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Publish Year</label>
                <input type="number" name="publish_year" value="<?= htmlspecialchars($book['publish_year'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Pages</label>
                <input type="number" name="pages" value="<?= htmlspecialchars($book['pages'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Language</label>
                <input type="text" name="language" value="<?= htmlspecialchars($book['language'] ?? 'Amharic') ?>">
            </div>
            <div class="form-group">
                <label>Item Type</label>
                <select name="item_type">
                    <option value="book" <?= ($book['item_type'] ?? '') === 'book' ? 'selected' : '' ?>>Book</option>
                    <option value="reference" <?= ($book['item_type'] ?? '') === 'reference' ? 'selected' : '' ?>>Reference</option>
                    <option value="journal" <?= ($book['item_type'] ?? '') === 'journal' ? 'selected' : '' ?>>Journal</option>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Shelf Number</label>
                <input type="text" name="shelf_number" value="<?= htmlspecialchars($book['shelf_number'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Classification</label>
                <input type="text" name="classification" value="<?= htmlspecialchars($book['classification'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="">Select Category</option>
                    <?php foreach ($db->fetchAll("SELECT * FROM categories ORDER BY name") as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($book['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="4"><?= htmlspecialchars($book['description'] ?? '') ?></textarea>
        </div>
        
        <div class="form-group">
            <label>Options</label>
            <div style="display:flex;gap:20px;flex-wrap:wrap;">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="opac_visible" value="1" <?= !isset($book) || $book['opac_visible'] ? 'checked' : '' ?>> Visible in OPAC
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_featured" value="1" <?= !empty($book['is_featured']) ? 'checked' : '' ?>> Featured
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_new_arrival" value="1" <?= !empty($book['is_new_arrival']) ? 'checked' : '' ?>> New Arrival
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="children_section" value="1" <?= !empty($book['children_section']) ? 'checked' : '' ?>> Children's Section
                </label>
            </div>
        </div>
        
        <div class="form-group" style="margin-top:20px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= isset($book) ? 'Update Book' : 'Add Book' ?></button>
        </div>
    </form>
</div>

<?php 
else:
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;
$search = $_GET['search'] ?? '';

$where = "WHERE b.withdrawn = 0";
$params = [];
if ($search) {
    $where .= " AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
    $params = ["%{$search}%", "%{$search}%", "%{$search}%"];
}

$total = $db->fetchOne("SELECT COUNT(*) as count FROM books b {$where}", $params)['count'];
$books = $db->fetchAll("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id {$where} ORDER BY b.created_at DESC LIMIT ? OFFSET ?", [...$params, $per_page, $offset]);
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-book"></i> Books</h1>
        <p class="breadcrumb">Home / Cataloging / Books</p>
    </div>
    <div class="header-actions">
        <a href="books.php?add=1" class="btn btn-primary"><i class="fas fa-plus"></i> Add Book</a>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="admin-card">
    <div class="search-box">
        <form method="GET" style="display:flex;gap:12px;width:100%;">
            <input type="text" name="search" placeholder="Search by title, author, or ISBN..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <?php if ($search): ?>
            <a href="books.php" class="btn btn-dark"><i class="fas fa-times"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Author</th>
                <th>ISBN</th>
                <th>Shelf</th>
                <th>Category</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($books as $b): ?>
            <tr>
                <td><?= htmlspecialchars(substr($b['title'], 0, 40)) ?><?= strlen($b['title']) > 40 ? '...' : '' ?></td>
                <td><?= htmlspecialchars($b['author'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($b['isbn'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($b['shelf_number'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($b['category_name'] ?? 'Uncategorized') ?></td>
                <td>
                    <?php if ($b['withdrawn']): ?>
                        <span class="badge badge-danger">Withdrawn</span>
                    <?php elseif ($b['is_new_arrival']): ?>
                        <span class="badge badge-info">New</span>
                    <?php else: ?>
                        <span class="badge badge-success">Active</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:8px;">
                        <a href="books.php?edit=<?= $b['id'] ?>" class="btn btn-sm btn-dark"><i class="fas fa-edit"></i> Edit</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this book?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                            <button type="submit" class="btn btn-sm" style="background:#ef4444;color:white;"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($books)): ?>
            <tr><td colspan="7" style="text-align:center;padding:40px;color:#9ca3af;">
                <i class="fas fa-book-open" style="font-size:2rem;margin-bottom:10px;display:block;"></i>
                No books found. <?php if ($search): ?><a href="books.php">Clear search</a><?php else: ?><a href="books.php?add=1">Add the first book</a><?php endif; ?>
            </td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if ($total > $per_page): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= ceil($total / $per_page); $i++): ?>
            <a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>" <?= $i == $page ? 'class="active"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once 'template_end.php'; ?>
