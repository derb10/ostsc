<?php
$current_page = 'labels';
$page_title = 'QR Code Labels';
require_once 'template_start.php';

require_once __DIR__ . '/../includes/QRCodeGenerator.php';

$generator = new QRCodeGenerator();
$message = '';

// Handle label generation
if (isset($_GET['action']) && $_GET['action'] === 'generate') {
    $book_ids = !empty($_POST['book_ids']) ? array_map('intval', $_POST['book_ids']) : [];
    $labels = $generator->generateBatchQRLabels($book_ids);
    $html = $generator->generateLabelHTML($labels, 3);
    echo $html;
    exit;
}

// Get books for selection
$books = $db->fetchAll("
    SELECT b.id, b.title, b.author, b.shelf_number, i.barcode
    FROM books b
    LEFT JOIN items i ON b.id = i.book_id
    WHERE b.opac_visible = 1
    ORDER BY b.title
    LIMIT 200
");

$total = $db->fetchOne("SELECT COUNT(*) as c FROM books WHERE opac_visible = 1")['c'];
?>

<div class="page-header">
    <h1><i class="fas fa-qrcode"></i> QR Code Labels</h1>
    <p>Generate printable QR code labels for books and items</p>
</div>

<div class="labels-grid">
    <div class="labels-sidebar">
        <h3><i class="fas fa-list"></i> Select Books</h3>
        <p class="text-muted"><?= number_format($total) ?> books available</p>
        
        <form method="post" action="?action=generate" id="labelsForm">
            <div class="search-box">
                <input type="text" id="bookSearch" placeholder="Search books..." class="form-control">
            </div>
            
            <div class="select-actions">
                <button type="button" class="btn btn-sm" onclick="selectAll()">Select All</button>
                <button type="button" class="btn btn-sm" onclick="selectNone()">Clear</button>
            </div>
            
            <div class="book-list" id="bookList">
                <?php foreach ($books as $book): ?>
                <label class="book-item">
                    <input type="checkbox" name="book_ids[]" value="<?= $book['id'] ?>">
                    <div class="book-info">
                        <span class="book-title"><?= htmlspecialchars($book['title']) ?></span>
                        <span class="book-author"><?= htmlspecialchars($book['author'] ?? '') ?></span>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
            
            <div class="selected-count">
                <span id="selectedCount">0</span> books selected
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-print"></i> Generate Labels
            </button>
        </form>
    </div>
    
    <div class="labels-preview">
        <h3><i class="fas fa-eye"></i> Preview</h3>
        <p class="text-muted">Select books to preview QR codes</p>
        
        <div class="preview-area" id="previewArea">
            <div class="preview-placeholder">
                <i class="fas fa-qrcode"></i>
                <p>Select books from the list to see a preview</p>
            </div>
        </div>
        
        <div class="preview-actions" style="display:none" id="previewActions">
            <button type="button" class="btn btn-primary" onclick="window.open('?action=generate&' + $('#labelsForm').serialize(), '_blank')">
                <i class="fas fa-print"></i> Print Labels
            </button>
            <button type="button" class="btn" onclick="downloadSelected()">
                <i class="fas fa-download"></i> Download
            </button>
        </div>
    </div>
</div>

<style>
.labels-grid {
    display: grid;
    grid-template-columns: 400px 1fr;
    gap: 24px;
    min-height: 600px;
}

.labels-sidebar {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.labels-sidebar h3 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.search-box {
    margin: 16px 0;
}

.search-box input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
}

.select-actions {
    display: flex;
    gap: 8px;
    margin-bottom: 12px;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 0.85rem;
    background: var(--gray-200);
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.book-list {
    max-height: 400px;
    overflow-y: auto;
    border: 1px solid var(--border);
    border-radius: 8px;
}

.book-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    border-bottom: 1px solid var(--gray-100);
    cursor: pointer;
    transition: background 0.2s;
}

.book-item:hover {
    background: var(--gray-100);
}

.book-item:last-child {
    border-bottom: none;
}

.book-info {
    flex: 1;
    min-width: 0;
}

.book-title {
    display: block;
    font-weight: 500;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.book-author {
    display: block;
    font-size: 0.8rem;
    color: var(--text-muted);
}

.selected-count {
    padding: 12px;
    background: var(--primary-light);
    color: var(--primary);
    text-align: center;
    font-weight: 500;
    margin: 16px 0;
    border-radius: 8px;
}

.labels-preview {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.preview-area {
    min-height: 400px;
    border: 2px dashed var(--border);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 16px 0;
}

.preview-placeholder {
    text-align: center;
    color: var(--text-muted);
}

.preview-placeholder i {
    font-size: 48px;
    margin-bottom: 16px;
    opacity: 0.3;
}

.preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 16px;
    padding: 16px;
}

.preview-label {
    text-align: center;
    padding: 12px;
    background: var(--gray-100);
    border-radius: 8px;
}

.preview-label img {
    width: 100px;
    height: 100px;
}

.preview-label .title {
    font-size: 0.75rem;
    font-weight: 500;
    margin-top: 8px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.btn-block {
    width: 100%;
}

@media (max-width: 900px) {
    .labels-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
const bookList = document.getElementById('bookList');
const previewArea = document.getElementById('previewArea');
const previewActions = document.getElementById('previewActions');
const selectedCount = document.getElementById('selectedCount');

// Search functionality
document.getElementById('bookSearch').addEventListener('input', function(e) {
    const query = e.target.value.toLowerCase();
    document.querySelectorAll('.book-item').forEach(item => {
        const title = item.querySelector('.book-title').textContent.toLowerCase();
        const author = item.querySelector('.book-author').textContent.toLowerCase();
        item.style.display = (title.includes(query) || author.includes(query)) ? 'flex' : 'none';
    });
});

// Checkbox change handler
bookList.addEventListener('change', function(e) {
    if (e.target.type === 'checkbox') {
        updatePreview();
    }
});

function selectAll() {
    document.querySelectorAll('#bookList input[type="checkbox"]').forEach(cb => cb.checked = true);
    updatePreview();
}

function selectNone() {
    document.querySelectorAll('#bookList input[type="checkbox"]').forEach(cb => cb.checked = false);
    updatePreview();
}

function updatePreview() {
    const checked = document.querySelectorAll('#bookList input[type="checkbox"]:checked');
    selectedCount.textContent = checked.length;
    
    if (checked.length === 0) {
        previewArea.innerHTML = `
            <div class="preview-placeholder">
                <i class="fas fa-qrcode"></i>
                <p>Select books from the list to see a preview</p>
            </div>
        `;
        previewActions.style.display = 'none';
        return;
    }
    
    previewActions.style.display = 'block';
    
    // Get selected book data and generate preview
    const bookIds = Array.from(checked).map(cb => cb.value);
    const bookTitles = {};
    document.querySelectorAll('#bookList input[type="checkbox"]').forEach(cb => {
        if (bookIds.includes(cb.value)) {
            bookTitles[cb.value] = cb.closest('.book-item').querySelector('.book-title').textContent;
        }
    });
    
    // Generate QR URLs (using Google Charts)
    let html = '<div class="preview-grid">';
    bookIds.slice(0, 20).forEach(id => {
        const title = bookTitles[id];
        const data = encodeURIComponent(JSON.stringify({type: 'ostsc_book', id: id}));
        const qrUrl = `https://chart.googleapis.com/chart?cht=qr&chs=100x100&choe=UTF-8&chl=${data}`;
        html += `
            <div class="preview-label">
                <img src="${qrUrl}" alt="QR">
                <div class="title" title="${title}">${title}</div>
            </div>
        `;
    });
    html += '</div>';
    
    if (bookIds.length > 20) {
        html += `<p style="text-align:center;color:#666;padding:10px;">Showing 20 of ${bookIds.length} labels</p>`;
    }
    
    previewArea.innerHTML = html;
}

function downloadSelected() {
    document.getElementById('labelsForm').submit();
}
</script>

<?php require_once 'template_end.php'; ?>
