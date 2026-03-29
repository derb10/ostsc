<?php
require_once 'config/config.php';
require_once 'config/database.php';
$db = Database::getInstance();

$book_id = intval($_GET['id'] ?? 0);
$book = $db->fetchOne("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE b.id = ?", [$book_id]);

if (!$book) {
    header('Location: opac.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview: <?= htmlspecialchars($book['title']) ?> - Oromia Science Cafe Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Lora', serif; 
            background: #1a1a2e; 
            color: white;
            min-height: 100vh;
        }
        
        .preview-header {
            background: rgba(0,0,0,0.8);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            backdrop-filter: blur(10px);
        }
        
        .preview-header h2 {
            font-size: 1.2rem;
            color: white;
        }
        
        .preview-header h2 span {
            color: #dc2626;
        }
        
        .preview-header a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .preview-header a:hover {
            background: #dc2626;
        }
        
        .preview-content {
            padding: 80px 40px 40px;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .book-preview-frame {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 80px rgba(0,0,0,0.5);
        }
        
        .preview-toolbar {
            background: #f3f4f6;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .preview-toolbar span {
            color: #374151;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
        }
        
        .preview-toolbar a {
            color: #dc2626;
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .preview-toolbar a:hover {
            text-decoration: underline;
        }
        
        .book-pages {
            background: #f8f9fa;
            padding: 60px;
            min-height: 600px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .book-page {
            background: white;
            padding: 50px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }
        
        .book-page:last-child {
            margin-bottom: 0;
        }
        
        .book-cover-page {
            background: linear-gradient(135deg, #dc2626, #991b1b);
            color: white;
            min-height: 400px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        
        .book-cover-page h1 {
            font-size: 2rem;
            margin-bottom: 20px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .book-cover-page p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .book-cover-page .author {
            margin-top: 30px;
            font-style: italic;
        }
        
        .content-page {
            color: #374151;
            font-size: 1rem;
            line-height: 1.8;
            text-align: left;
            font-family: 'Georgia', serif;
        }
        
        .content-page h2 {
            color: #1f2937;
            margin-bottom: 20px;
            font-size: 1.5rem;
        }
        
        .content-page p {
            margin-bottom: 15px;
            text-align: justify;
        }
        
        .preview-notice {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            margin-top: 30px;
        }
        
        .preview-notice i {
            font-size: 2.5rem;
            color: #dc2626;
            margin-bottom: 15px;
        }
        
        .preview-notice h3 {
            font-size: 1.3rem;
            margin-bottom: 10px;
        }
        
        .preview-notice p {
            color: rgba(255,255,255,0.7);
            margin-bottom: 20px;
        }
        
        .preview-notice .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 28px;
            background: #dc2626;
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .preview-notice .btn:hover {
            background: #991b1b;
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .preview-content { padding: 80px 20px 20px; }
            .book-pages { padding: 30px; }
            .book-page { padding: 30px; }
        }
    </style>
</head>
<body>
    <header class="preview-header">
        <h2><i class="fas fa-book"></i> Oromia Science Cafe <span>Library</span></h2>
        <a href="opac-detail.php?id=<?= $book_id ?>">
            <i class="fas fa-arrow-left"></i> Back to Details
        </a>
    </header>
    
    <div class="preview-content">
        <div class="book-preview-frame">
            <div class="preview-toolbar">
                <span><i class="fas fa-eye"></i> Preview Mode - <?= htmlspecialchars($book['title']) ?></span>
                <a href="opac-detail.php?id=<?= $book_id ?>">View Full Details <i class="fas fa-external-link-alt"></i></a>
            </div>
            
            <div class="book-pages">
                <div class="book-page book-cover-page">
                    <h1><?= htmlspecialchars($book['title']) ?></h1>
                    <p class="author">by <?= htmlspecialchars($book['author'] ?? 'Unknown Author') ?></p>
                    <p style="margin-top: 40px; opacity: 0.8;">
                        <?= htmlspecialchars($book['publisher'] ?? 'Publisher') ?><br>
                        <?= htmlspecialchars($book['publish_year'] ?? date('Y')) ?>
                    </p>
                </div>
                
                <?php if (!empty($book['description'])): ?>
                <div class="book-page content-page">
                    <h2>About This Book</h2>
                    <?php foreach (explode("\n", wordwrap($book['description'], 500)) as $para): ?>
                    <?php if (trim($para)): ?>
                    <p><?= htmlspecialchars(trim($para)) ?></p>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="book-page content-page">
                    <h2>Chapter 1</h2>
                    <p>This is a preview of the book content. The full version of this book contains extensive chapters covering topics related to <?= htmlspecialchars($book['category_name'] ?? 'this subject') ?>.</p>
                    <p>Our library offers access to the complete collection of this and many other titles. Visit us to explore our full catalog and borrow physical copies or access digital versions.</p>
                </div>
                <?php endif; ?>
                
                <div class="book-page content-page">
                    <h2>Library Information</h2>
                    <p><strong>ISBN:</strong> <?= htmlspecialchars($book['isbn'] ?? 'N/A') ?></p>
                    <p><strong>Language:</strong> <?= htmlspecialchars($book['language'] ?? 'Amharic') ?></p>
                    <p><strong>Pages:</strong> <?= htmlspecialchars($book['pages'] ?? 'N/A') ?></p>
                    <p><strong>Shelf Location:</strong> <?= htmlspecialchars($book['shelf_number'] ?? 'Contact library for location') ?></p>
                </div>
            </div>
        </div>
        
        <div class="preview-notice">
            <i class="fas fa-info-circle"></i>
            <h3>This is a Limited Preview</h3>
            <p>To access the full content of this book, please visit the library or check our digital collections.</p>
            <a href="opac-detail.php?id=<?= $book_id ?>" class="btn">
                <i class="fas fa-book"></i> View Full Details
            </a>
        </div>
    </div>
</body>
</html>
