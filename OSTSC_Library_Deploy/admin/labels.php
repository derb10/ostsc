<?php
$current_page = 'labels';
$page_title = 'Labels & Printing';
require_once 'template_start.php';

$books = $db->fetchAll("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE b.opac_visible = 1 ORDER BY b.title");
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-barcode"></i> Labels & Printing</h1>
        <p class="breadcrumb">Home / Cataloging / Labels</p>
    </div>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3>Print Book Labels</h3>
    </div>
    <p style="color:#666;margin-bottom:20px;">Select books to generate printable labels with call numbers, barcodes, and classification information.</p>
    
    <div class="form-row">
        <div class="form-group">
            <label>Select Book</label>
            <select id="bookSelect" onchange="updateLabelPreview()">
                <option value="">-- Select a book --</option>
                <?php foreach ($books as $b): ?>
                <option value="<?= $b['id'] ?>" data-shelf="<?= htmlspecialchars($b['shelf_number'] ?? '') ?>" data-call="<?= htmlspecialchars($b['classification'] ?? '') ?>" data-title="<?= htmlspecialchars($b['title']) ?>" data-author="<?= htmlspecialchars($b['author'] ?? '') ?>">
                    <?= htmlspecialchars($b['title']) ?> - <?= htmlspecialchars($b['author'] ?? 'Unknown') ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Number of Labels</label>
            <input type="number" id="labelCount" value="1" min="1" max="50">
        </div>
    </div>
    
    <div id="labelPreview" style="margin: 20px 0; padding: 20px; border: 2px dashed var(--border-color); border-radius: 8px; display: none;">
        <h4 style="margin-bottom:15px;">Label Preview</h4>
        <div id="labelsContainer"></div>
    </div>
    
    <button onclick="generateLabels()" class="btn btn-primary"><i class="fas fa-print"></i> Generate Labels</button>
    <button onclick="printLabels()" class="btn btn-dark"><i class="fas fa-print"></i> Print Labels</button>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3>Barcode Labels</h3>
    </div>
    <p style="color:#666;margin-bottom:20px;">Generate barcode labels for items. Each item has a unique barcode.</p>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Book Title</th>
                <th>Barcode</th>
                <th>Call Number</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $items = $db->fetchAll("SELECT i.*, b.title FROM items i JOIN books b ON i.book_id = b.id ORDER BY i.id DESC LIMIT 20");
            foreach ($items as $item): 
            ?>
            <tr>
                <td><?= htmlspecialchars(substr($item['title'], 0, 40)) ?>...</td>
                <td><strong><?= $item['barcode'] ?></strong></td>
                <td><?= htmlspecialchars($item['call_number'] ?? 'N/A') ?></td>
                <td><span class="badge <?= $item['status'] === 'available' ? 'badge-success' : 'badge-warning' ?>"><?= ucfirst($item['status']) ?></span></td>
                <td>
                    <button onclick="printBarcode('<?= $item['barcode'] ?>')" class="btn btn-sm btn-dark">
                        <i class="fas fa-print"></i> Print
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<style>
@media print {
    .admin-sidebar, .admin-header, .admin-card:first-of-type, .btn, .no-print { display: none !important; }
    .admin-content { margin-left: 0 !important; }
    #printableLabels { display: block !important; }
}
.label-item {
    width: 200px;
    height: 100px;
    border: 1px solid #000;
    padding: 10px;
    margin: 5px;
    font-size: 12px;
    font-family: monospace;
    page-break-inside: avoid;
    display: inline-block;
}
.label-item .call-number { font-weight: bold; font-size: 14px; border-bottom: 1px solid #000; padding-bottom: 5px; margin-bottom: 5px; }
.label-item .title { font-size: 11px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.label-item .barcode { font-family: 'Libre Barcode 39', cursive; font-size: 24px; text-align: center; }
</style>

<div id="printableLabels" style="display:none;"></div>

<script>
function updateLabelPreview() {
    const select = document.getElementById('bookSelect');
    const preview = document.getElementById('labelPreview');
    if (select.value) {
        preview.style.display = 'block';
        generateLabels();
    } else {
        preview.style.display = 'none';
    }
}

function generateLabels() {
    const select = document.getElementById('bookSelect');
    const count = parseInt(document.getElementById('labelCount').value);
    const option = select.options[select.selectedIndex];
    
    if (!option.value) {
        alert('Please select a book first');
        return;
    }
    
    const shelf = option.dataset.shelf || 'N/A';
    const callNum = option.dataset.call || 'N/A';
    const title = option.dataset.title;
    const author = option.dataset.author;
    
    let html = '';
    for (let i = 0; i < count; i++) {
        html += `<div class="label-item">
            <div class="call-number">${callNum}</div>
            <div class="title" title="${title}">${title}</div>
            <div class="barcode">*${shelf}*</div>
        </div>`;
    }
    
    document.getElementById('labelsContainer').innerHTML = html;
    document.getElementById('printableLabels').innerHTML = html;
}

function printLabels() {
    window.print();
}

function printBarcode(barcode) {
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html><head><title>Barcode - ${barcode}</title>
        <style>
            body { text-align: center; padding: 50px; font-family: monospace; }
            .barcode { font-family: 'Libre Barcode 39', cursive; font-size: 60px; margin: 20px 0; }
            .code { font-size: 18px; letter-spacing: 3px; }
            @media print { body { padding: 20px; } }
        </style>
        <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+39&display=swap" rel="stylesheet">
        </head><body>
        <div class="barcode">*${barcode}*</div>
        <div class="code">${barcode}</div>
        <script>window.onload = function() { window.print(); }<\/script>
        </body></html>
    `);
    printWindow.document.close();
}
</script>

<?php require_once 'template_end.php'; ?>
