<?php
/**
 * OSTSC Library - Batch CSV Import Tool
 * Import books from CSV files
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';
requireAdmin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/LibraryEnhancer.php';

$db = Database::getInstance();
$enhancer = new LibraryEnhancer();
$message = '';
$results = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "File upload error: " . $file['error'];
    } elseif ($file['type'] !== 'text/csv' && !str_ends_with($file['name'], '.csv')) {
        $errors[] = "Please upload a CSV file";
    } else {
        $handle = fopen($file['tmp_name'], 'r');
        if ($handle) {
            $headers = fgetcsv($handle);
            $headers = array_map('strtolower', array_map('trim', $headers));
            
            $required = ['title'];
            $hasRequired = true;
            foreach ($required as $r) {
                if (!in_array($r, $headers)) {
                    $hasRequired = false;
                    $errors[] = "Missing required column: {$r}";
                }
            }
            
            if ($hasRequired) {
                $rowNum = 1;
                $imported = 0;
                $skipped = 0;
                $duplicates = 0;
                
                while (($row = fgetcsv($handle)) !== false) {
                    $rowNum++;
                    $data = array_combine($headers, $row);
                    
                    if (empty($data['title'])) {
                        $errors[] = "Row {$rowNum}: Missing title, skipped";
                        $skipped++;
                        continue;
                    }
                    
                    // Check for duplicate ISBN
                    if (!empty($data['isbn'])) {
                        $isbn = preg_replace('/[^0-9X]/', '', $data['isbn']);
                        $existing = $db->fetchOne("SELECT id FROM books WHERE isbn = ?", [$isbn]);
                        if ($existing) {
                            if (isset($_POST['skip_duplicates'])) {
                                $duplicates++;
                                $results[] = "Row {$rowNum}: Duplicate ISBN '{$isbn}' - skipped";
                                continue;
                            } else {
                                $results[] = "Row {$rowNum}: Updating existing book with ISBN '{$isbn}'";
                            }
                        }
                    }
                    
                    // Get category ID
                    $category_id = null;
                    if (!empty($data['category'])) {
                        $cat = $db->fetchOne("SELECT id FROM categories WHERE name LIKE ?", [$data['category']]);
                        if ($cat) $category_id = $cat['id'];
                    }
                    
                    $bookData = [
                        'title' => trim($data['title']),
                        'author' => trim($data['author'] ?? ''),
                        'isbn' => preg_replace('/[^0-9X]/', '', $data['isbn'] ?? ''),
                        'publisher' => trim($data['publisher'] ?? ''),
                        'publish_year' => intval($data['publish_year'] ?? 0) ?: null,
                        'pages' => intval($data['pages'] ?? 0) ?: null,
                        'language' => trim($data['language'] ?? 'Amharic'),
                        'shelf_number' => trim($data['shelf_number'] ?? ''),
                        'classification' => trim($data['classification'] ?? ''),
                        'description' => trim($data['description'] ?? ''),
                        'item_type' => $data['item_type'] ?? 'book',
                        'category_id' => $category_id,
                        'opac_visible' => 1,
                        'is_new_arrival' => !empty($data['new_arrival']) ? 1 : 0,
                        'is_featured' => !empty($data['featured']) ? 1 : 0,
                    ];
                    
                    try {
                        if (!empty($existing)) {
                            $db->update('books', $bookData, 'id = ?', [$existing['id']]);
                            $book_id = $existing['id'];
                        } else {
                            $book_id = $db->insert('books', $bookData);
                        }
                        
                        // Add item
                        $db->insert('items', [
                            'book_id' => $book_id,
                            'status' => 'available',
                            'barcode' => 'BK' . str_pad($book_id, 6, '0', STR_PAD_LEFT)
                        ]);
                        
                        // Fetch cover from OpenLibrary
                        if (!empty($bookData['isbn']) && empty($data['cover_image'])) {
                            $cover = $enhancer->fetchOpenLibraryCover($bookData['isbn']);
                            if ($cover) {
                                $db->query("UPDATE books SET cover_image_url = ? WHERE id = ?", [$cover, $book_id]);
                            }
                        }
                        
                        $imported++;
                        $results[] = "Row {$rowNum}: Imported '{$bookData['title']}' (ID: {$book_id})";
                    } catch (Exception $e) {
                        $errors[] = "Row {$rowNum}: Error - " . $e->getMessage();
                        $skipped++;
                    }
                }
                
                $message = "Import complete: {$imported} imported, {$duplicates} duplicates skipped, {$skipped} errors";
            }
            fclose($handle);
        } else {
            $errors[] = "Could not read file";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Batch Import - OSTSC Library Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f3f4f6; padding: 40px; }
        .container { max-width: 900px; margin: 0 auto; }
        h1 { color: #1f2937; margin-bottom: 24px; }
        .card { background: white; border-radius: 12px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 24px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 600; margin-bottom: 8px; color: #374151; }
        input[type="file"] { padding: 12px; border: 2px dashed #d1d5db; border-radius: 8px; width: 100%; }
        input[type="checkbox"] { margin-right: 8px; }
        .btn { padding: 12px 24px; background: #dc2626; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn:hover { background: #b91c1c; }
        .results { background: #1f2937; color: #d1d5db; padding: 20px; border-radius: 8px; font-family: monospace; max-height: 300px; overflow-y: auto; }
        .results p { margin: 4px 0; }
        .error { color: #ef4444; }
        .success { color: #10b981; }
        .alert { padding: 16px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fef2f2; color: #991b1b; }
        .sample-csv { background: #f3f4f6; padding: 20px; border-radius: 8px; font-family: monospace; font-size: 0.9rem; margin-top: 20px; }
        a { color: #dc2626; }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-upload"></i> Batch Book Import</h1>
        
        <a href="books.php"><i class="fas fa-arrow-left"></i> Back to Books</a>
        
        <?php if ($message): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <strong>Errors:</strong>
            <ul style="margin:8px 0 0 20px;">
                <?php foreach (array_slice($errors, 0, 10) as $e): ?>
                <li><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <h2 style="margin-bottom:20px;">Upload CSV File</h2>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>CSV File</label>
                    <input type="file" name="csv_file" accept=".csv" required>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="skip_duplicates" value="1" checked>
                        Skip duplicate ISBNs
                    </label>
                </div>
                
                <button type="submit" class="btn"><i class="fas fa-upload"></i> Import Books</button>
            </form>
            
            <div class="sample-csv">
                <strong>Required columns:</strong> title<br>
                <strong>Optional columns:</strong> author, isbn, publisher, publish_year, pages, language, shelf_number, classification, description, category, item_type, new_arrival, featured<br><br>
                <strong>Example CSV:</strong><br>
                title,author,isbn,publisher,publish_year,language,category<br>
                "Introduction to Computer Science","John Smith","9780132167001","Pearson",2015,"English","Computer Science"<br>
                "Philosophy of Mind","David Hume","9780199644967","Oxford University Press",2014,"English","Philosophy"
            </div>
        </div>
        
        <?php if (!empty($results)): ?>
        <div class="card">
            <h2 style="margin-bottom:20px;">Import Results</h2>
            <div class="results">
                <?php foreach ($results as $r): 
                    $class = strpos($r, 'Error') !== false ? 'error' : (strpos($r, 'skipped') !== false ? '' : 'success');
                ?>
                <p class="<?php echo $class; ?>"><?php echo htmlspecialchars($r); ?></p>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
