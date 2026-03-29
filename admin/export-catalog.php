<?php
$current_page = 'export';
$page_title = 'Export Catalog';
require_once 'template_start.php';

require_once __DIR__ . '/../includes/MarcExporter.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exporter = new MarcExporter();
    $format = $_POST['format'] ?? 'csv';
    $action = $_POST['action'] ?? 'export_all';
    
    if ($action === 'export_selected' && !empty($_POST['book_ids'])) {
        $book_ids = array_map('intval', $_POST['book_ids']);
        $filepath = $exporter->generateExport($format, $book_ids);
    } else {
        $filepath = $exporter->generateExport($format);
    }
    
    if ($filepath && file_exists($filepath)) {
        $filename = basename($filepath);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        unlink($filepath);
        exit;
    } else {
        $error = 'Failed to generate export file';
    }
}

// Get book count
$total_books = $db->fetchOne("SELECT COUNT(*) as c FROM books WHERE opac_visible = 1")['c'];
?>

<div class="page-header">
    <h1><i class="fas fa-file-export"></i> Export Catalog</h1>
    <p>Export library catalog in various formats for interoperability with other systems</p>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><?= $message ?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-error"><?= $error ?></div>
<?php endif; ?>

<div class="export-grid">
    <div class="export-card">
        <div class="export-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="fas fa-file-csv"></i>
        </div>
        <h3>CSV Export</h3>
        <p>Spreadsheet-compatible format for Excel, Google Sheets, etc.</p>
        <form method="post">
            <input type="hidden" name="format" value="csv">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-download"></i> Export <?= number_format($total_books) ?> Books
            </button>
        </form>
    </div>
    
    <div class="export-card">
        <div class="export-icon" style="background: #fef3c7; color: #d97706;">
            <i class="fas fa-file-code"></i>
        </div>
        <h3>JSON Export</h3>
        <p>Machine-readable format for API integration</p>
        <form method="post">
            <input type="hidden" name="format" value="json">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-download"></i> Export JSON
            </button>
        </form>
    </div>
    
    <div class="export-card">
        <div class="export-icon" style="background: #f3e8ff; color: #7c3aed;">
            <i class="fas fa-database"></i>
        </div>
        <h3>MARC21 Export</h3>
        <p>Industry-standard format for library systems (Koha, Alma, etc.)</p>
        <form method="post">
            <input type="hidden" name="format" value="marc">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-download"></i> Export MARC
            </button>
        </form>
    </div>
</div>

<div class="export-info">
    <h3><i class="fas fa-info-circle"></i> About Export Formats</h3>
    
    <div class="format-info-grid">
        <div class="format-info">
            <h4>CSV (Comma-Separated Values)</h4>
            <p>Best for: Spreadsheets, data analysis, spreadsheet imports</p>
            <ul>
                <li>Opens in Excel, Google Sheets, LibreOffice</li>
                <li>Easy to filter and sort</li>
                <li>Includes: Title, Author, ISBN, Publisher, Category</li>
            </ul>
        </div>
        
        <div class="format-info">
            <h4>JSON (JavaScript Object Notation)</h4>
            <p>Best for: API integration, web applications</p>
            <ul>
                <li>Structured data format</li>
                <li>Easy to parse in any programming language</li>
                <li>Includes all book metadata fields</li>
            </ul>
        </div>
        
        <div class="format-info">
            <h4>MARC21</h4>
            <p>Best for: Library system migration, cataloging</p>
            <ul>
                <li>International library standard format</li>
                <li>Compatible with Koha, Evergreen, Alma, Sierra</li>
                <li>Includes: 001-009 control fields, 020 ISBN, 100 author, 245 title</li>
            </ul>
        </div>
    </div>
</div>

<style>
.export-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
    margin-bottom: 32px;
}

.export-card {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    text-align: center;
}

.export-icon {
    width: 64px;
    height: 64px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    font-size: 28px;
}

.export-card h3 {
    margin-bottom: 8px;
    color: var(--dark);
}

.export-card p {
    color: var(--text-muted);
    margin-bottom: 16px;
    font-size: 0.9rem;
}

.export-info {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.export-info h3 {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.format-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 24px;
}

.format-info {
    padding: 16px;
    background: var(--gray-100);
    border-radius: 8px;
}

.format-info h4 {
    color: var(--primary);
    margin-bottom: 8px;
}

.format-info ul {
    margin-top: 12px;
    padding-left: 20px;
}

.format-info li {
    margin-bottom: 4px;
    color: var(--text-muted);
    font-size: 0.9rem;
}
</style>

<?php require_once 'template_end.php'; ?>
