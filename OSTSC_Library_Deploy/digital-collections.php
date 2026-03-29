<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';

$db = Database::getInstance();

$type = $_GET['type'] ?? 'all';
$folder_id = isset($_GET['folder']) ? intval($_GET['folder']) : null;
$search = trim($_GET['search'] ?? '');

$where = "WHERE d.status = 'published' AND d.file_path IS NOT NULL AND d.file_path != ''";
$params = [];

if ($folder_id) {
    $where .= " AND d.folder_id = ?";
    $params[] = $folder_id;
} elseif ($type !== 'all') {
    $where .= " AND d.collection_type = ?";
    $params[] = $type;
}

if ($search) {
    $where .= " AND (d.title LIKE ? OR d.author_name LIKE ? OR d.description LIKE ? OR d.keywords LIKE ?)";
    $params = array_merge($params, ["%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%"]);
}

$documents = $db->fetchAll("SELECT d.*, f.name as folder_name, f.color as folder_color, f.icon as folder_icon 
    FROM digital_collections d 
    LEFT JOIN document_folders f ON d.folder_id = f.id 
    {$where} 
    ORDER BY d.created_at DESC", $params);

$folders = $db->fetchAll("SELECT f.*, 
    (SELECT COUNT(*) FROM digital_collections WHERE folder_id = f.id AND status = 'published' AND file_path IS NOT NULL) as doc_count 
    FROM document_folders f 
    ORDER BY f.sort_order, f.name");

$stats['total'] = $db->fetchOne("SELECT COUNT(*) as c FROM digital_collections WHERE status = 'published' AND file_path IS NOT NULL AND file_path != ''")['c'];
$stats['thesis'] = $db->fetchOne("SELECT COUNT(*) as c FROM digital_collections WHERE status = 'published' AND collection_type = 'thesis' AND file_path IS NOT NULL")['c'];
$stats['ebook'] = $db->fetchOne("SELECT COUNT(*) as c FROM digital_collections WHERE status = 'published' AND collection_type = 'ebook' AND file_path IS NOT NULL")['c'];
$stats['journal'] = $db->fetchOne("SELECT COUNT(*) as c FROM digital_collections WHERE status = 'published' AND collection_type = 'journal' AND file_path IS NOT NULL")['c'];

if (isset($_GET['download']) && isset($_SESSION['user_id'])) {
    $doc_id = intval($_GET['download']);
    $doc = $db->fetchOne("SELECT * FROM digital_collections WHERE id = ? AND status = 'published'", [$doc_id]);
    if ($doc) {
        $db->query("UPDATE digital_collections SET download_count = download_count + 1 WHERE id = ?", [$doc_id]);
        $db->insert('document_downloads', [
            'document_id' => $doc_id,
            'user_id' => $_SESSION['user_id'],
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Library - Oromia Science Cafe Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=5">
    <style>
        :root { --primary: #dc2626; --primary-dark: #991b1b; --primary-light: #fef2f2; --dark: #1f2937; --white: #ffffff; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --gray-600: #4b5563; --shadow: 0 4px 20px rgba(0,0,0,0.08); --radius: 16px; --accent: #f59e0b; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--gray-100); }
        h1, h2, h3 { font-family: 'Lora', serif; font-weight: 700; }
        a { color: var(--primary); text-decoration: none; }
        a:hover { color: var(--primary-dark); }
        
        header { position: fixed; top: 0; left: 0; right: 0; z-index: 1000; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 12px 0; box-shadow: var(--shadow); }
        .navbar { max-width: 1400px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .logo-container img { height: 45px; width: auto; border-radius: 8px; }
        .logo-text { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; color: var(--gray-800); }
        .logo-text span { color: var(--primary); }
        .nav-links { display: flex; list-style: none; gap: 8px; align-items: center; }
        .nav-links a { display: flex; padding: 10px 18px; color: var(--gray-600); font-weight: 500; border-radius: 8px; transition: all 0.3s; }
        .nav-links a:hover, .nav-links a.active { color: var(--primary); background: var(--primary-light); }
        .nav-links .login-btn { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white !important; }
        
        .page-header { background: linear-gradient(135deg, var(--dark) 0%, #374151 100%); color: white; padding: 120px 24px 60px; text-align: center; position: relative; overflow: hidden; }
        .page-header::before { content: ''; position: absolute; inset: 0; background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
        .page-header h1 { font-size: 2.5rem; margin-bottom: 10px; position: relative; }
        .page-header p { opacity: 0.8; font-size: 1.1rem; position: relative; }
        
        .main-content { padding: 40px 0; }
        .container { max-width: 1400px; margin: 0 auto; padding: 0 24px; }
        
        .search-bar { background: white; padding: 20px; border-radius: var(--radius); margin-bottom: 30px; display: flex; gap: 12px; box-shadow: var(--shadow); }
        .search-bar input { flex: 1; padding: 14px 18px; border: 2px solid var(--gray-200); border-radius: 10px; font-size: 1rem; }
        .search-bar input:focus { outline: none; border-color: var(--primary); }
        .search-bar button { padding: 14px 28px; background: var(--primary); color: white; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-box { background: white; padding: 25px; border-radius: var(--radius); text-align: center; box-shadow: var(--shadow); transition: all 0.3s; }
        .stat-box:hover { transform: translateY(-5px); }
        .stat-box h3 { color: var(--primary); font-size: 2.2rem; margin-bottom: 5px; }
        .stat-box p { color: var(--gray-600); }
        
        .content-grid { display: grid; grid-template-columns: 280px 1fr; gap: 30px; }
        @media (max-width: 900px) { .content-grid { grid-template-columns: 1fr; } }
        
        .folders-sidebar { background: white; border-radius: var(--radius); padding: 20px; box-shadow: var(--shadow); height: fit-content; position: sticky; top: 90px; }
        .folders-sidebar h3 { margin-bottom: 15px; color: var(--dark); font-size: 1.1rem; }
        .folder-item { display: flex; align-items: center; gap: 12px; padding: 12px 15px; border-radius: 10px; transition: all 0.3s; color: var(--gray-600); margin-bottom: 5px; }
        .folder-item:hover { background: var(--gray-100); }
        .folder-item.active { background: var(--primary-light); color: var(--primary); font-weight: 600; }
        .folder-item i { width: 24px; text-align: center; }
        .folder-item .count { margin-left: auto; background: var(--gray-200); padding: 2px 10px; border-radius: 12px; font-size: 0.8rem; }
        .folder-item.active .count { background: var(--primary); color: white; }
        
        .filter-bar { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 25px; }
        .filter-bar a { padding: 10px 20px; border-radius: 25px; text-decoration: none; color: var(--gray-600); background: white; transition: all 0.3s; font-size: 0.9rem; }
        .filter-bar a:hover, .filter-bar a.active { background: var(--primary); color: white; }
        
        .doc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; }
        .doc-card { background: white; border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); transition: all 0.3s; border: 1px solid var(--gray-200); }
        .doc-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0,0,0,0.12); }
        .doc-header { padding: 20px; display: flex; align-items: flex-start; gap: 15px; border-bottom: 1px solid var(--gray-100); }
        .doc-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .doc-icon i { font-size: 1.5rem; color: white; }
        .doc-info h3 { font-size: 1rem; margin-bottom: 5px; color: var(--dark); line-height: 1.4; }
        .doc-info .author { color: var(--gray-600); font-size: 0.85rem; }
        
        .doc-body { padding: 15px 20px; }
        .doc-meta { display: flex; flex-wrap: wrap; gap: 15px; font-size: 0.85rem; color: var(--gray-600); margin-bottom: 12px; }
        .doc-meta span { display: flex; align-items: center; gap: 5px; }
        
        .doc-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
        .doc-tag { background: var(--gray-100); color: var(--gray-600); padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; }
        
        .doc-badge { display: inline-block; padding: 5px 12px; border-radius: 15px; font-size: 0.75rem; font-weight: 600; }
        .badge-thesis { background: #dbeafe; color: #1d4ed8; }
        .badge-ebook { background: #d1fae5; color: #059669; }
        .badge-journal { background: #fef3c7; color: #d97706; }
        .badge-report { background: #f3e8ff; color: #7c3aed; }
        .badge-policy { background: #fee2e2; color: #dc2626; }
        .badge-form { background: #e0e7ff; color: #4338ca; }
        
        .doc-footer { padding: 15px 20px; background: var(--gray-100); display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .doc-stats { font-size: 0.8rem; color: var(--gray-600); display: flex; gap: 15px; }
        .doc-stats span { display: flex; align-items: center; gap: 5px; }
        .btn-download { padding: 10px 20px; background: var(--primary); color: white; border-radius: 8px; font-weight: 600; font-size: 0.9rem; transition: all 0.3s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-download:hover { background: var(--primary-dark); transform: translateY(-2px); }
        
        .empty-state { text-align: center; padding: 80px 20px; background: white; border-radius: var(--radius); }
        .empty-state i { font-size: 4rem; color: var(--gray-200); margin-bottom: 20px; }
        .empty-state h3 { color: var(--gray-600); margin-bottom: 10px; }
        
        footer { background: var(--dark); color: white; padding: 40px 24px 20px; }
        .footer-grid { max-width: 1400px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 40px; }
        .footer-logo { display: flex; align-items: center; gap: 12px; margin-bottom: 15px; }
        .footer-logo img { width: 40px; height: 40px; border-radius: 8px; }
        .footer-logo span { font-family: 'Lora', serif; font-size: 1.2rem; font-weight: 700; }
        .footer-logo span span { color: var(--primary); }
        footer p { color: var(--gray-400); line-height: 1.7; }
        footer h4 { margin-bottom: 15px; }
        footer ul { list-style: none; }
        footer li { margin-bottom: 10px; }
        footer a { color: var(--gray-400); }
        footer a:hover { color: var(--primary); }
        .footer-bottom { max-width: 1400px; margin: 30px auto 0; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); text-align: center; color: var(--gray-400); }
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
                <li><a href="index.php"><i class="fas fa-home me-2"></i> Home</a></li>
                <li><a href="opac.php"><i class="fas fa-book me-2"></i> Catalog</a></li>
                <li><a href="eresources.php"><i class="fas fa-database me-2"></i> E-Resources</a></li>
                <li><a href="digital-collections.php" class="active"><i class="fas fa-archive me-2"></i> Digital Library</a></li>
                <li><a href="events.php"><i class="fas fa-calendar-alt me-2"></i> Events</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="admin/dashboard.php" class="login-btn"><i class="fas fa-cog"></i> Dashboard</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="login-btn"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    
    <div class="page-header">
        <h1><i class="fas fa-archive"></i> Digital Library</h1>
        <p>Access theses, e-books, journals, policies, and research documents</p>
    </div>
    
    <div class="main-content">
        <div class="container">
            <form class="search-bar" method="GET">
                <input type="text" name="search" placeholder="Search documents by title, author, or keywords..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit"><i class="fas fa-search"></i> Search</button>
                <?php if ($folder_id): ?>
                <input type="hidden" name="folder" value="<?= $folder_id ?>">
                <?php endif; ?>
            </form>
            
            <div class="stats-grid">
                <div class="stat-box">
                    <h3><?= $stats['total'] ?></h3>
                    <p><i class="fas fa-file-alt"></i> Total Documents</p>
                </div>
                <div class="stat-box">
                    <h3><?= $stats['thesis'] ?></h3>
                    <p><i class="fas fa-graduation-cap"></i> Theses</p>
                </div>
                <div class="stat-box">
                    <h3><?= $stats['ebook'] ?></h3>
                    <p><i class="fas fa-book"></i> E-Books</p>
                </div>
                <div class="stat-box">
                    <h3><?= $stats['journal'] ?></h3>
                    <p><i class="fas fa-newspaper"></i> Journals</p>
                </div>
            </div>
            
            <div class="content-grid">
                <div class="folders-sidebar">
                    <h3><i class="fas fa-folder-open"></i> Browse by Folder</h3>
                    <a href="digital-collections.php" class="folder-item <?= !$folder_id ? 'active' : '' ?>">
                        <i class="fas fa-globe"></i> All Documents
                        <span class="count"><?= $stats['total'] ?></span>
                    </a>
                    <?php foreach ($folders as $folder): 
                        if ($folder['doc_count'] > 0 || !$folder_id):
                    ?>
                    <a href="?folder=<?= $folder['id'] ?>" class="folder-item <?= $folder_id == $folder['id'] ? 'active' : '' ?>">
                        <i class="fas <?= $folder['icon'] ?? 'fa-folder' ?>" style="color:<?= $folder['color'] ?>;"></i>
                        <?= htmlspecialchars($folder['name']) ?>
                        <span class="count"><?= $folder['doc_count'] ?></span>
                    </a>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </div>
                
                <div>
                    <div class="filter-bar">
                        <a href="digital-collections.php<?= $folder_id ? '?folder='.$folder_id : '' ?>" class="<?= $type === 'all' ? 'active' : '' ?>">All</a>
                        <a href="?type=thesis<?= $folder_id ? '&folder='.$folder_id : '' ?>" class="<?= $type === 'thesis' ? 'active' : '' ?>"><i class="fas fa-graduation-cap"></i> Theses</a>
                        <a href="?type=ebook<?= $folder_id ? '&folder='.$folder_id : '' ?>" class="<?= $type === 'ebook' ? 'active' : '' ?>"><i class="fas fa-book"></i> E-Books</a>
                        <a href="?type=journal<?= $folder_id ? '&folder='.$folder_id : '' ?>" class="<?= $type === 'journal' ? 'active' : '' ?>"><i class="fas fa-newspaper"></i> Journals</a>
                        <a href="?type=report<?= $folder_id ? '&folder='.$folder_id : '' ?>" class="<?= $type === 'report' ? 'active' : '' ?>"><i class="fas fa-chart-bar"></i> Reports</a>
                        <a href="?type=policy<?= $folder_id ? '&folder='.$folder_id : '' ?>" class="<?= $type === 'policy' ? 'active' : '' ?>"><i class="fas fa-gavel"></i> Policies</a>
                    </div>
                    
                    <?php if (empty($documents)): ?>
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <h3>No documents found</h3>
                        <p>Try a different search or browse all documents.</p>
                    </div>
                    <?php else: ?>
                    <div class="doc-grid">
                        <?php foreach ($documents as $doc): 
                            $type_colors = [
                                'thesis' => '#3b82f6',
                                'ebook' => '#10b981',
                                'journal' => '#f59e0b',
                                'report' => '#8b5cf6',
                                'policy' => '#dc2626',
                                'form' => '#06b6d4',
                                'multimedia' => '#ec4899',
                                'archive' => '#6b7280'
                            ];
                            $color = $type_colors[$doc['collection_type']] ?? '#dc2626';
                        ?>
                        <div class="doc-card">
                            <div class="doc-header">
                                <div class="doc-icon" style="background: linear-gradient(135deg, <?= $color ?>, <?= $color ?>99);">
                                    <i class="fas fa-file-pdf"></i>
                                </div>
                                <div class="doc-info">
                                    <h3><?= htmlspecialchars($doc['title']) ?></h3>
                                    <p class="author"><?= htmlspecialchars($doc['author_name'] ?? 'Unknown Author') ?></p>
                                </div>
                            </div>
                            <div class="doc-body">
                                <?php if ($doc['description']): ?>
                                <p style="color: var(--gray-600); font-size: 0.9rem; margin-bottom: 12px; line-height: 1.5;">
                                    <?= htmlspecialchars(substr($doc['description'], 0, 120)) ?><?= strlen($doc['description']) > 120 ? '...' : '' ?>
                                </p>
                                <?php endif; ?>
                                <div class="doc-meta">
                                    <?php if ($doc['year']): ?>
                                    <span><i class="fas fa-calendar"></i> <?= $doc['year'] ?></span>
                                    <?php endif; ?>
                                    <?php if ($doc['language']): ?>
                                    <span><i class="fas fa-language"></i> <?= $doc['language'] ?></span>
                                    <?php endif; ?>
                                    <?php if ($doc['subject']): ?>
                                    <span><i class="fas fa-tag"></i> <?= htmlspecialchars($doc['subject']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($doc['keywords']): ?>
                                <div class="doc-tags">
                                    <?php foreach (explode(',', $doc['keywords']) as $tag): ?>
                                    <span class="doc-tag"><?= htmlspecialchars(trim($tag)) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                                <span class="doc-badge badge-<?= $doc['collection_type'] ?>"><?= ucfirst(str_replace('_', ' ', $doc['collection_type'])) ?></span>
                            </div>
                            <div class="doc-footer">
                                <div class="doc-stats">
                                    <span><i class="fas fa-download"></i> <?= $doc['download_count'] ?? 0 ?></span>
                                    <span><i class="fas fa-clock"></i> <?= date('M d, Y', strtotime($doc['created_at'])) ?></span>
                                </div>
                                <?php if (isset($_SESSION['user_id'])): ?>
                                <a href="document-detail.php?id=<?= $doc['id'] ?>" class="btn-download" style="background: var(--primary);">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if (isset($_SESSION['user_id'])): ?>
                                <a href="?download=<?= $doc['id'] ?>&<?= http_build_query(array_diff_key($_GET, ['download' => ''])) ?>" class="btn-download" style="background: #10b981;">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <?php endif; ?>
                                <?php else: ?>
                                <a href="login.php" class="btn-download">
                                    <i class="fas fa-lock"></i> Login to Download
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <footer>
        <div class="footer-grid">
            <div>
                <div class="footer-logo">
                    <img src="assets/images/logo.jpg" alt="OSTSC Library">
                    <span>OSTSC <span>Library</span></span>
                </div>
                <p>Your gateway to knowledge. Committed to excellence in digital information services.</p>
            </div>
            <div>
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="opac.php">Catalog</a></li>
                    <li><a href="eresources.php">E-Resources</a></li>
                    <li><a href="events.php">Events</a></li>
                </ul>
            </div>
            <div>
                <h4>Contact</h4>
                <ul>
                    <li>Adama, Oromia, Ethiopia</li>
                    <li>admin@ostsc.org.et</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> OSTSC Library. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>
