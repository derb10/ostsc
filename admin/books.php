<?php
$current_page = 'books';
$page_title = 'Book Management';
require_once 'template_start.php';

$message = '';
$isbn_autofill_message = '';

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
        
        // Handle cover image URL
        if (!empty($_POST['cover_image_url'])) {
            $data['cover_image_url'] = trim($_POST['cover_image_url']);
        }
        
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

$categories = $db->fetchAll("SELECT * FROM categories ORDER BY name");
?>

<style>
.isbn-lookup-box {
    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
    border: 2px dashed #0ea5e9;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 24px;
}
.isbn-lookup-box h4 {
    margin: 0 0 12px 0;
    color: #0369a1;
    display: flex;
    align-items: center;
    gap: 8px;
}
.isbn-lookup-row {
    display: flex;
    gap: 12px;
    align-items: flex-end;
}
.isbn-lookup-row input {
    flex: 1;
    padding: 12px 16px;
    border: 2px solid #cbd5e1;
    border-radius: 8px;
    font-size: 1rem;
}
.isbn-lookup-row .btn {
    padding: 12px 24px;
    white-space: nowrap;
}
#isbn-loading {
    display: none;
    margin-left: 8px;
}
.isbn-result {
    margin-top: 16px;
    padding: 16px;
    background: white;
    border-radius: 8px;
    border-left: 4px solid #10b981;
}
.isbn-result h5 {
    margin: 0 0 8px 0;
    color: #10b981;
}
.autofill-fields {
    margin-top: 12px;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.autofill-fields button {
    font-size: 0.8rem;
    padding: 4px 12px;
    background: #dbeafe;
    border: 1px solid #93c5fd;
    border-radius: 20px;
    color: #1e40af;
    cursor: pointer;
}
.autofill-fields button:hover { background: #bfdbfe; }
.cover-preview {
    max-width: 120px;
    max-height: 160px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    margin-top: 12px;
}
</style>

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
    <?php if (!isset($book)): ?>
    <div class="isbn-lookup-box">
        <h4><i class="fas fa-magic"></i> Quick ISBN Lookup (Google Books & OpenLibrary)</h4>
        <div class="isbn-lookup-row">
            <input type="text" id="isbn-input" placeholder="Enter ISBN (e.g., 9780664236501) and press Lookup...">
            <button type="button" class="btn btn-primary" onclick="lookupISBN()">
                <i class="fas fa-search"></i> Lookup ISBN
            </button>
            <span id="isbn-loading"><i class="fas fa-spinner fa-spin"></i> Searching...</span>
        </div>
        <div id="isbn-result" class="isbn-result" style="display:none;">
            <h5><i class="fas fa-check-circle"></i> Book Found!</h5>
            <p id="isbn-book-info"></p>
            <div class="autofill-fields" id="autofill-buttons"></div>
            <img id="isbn-cover-preview" class="cover-preview" style="display:none;">
        </div>
        <div id="isbn-error" class="isbn-result" style="border-left-color:#ef4444;display:none;">
            <h5 style="color:#ef4444;"><i class="fas fa-times-circle"></i> Book Not Found</h5>
            <p>No book found with this ISBN. Please enter details manually.</p>
        </div>
    </div>
    
    <script>
    let lastISBNData = null;
    function lookupISBN() {
        const isbn = document.getElementById('isbn-input').value.trim().replace(/[^0-9X]/g, '');
        if (isbn.length < 10) {
            alert('Please enter a valid ISBN (at least 10 characters)');
            return;
        }
        
        document.getElementById('isbn-loading').style.display = 'inline';
        document.getElementById('isbn-result').style.display = 'none';
        document.getElementById('isbn-error').style.display = 'none';
        
        fetch('<?= $base_url ?? '' ?>/api/isbn-lookup.php?isbn=' + isbn)
            .then(r => r.json())
            .then(data => {
                document.getElementById('isbn-loading').style.display = 'none';
                
                if (data.success && data.data) {
                    lastISBNData = data.data;
                    
                    let info = '<strong>' + (data.data.title || 'N/A') + '</strong>';
                    if (data.data.author) info += '<br>by ' + data.data.author;
                    if (data.data.publisher) info += '<br>Publisher: ' + data.data.publisher;
                    if (data.data.publish_year) info += ' (' + data.data.publish_year + ')';
                    info += '<br><small>Source: ' + (data.source || 'unknown') + '</small>';
                    
                    document.getElementById('isbn-book-info').innerHTML = info;
                    
                    const btns = document.getElementById('autofill-buttons');
                    btns.innerHTML = '';
                    
                    const fields = ['title', 'author', 'publisher', 'publish_year', 'pages', 'language', 'description'];
                    fields.forEach(f => {
                        if (data.data[f]) {
                            const val = String(data.data[f]).substring(0, 80).replace(/'/g, '&#39;');
                            btns.innerHTML += '<button type="button" class="autofill-btn" data-field="' + f + '" data-value="' + val + '">' + f.replace('_', ' ') + '</button>';
                        }
                    });
                    
                    document.querySelectorAll('.autofill-btn').forEach(function(btn) {
                        btn.addEventListener('click', function() {
                            const f = this.getAttribute('data-field');
                            const v = this.getAttribute('data-value').replace(/&#39;/g, "'");
                            const el = document.querySelector('[name="' + f + '"]');
                            if (el) el.value = v;
                        });
                    });
                    
                    // Auto-fill all
                    btns.innerHTML += '<button type="button" onclick="autoFillAll()" style="background:#dcfce7;border-color:#86efac;color:#166534;"><i class="fas fa-bolt"></i> Auto-Fill All</button>';
                    
                    // Show cover
                    if (data.data.cover_url) {
                        const img = document.getElementById('isbn-cover-preview');
                        img.src = data.data.cover_url;
                        img.style.display = 'block';
                        document.getElementById('cover_url_field').value = data.data.cover_url;
                    }
                    
                    document.getElementById('isbn-result').style.display = 'block';
                } else {
                    document.getElementById('isbn-error').style.display = 'block';
                }
            })
            .catch(err => {
                document.getElementById('isbn-loading').style.display = 'none';
                document.getElementById('isbn-error').style.display = 'block';
                document.querySelector('#isbn-error p').textContent = 'Error: ' + err.message;
            });
    }
    
    function fillField(field, value) {
        const el = document.querySelector('[name="' + field + '"]');
        if (el) el.value = value;
    }
    
    function autoFillAll() {
        if (!lastISBNData) return;
        const fieldMap = {
            'title': 'title', 'author': 'author', 'publisher': 'publisher',
            'publish_year': 'publish_year', 'pages': 'pages', 'language': 'language', 'description': 'description'
        };
        Object.keys(fieldMap).forEach(f => {
            if (lastISBNData[f]) {
                const el = document.querySelector('[name="' + f + '"]');
                if (el) el.value = lastISBNData[f];
            }
        });
        // Also set ISBN
        const isbnEl = document.querySelector('[name="isbn"]');
        if (isbnEl && lastISBNData.isbn) isbnEl.value = lastISBNData.isbn;
    }
    
    // Enter key triggers lookup
    document.getElementById('isbn-input').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); lookupISBN(); }
    });
    
    // Auto-fetch cover for existing books
    function fetchCover() {
        const isbn = document.querySelector('[name="isbn"]').value.trim().replace(/[^0-9X]/g, '');
        if (isbn.length >= 10) {
            const img = document.getElementById('isbn-cover-preview');
            img.src = '<?= $base_url ?? '' ?>/api/cover.php?isbn=' + isbn + '&size=M';
            img.style.display = 'block';
        }
    }
    </script>
    <?php endif; ?>
    
    <form method="POST" class="form-grid">
        <input type="hidden" name="action" value="<?= isset($book) ? 'edit' : 'add' ?>">
        <?php if (isset($book)): ?>
        <input type="hidden" name="id" value="<?= $book['id'] ?>">
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label>Title *</label>
                <input type="text" name="title" id="field-title" required value="<?= htmlspecialchars($book['title'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Author</label>
                <input type="text" name="author" id="field-author" value="<?= htmlspecialchars($book['author'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>ISBN <span style="font-weight:normal;color:#6b7280;">(Enter ISBN and click Lookup to auto-fill)</span></label>
                <input type="text" name="isbn" id="field-isbn" value="<?= htmlspecialchars($book['isbn'] ?? '') ?>" placeholder="e.g. 9780664236501">
                <?php if (isset($book) && !empty($book['isbn'])): ?>
                <div style="margin-top:8px;">
                    <img id="isbn-cover-preview" src="/api/cover.php?isbn=<?= urlencode($book['isbn']) ?>&size=M" 
                         style="max-height:100px;border-radius:6px;box-shadow:0 2px 8px rgba(0,0,0,0.15);"
                         onerror="this.style.display='none'">
                </div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>Publisher</label>
                <input type="text" name="publisher" id="field-publisher" value="<?= htmlspecialchars($book['publisher'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Publish Year</label>
                <input type="number" name="publish_year" id="field-publish_year" value="<?= htmlspecialchars($book['publish_year'] ?? '') ?>" min="1800" max="2030">
            </div>
            <div class="form-group">
                <label>Pages</label>
                <input type="number" name="pages" id="field-pages" value="<?= htmlspecialchars($book['pages'] ?? '') ?>" min="1">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Language</label>
                <select name="language" id="field-language">
                    <?php $langs = ['Amharic','English','Oromiffa','Tigrinya','Somali','Arabic','French','German','Other'];
                    foreach ($langs as $l): ?>
                        <option value="<?= $l ?>" <?= ($book['language'] ?? 'Amharic') === $l ? 'selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Item Type</label>
                <select name="item_type">
                    <?php $types = ['book'=>'Book','reference'=>'Reference','journal'=>'Journal','thesis'=>'Thesis','dvd'=>'DVD','cd'=>'CD'];
                    foreach ($types as $v => $t): ?>
                        <option value="<?= $v ?>" <?= ($book['item_type'] ?? 'book') === $v ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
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
                <input type="text" name="classification" value="<?= htmlspecialchars($book['classification'] ?? '') ?>" placeholder="e.g. Pea2000">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($book['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Cover Image URL <span style="font-weight:normal;color:#6b7280;">(Auto-filled from ISBN)</span></label>
                <input type="url" name="cover_image_url" id="cover_url_field" value="<?= htmlspecialchars($book['cover_image_url'] ?? '') ?>" placeholder="https://...">
            </div>
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" id="field-description" rows="4"><?= htmlspecialchars($book['description'] ?? '') ?></textarea>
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
