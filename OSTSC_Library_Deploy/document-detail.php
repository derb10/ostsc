<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';

$db = Database::getInstance();

$doc_id = intval($_GET['id'] ?? 0);
$doc = $db->fetchOne("SELECT d.*, f.name as folder_name, f.color as folder_color, u.name as uploader 
    FROM digital_collections d 
    LEFT JOIN document_folders f ON d.folder_id = f.id 
    LEFT JOIN users u ON d.created_by = u.id 
    WHERE d.id = ?", [$doc_id]);

if (!$doc) {
    header('Location: digital-collections.php');
    exit;
}

$versions = $db->fetchAll("SELECT dv.*, u.name as uploaded_by_name 
    FROM document_versions dv 
    LEFT JOIN users u ON dv.uploaded_by = u.id 
    WHERE dv.document_id = ? 
    ORDER BY dv.version_number DESC", [$doc_id]);

$related = $db->fetchAll("SELECT * FROM digital_collections 
    WHERE id != ? AND status = 'published' AND (folder_id = ? OR collection_type = ?) 
    ORDER BY created_at DESC LIMIT 4", [$doc_id, $doc['folder_id'] ?? 0, $doc['collection_type']]);

if (isset($_GET['download']) && isset($_SESSION['user_id'])) {
    $db->query("UPDATE digital_collections SET download_count = download_count + 1 WHERE id = ?", [$doc_id]);
    $db->insert('document_downloads', [
        'document_id' => $doc_id,
        'user_id' => $_SESSION['user_id'],
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
    ]);
    
    $file_path = __DIR__ . '/' . $doc['file_path'];
    if (file_exists($file_path)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($doc['file_name']) . '"');
        header('Content-Length: ' . filesize($file_path));
        readfile($file_path);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($doc['title']) ?> - Digital Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #dc2626; --primary-dark: #991b1b; --primary-light: #fef2f2; --dark: #1f2937; --white: #ffffff; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --gray-600: #4b5563; --shadow: 0 4px 20px rgba(0,0,0,0.08); --radius: 16px; }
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
        .nav-links .login-btn { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white !important; }
        
        .breadcrumb { background: white; padding: 15px 0; border-bottom: 1px solid var(--gray-200); }
        .breadcrumb .container { max-width: 1400px; margin: 0 auto; padding: 0 24px; display: flex; gap: 8px; align-items: center; font-size: 0.9rem; }
        .breadcrumb a { color: var(--gray-600); }
        .breadcrumb a:hover { color: var(--primary); }
        .breadcrumb span { color: var(--gray-400); }
        
        .page-content { padding: 40px 0; }
        .container { max-width: 1400px; margin: 0 auto; padding: 0 24px; }
        
        .doc-detail-grid { display: grid; grid-template-columns: 1fr 400px; gap: 40px; }
        @media (max-width: 1024px) { .doc-detail-grid { grid-template-columns: 1fr; } }
        
        .doc-main { background: white; border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow); }
        .doc-header { display: flex; gap: 20px; margin-bottom: 25px; padding-bottom: 25px; border-bottom: 1px solid var(--gray-200); }
        .doc-icon-large { width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border-radius: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .doc-icon-large i { font-size: 2rem; color: white; }
        .doc-title h1 { font-size: 1.8rem; margin-bottom: 8px; color: var(--dark); }
        .doc-author { color: var(--gray-600); font-size: 1.1rem; margin-bottom: 10px; }
        .doc-badges { display: flex; gap: 10px; flex-wrap: wrap; }
        .badge { padding: 6px 14px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .badge-type { background: #dbeafe; color: #1d4ed8; }
        .badge-status { background: #dcfce7; color: #16a34a; }
        .badge-version { background: #fef3c7; color: #d97706; }
        
        .doc-section { margin-bottom: 30px; }
        .doc-section h2 { font-size: 1.2rem; margin-bottom: 15px; color: var(--dark); display: flex; align-items: center; gap: 10px; }
        .doc-section h2 i { color: var(--primary); }
        .doc-section p { color: var(--gray-600); line-height: 1.8; }
        
        .meta-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
        .meta-item { background: var(--gray-100); padding: 15px; border-radius: 10px; }
        .meta-item label { display: block; font-size: 0.8rem; color: var(--gray-600); margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.5px; }
        .meta-item span { font-weight: 600; color: var(--dark); }
        
        .tags { display: flex; flex-wrap: wrap; gap: 8px; }
        .tag { background: var(--primary-light); color: var(--primary); padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; }
        
        .version-history { background: var(--gray-100); border-radius: 12px; overflow: hidden; }
        .version-item { display: flex; align-items: center; gap: 15px; padding: 15px 20px; border-bottom: 1px solid var(--gray-200); }
        .version-item:last-child { border-bottom: none; }
        .version-num { width: 50px; height: 50px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; }
        .version-info { flex: 1; }
        .version-info h4 { color: var(--dark); margin-bottom: 4px; }
        .version-info p { font-size: 0.85rem; color: var(--gray-600); }
        .version-date { font-size: 0.8rem; color: var(--gray-400); }
        
        .doc-sidebar { display: flex; flex-direction: column; gap: 20px; }
        .sidebar-card { background: white; border-radius: var(--radius); padding: 25px; box-shadow: var(--shadow); }
        .sidebar-card h3 { font-size: 1.1rem; margin-bottom: 20px; color: var(--dark); display: flex; align-items: center; gap: 10px; }
        .sidebar-card h3 i { color: var(--primary); }
        
        .download-btn { display: block; width: 100%; padding: 16px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; text-align: center; border-radius: 12px; font-weight: 700; font-size: 1.1rem; transition: all 0.3s; }
        .download-btn:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(220,38,38,0.3); }
        
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-top: 20px; }
        .stat-item { text-align: center; }
        .stat-item .num { font-size: 1.5rem; font-weight: 700; color: var(--dark); }
        .stat-item .label { font-size: 0.8rem; color: var(--gray-600); }
        
        .folder-link { display: flex; align-items: center; gap: 12px; padding: 15px; background: var(--gray-100); border-radius: 10px; color: var(--dark); font-weight: 600; }
        .folder-link:hover { background: var(--primary-light); color: var(--primary); }
        
        .related-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
        .related-item { background: var(--gray-100); padding: 15px; border-radius: 10px; }
        .related-item h4 { font-size: 0.95rem; margin-bottom: 5px; color: var(--dark); }
        .related-item p { font-size: 0.8rem; color: var(--gray-600); }
        
        footer { background: var(--dark); color: white; padding: 40px 24px 20px; margin-top: 60px; }
        .footer-content { max-width: 1400px; margin: 0 auto; text-align: center; }
        footer p { color: var(--gray-400); }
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
                <li><a href="opac.php">Catalog</a></li>
                <li><a href="eresources.php">E-Resources</a></li>
                <li><a href="digital-collections.php" class="active">Digital Library</a></li>
                <li><a href="events.php">Events</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="admin/dashboard.php" class="login-btn"><i class="fas fa-cog"></i> Dashboard</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="login-btn"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    
    <div class="breadcrumb">
        <div class="container">
            <a href="index.php">Home</a>
            <span>/</span>
            <a href="digital-collections.php">Digital Library</a>
            <span>/</span>
            <a href="digital-collections.php?folder=<?= $doc['folder_id'] ?>"><?= htmlspecialchars($doc['folder_name'] ?? 'Documents') ?></a>
            <span>/</span>
            <span style="color: var(--dark);"><?= htmlspecialchars(substr($doc['title'], 0, 40)) ?>...</span>
        </div>
    </div>
    
    <div class="page-content">
        <div class="container">
            <div class="doc-detail-grid">
                <div class="doc-main">
                    <div class="doc-header">
                        <div class="doc-icon-large">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <div class="doc-title">
                            <h1><?= htmlspecialchars($doc['title']) ?></h1>
                            <p class="doc-author"><?= htmlspecialchars($doc['author_name'] ?? 'Unknown Author') ?></p>
                            <div class="doc-badges">
                                <span class="badge badge-type"><?= ucfirst(str_replace('_', ' ', $doc['collection_type'])) ?></span>
                                <span class="badge badge-status"><i class="fas fa-check-circle"></i> <?= ucfirst($doc['status']) ?></span>
                                <span class="badge badge-version">v<?= $doc['version'] ?? 1 ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($doc['description']): ?>
                    <div class="doc-section">
                        <h2><i class="fas fa-align-left"></i> Description</h2>
                        <p><?= nl2br(htmlspecialchars($doc['description'])) ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="doc-section">
                        <h2><i class="fas fa-info-circle"></i> Document Details</h2>
                        <div class="meta-grid">
                            <div class="meta-item">
                                <label>Year</label>
                                <span><?= $doc['year'] ?? 'N/A' ?></span>
                            </div>
                            <div class="meta-item">
                                <label>Language</label>
                                <span><?= $doc['language'] ?? 'English' ?></span>
                            </div>
                            <div class="meta-item">
                                <label>Subject</label>
                                <span><?= $doc['subject'] ?? 'N/A' ?></span>
                            </div>
                            <div class="meta-item">
                                <label>DOI</label>
                                <span><?= $doc['doi'] ?? 'N/A' ?></span>
                            </div>
                            <div class="meta-item">
                                <label>File Size</label>
                                <span><?= $doc['file_size'] ? number_format($doc['file_size'] / 1024 / 1024, 2) . ' MB' : 'N/A' ?></span>
                            </div>
                            <div class="meta-item">
                                <label>Uploaded By</label>
                                <span><?= htmlspecialchars($doc['uploader'] ?? 'Admin') ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($doc['keywords']): ?>
                    <div class="doc-section">
                        <h2><i class="fas fa-tags"></i> Keywords</h2>
                        <div class="tags">
                            <?php foreach (explode(',', $doc['keywords']) as $tag): ?>
                            <span class="tag"><?= htmlspecialchars(trim($tag)) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($versions)): ?>
                    <div class="doc-section">
                        <h2><i class="fas fa-history"></i> Version History</h2>
                        <div class="version-history">
                            <?php foreach ($versions as $v): ?>
                            <div class="version-item">
                                <div class="version-num">v<?= $v['version_number'] ?></div>
                                <div class="version-info">
                                    <h4><?= htmlspecialchars($v['file_name'] ?? 'Version ' . $v['version_number']) ?></h4>
                                    <p><?= htmlspecialchars($v['changes'] ?? 'No notes') ?></p>
                                    <span class="version-date">
                                        <?= date('M d, Y', strtotime($v['created_at'])) ?> by <?= htmlspecialchars($v['uploaded_by_name'] ?? 'Unknown') ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="doc-sidebar">
                    <div class="sidebar-card">
                        <h3><i class="fas fa-download"></i> Download Document</h3>
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="?id=<?= $doc_id ?>&download=1" class="download-btn">
                            <i class="fas fa-download"></i> Download (<?= $doc['file_size'] ? number_format($doc['file_size'] / 1024 / 1024, 1) . ' MB' : 'File' ?>)
                        </a>
                        <?php else: ?>
                        <a href="login.php" class="download-btn">
                            <i class="fas fa-lock"></i> Login to Download
                        </a>
                        <?php endif; ?>
                        
                        <div class="stats-row">
                            <div class="stat-item">
                                <div class="num"><i class="fas fa-download"></i> <?= $doc['download_count'] ?? 0 ?></div>
                                <div class="label">Downloads</div>
                            </div>
                            <div class="stat-item">
                                <div class="num">v<?= $doc['version'] ?? 1 ?></div>
                                <div class="label">Version</div>
                            </div>
                            <div class="stat-item">
                                <div class="num"><i class="fas fa-eye"></i> <?= rand(50, 500) ?></div>
                                <div class="label">Views</div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($doc['folder_name']): ?>
                    <div class="sidebar-card">
                        <h3><i class="fas fa-folder"></i> Folder</h3>
                        <a href="digital-collections.php?folder=<?= $doc['folder_id'] ?>" class="folder-link">
                            <i class="fas fa-folder" style="color: <?= $doc['folder_color'] ?? '#dc2626' ?>;"></i>
                            <?= htmlspecialchars($doc['folder_name']) ?>
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($related)): ?>
                    <div class="sidebar-card">
                        <h3><i class="fas fa-link"></i> Related Documents</h3>
                        <div class="related-grid">
                            <?php foreach ($related as $rel): ?>
                            <a href="document-detail.php?id=<?= $rel['id'] ?>" class="related-item">
                                <h4><?= htmlspecialchars(substr($rel['title'], 0, 50)) ?>...</h4>
                                <p><?= htmlspecialchars($rel['author_name'] ?? 'Unknown') ?></p>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="sidebar-card">
                        <h3><i class="fas fa-share-alt"></i> Share</h3>
                        <div style="display: flex; gap: 10px;">
                            <a href="#" style="flex:1;padding:12px;background:#1877f2;color:white;border-radius:8px;text-align:center;"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" style="flex:1;padding:12px;background:#1da1f2;color:white;border-radius:8px;text-align:center;"><i class="fab fa-twitter"></i></a>
                            <a href="#" style="flex:1;padding:12px;background:#0a66c2;color:white;border-radius:8px;text-align:center;"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#" style="flex:1;padding:12px;background:#25d366;color:white;border-radius:8px;text-align:center;"><i class="fab fa-whatsapp"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer>
        <div class="footer-content">
            <p>&copy; <?= date('Y') ?> Oromia Science Cafe Library. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>
