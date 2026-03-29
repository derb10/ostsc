<?php
require_once '../config/config.php';
require_once '../config/session.php';
requireAdmin();

require_once '../config/database.php';
$db = Database::getInstance();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['import_books'])) {
        if ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $file = fopen($_FILES['csv_file']['tmp_name'], 'r');
            $header = fgetcsv($file);
            $imported = 0;
            
            while (($row = fgetcsv($file)) !== false) {
                if (count($row) >= 2) {
                    $title = trim($row[0]);
                    $author = trim($row[1] ?? '');
                    $isbn = trim($row[2] ?? '');
                    $publisher = trim($row[3] ?? '');
                    $year = intval($row[4] ?? date('Y'));
                    $shelf = trim($row[5] ?? '');
                    
                    if ($title) {
                        $book_id = $db->insert('books', [
                            'title' => $title,
                            'author' => $author,
                            'isbn' => $isbn,
                            'publisher' => $publisher,
                            'publish_year' => $year,
                            'shelf_number' => $shelf,
                            'opac_visible' => 1
                        ]);
                        
                        $db->insert('items', [
                            'book_id' => $book_id,
                            'barcode' => 'BK' . str_pad($book_id, 6, '0', STR_PAD_LEFT),
                            'status' => 'available'
                        ]);
                        $imported++;
                    }
                }
            }
            fclose($file);
            $message = "Successfully imported $imported books!";
        } else {
            $error = "Error uploading file.";
        }
    }
    
    if (isset($_POST['export_books'])) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=books_export.csv');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Title', 'Author', 'ISBN', 'Publisher', 'Year', 'Shelf Number', 'Status']);
        
        $books = $db->fetchAll("SELECT b.*, i.status as item_status FROM books b LEFT JOIN items i ON b.id = i.book_id");
        foreach ($books as $book) {
            fputcsv($output, [
                $book['title'],
                $book['author'] ?? '',
                $book['isbn'] ?? '',
                $book['publisher'] ?? '',
                $book['publish_year'] ?? '',
                $book['shelf_number'] ?? '',
                $book['item_status'] ?? ''
            ]);
        }
        fclose($output);
        exit;
    }
    
    if (isset($_POST['export_members'])) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=members_export.csv');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Name', 'Email', 'Phone', 'Status', 'Joined']);
        
        $members = $db->fetchAll("SELECT name, email, phone, status, created_at FROM users WHERE role = 'member'");
        foreach ($members as $m) {
            fputcsv($output, [$m['name'], $m['email'], $m['phone'] ?? '', $m['status'], $m['created_at']]);
        }
        fclose($output);
        exit;
    }
    
    if (isset($_POST['export_loans'])) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=loans_export.csv');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Book', 'Member', 'Loan Date', 'Due Date', 'Return Date', 'Status']);
        
        $loans = $db->fetchAll("SELECT b.title, u.name, l.loan_date, l.due_date, l.return_date, l.status 
            FROM loans l 
            JOIN items i ON l.item_id = i.id 
            JOIN books b ON i.book_id = b.id 
            JOIN users u ON l.user_id = u.id");
        foreach ($loans as $l) {
            fputcsv($output, [$l['title'], $l['name'], $l['loan_date'], $l['due_date'], $l['return_date'] ?? '', $l['status']]);
        }
        fclose($output);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Import/Export - OSTSC Library</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: var(--oromo-light); }
        .admin-layout { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: var(--oromo-black); color: white; padding: 20px; position: fixed; height: 100vh; }
        .admin-sidebar h2 { color: white; margin-bottom: 30px; }
        .admin-sidebar h2 span { color: var(--oromo-red); }
        .admin-nav { list-style: none; }
        .admin-nav li { margin-bottom: 5px; }
        .admin-nav a { display: flex; align-items: center; gap: 10px; padding: 12px 15px; color: rgba(255,255,255,0.8); border-radius: 5px; }
        .admin-nav a:hover, .admin-nav a.active { background: var(--oromo-red); color: white; }
        .admin-nav svg { width: 20px; height: 20px; fill: currentColor; }
        .admin-content { flex: 1; margin-left: 250px; padding: 30px; }
        .import-card { background: white; padding: 30px; border-radius: 10px; box-shadow: var(--shadow); margin-bottom: 30px; }
        .import-card h3 { margin-bottom: 20px; color: var(--oromo-black); }
        .import-card p { color: var(--text-secondary); margin-bottom: 20px; font-size: 0.9rem; }
        .file-input { display: flex; gap: 15px; align-items: center; margin-bottom: 20px; }
        .file-input input[type=file] { flex: 1; padding: 10px; border: 1px solid var(--border-color); border-radius: 5px; }
        .format-hint {
            background: var(--oromo-light);
            padding: 15px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 0.85rem;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h2>OSTSC <span>Admin</span></h2>
            <ul class="admin-nav">
                <li><a href="dashboard.php"><svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg><span>Dashboard</span></a></li>
                <li><a href="reports.php"><svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/></svg><span>Reports</span></a></li>
                <li><a href="import-export.php" class="active"><svg viewBox="0 0 24 24"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg><span>Import/Export</span></a></li>
            </ul>
        </aside>

        <main class="admin-content">
            <h1 style="margin-bottom:30px;">Import / Export Data</h1>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="import-card">
                <h3>Import Books (CSV)</h3>
                <p>Upload a CSV file with book data. The file should have columns: Title, Author, ISBN, Publisher, Year, Shelf Number</p>
                <form method="POST" enctype="multipart/form-data">
                    <div class="file-input">
                        <input type="file" name="csv_file" accept=".csv" required>
                        <button type="submit" name="import_books" class="btn btn-primary">Import Books</button>
                    </div>
                </form>
                <div class="format-hint">
                    <strong>CSV Format Example:</strong><br>
                    Title,Author,ISBN,Publisher,Year,Shelf<br>
                    "Book Title","Author Name","978-0-123456-78-9","Publisher Name",2024,"Shelf-12"
                </div>
            </div>

            <div class="import-card">
                <h3>Export Data</h3>
                <p>Download your library data in CSV format for backup or analysis.</p>
                <div style="display:flex;gap:15px;flex-wrap:wrap;">
                    <form method="POST">
                        <button type="submit" name="export_books" class="btn btn-primary">Export Books (CSV)</button>
                    </form>
                    <form method="POST">
                        <button type="submit" name="export_members" class="btn btn-primary">Export Members (CSV)</button>
                    </form>
                    <form method="POST">
                        <button type="submit" name="export_loans" class="btn btn-primary">Export Loans (CSV)</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
