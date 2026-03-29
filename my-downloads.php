<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db = Database::getInstance();

$downloads = $db->fetchAll("SELECT dd.*, d.title, d.author_name, d.collection_type, d.file_size
    FROM document_downloads dd
    JOIN digital_collections d ON dd.document_id = d.id
    WHERE dd.user_id = ?
    ORDER BY dd.downloaded_at DESC", [$_SESSION['user_id']]);

$stats['total'] = count($downloads);
$stats['this_month'] = $db->fetchOne("SELECT COUNT(*) as c FROM document_downloads WHERE user_id = ? AND downloaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)", [$_SESSION['user_id']])['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Downloads - Oromia Science Cafe Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root { --primary: #dc2626; --primary-dark: #991b1b; --primary-light: #fef2f2; --dark: #1f2937; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --shadow: 0 4px 20px rgba(0,0,0,0.08); --radius: 16px; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--gray-100); }
        h1, h2, h3 { font-family: 'Lora', serif; font-weight: 700; }
        a { color: var(--primary); text-decoration: none; }
        
        header { position: fixed; top: 0; left: 0; right: 0; z-index: 1000; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 12px 0; box-shadow: var(--shadow); }
        .navbar { max-width: 1400px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .logo-container img { height: 45px; width: auto; border-radius: 8px; }
        .logo-text { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; color: var(--gray-800); }
        .logo-text span { color: var(--primary); }
        .nav-links { display: flex; list-style: none; gap: 8px; }
        .nav-links a { display: flex; padding: 10px 18px; color: var(--gray-600); font-weight: 500; border-radius: 8px; }
        .nav-links a:hover, .nav-links a.active { color: var(--primary); background: var(--primary-light); }
        
        .page-header { background: linear-gradient(135deg, var(--dark) 0%, #374151 100%); color: white; padding: 120px 24px 40px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
        .page-header h1 { font-size: 2rem; margin-bottom: 8px; }
        .page-header p { opacity: 0.8; }
        
        .main-content { padding: 40px 0; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: var(--radius); box-shadow: var(--shadow); text-align: center; }
        .stat-card h3 { font-size: 2.5rem; color: var(--primary); margin-bottom: 5px; }
        .stat-card p { color: #6b7280; }
        
        .card { background: white; border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
        .card-header { padding: 20px 25px; border-bottom: 1px solid var(--gray-200); display: flex; justify-content: space-between; align-items: center; }
        .card-header h2 { font-size: 1.2rem; color: var(--dark); }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--gray-200); }
        th { background: var(--gray-100); font-weight: 600; color: #6b7280; font-size: 0.85rem; text-transform: uppercase; }
        tr:hover { background: var(--gray-100); }
        
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .badge-thesis { background: #dbeafe; color: #1d4ed8; }
        .badge-ebook { background: #d1fae5; color: #059669; }
        .badge-journal { background: #fef3c7; color: #d97706; }
        
        .empty-state { text-align: center; padding: 60px; color: #9ca3af; }
        .empty-state i { font-size: 4rem; margin-bottom: 15px; }
        
        footer { background: var(--dark); color: white; padding: 40px 24px 20px; margin-top: 60px; text-align: center; }
        footer p { color: #9ca3af; }
        
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
            table { display: block; overflow-x: auto; }
        }
    </style>
</head>
<body>
    <header>
        <nav class="navbar">
            <a href="index.php" class="logo-container">
                <img src="assets/images/logo.jpg" alt="OSTSC Library">
                <span class="logo-text">OSTSC <span>Library</span></span>
            </a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="digital-collections.php" class="active">Digital Library</a></li>
                <li><a href="my-account.php">My Account</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </header>
    
    <div class="page-header">
        <div class="container">
            <h1><i class="fas fa-download"></i> My Downloads</h1>
            <p>View your document download history</p>
        </div>
    </div>
    
    <div class="main-content">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?= $stats['total'] ?></h3>
                    <p><i class="fas fa-file-alt"></i> Total Downloads</p>
                </div>
                <div class="stat-card">
                    <h3><?= $stats['this_month'] ?></h3>
                    <p><i class="fas fa-calendar"></i> This Month</p>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-clock"></i> <?= date('M Y') ?></h3>
                    <p><i class="fas fa-calendar"></i> Current Period</p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-history"></i> Download History</h2>
                    <a href="digital-collections.php" style="color: var(--primary);"><i class="fas fa-plus"></i> Browse More</a>
                </div>
                
                <?php if (empty($downloads)): ?>
                <div class="empty-state">
                    <i class="fas fa-download" style="color: var(--gray-200);"></i>
                    <h3>No downloads yet</h3>
                    <p>Start exploring our digital library collection.</p>
                    <a href="digital-collections.php" class="btn" style="display:inline-block;margin-top:15px;padding:12px 24px;background:var(--primary);color:white;border-radius:8px;">Browse Documents</a>
                </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Document</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Downloaded</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($downloads as $dl): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($dl['title']) ?></strong>
                                <div style="font-size:0.85rem;color:#6b7280;"><?= htmlspecialchars($dl['author_name'] ?? 'Unknown') ?></div>
                            </td>
                            <td><span class="badge badge-<?= $dl['collection_type'] ?>"><?= ucfirst($dl['collection_type']) ?></span></td>
                            <td><?= $dl['file_size'] ? number_format($dl['file_size'] / 1024 / 1024, 1) . ' MB' : 'N/A' ?></td>
                            <td><?= date('M d, Y g:i A', strtotime($dl['downloaded_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <footer>
        <p>&copy; <?= date('Y') ?> Oromia Science Cafe Library. All Rights Reserved.</p>
    </footer>
</body>
</html>
