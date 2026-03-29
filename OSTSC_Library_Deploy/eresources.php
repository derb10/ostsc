<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';
$db = Database::getInstance();

$type = $_GET['type'] ?? 'all';
$access = $_GET['access'] ?? 'all';

$where = "WHERE e.status = 'active'";
$params = [];

if ($type !== 'all') {
    $where .= " AND e.resource_type = ?";
    $params[] = $type;
}
if ($access !== 'all') {
    $where .= " AND e.access_type = ?";
    $params[] = $access;
}

$resources = $db->fetchAll("SELECT * FROM eresources e {$where} ORDER BY e.title", $params);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#dc2626">
    <title>E-Resources - Oromia Science Cafe Library</title>
    <meta name="description" content="Access e-books, journals, and research databases including JSTOR, Google Scholar, and more.">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" href="assets/images/logo.jpg" type="image/jpeg">
    <link rel="apple-touch-icon" href="assets/images/logo.jpg">
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=6">
    <link rel="stylesheet" href="assets/css/enhancements.css?v=6">
    <link rel="stylesheet" href="assets/css/mobile.css?v=1">
    <style>
        :root {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --primary-light: #fef2f2;
            --accent: #f59e0b;
            --dark: #1f2937;
            --white: #ffffff;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-400: #9ca3af;
            --gray-600: #4b5563;
            --gray-800: #1f2937;
            --text-muted: #6b7280;
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --radius: 16px;
            --radius-lg: 20px;
            --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body { font-family: 'Inter', sans-serif; background: var(--white); color: var(--gray-800); line-height: 1.6; }
        h1, h2, h3, h4 { font-family: 'Lora', serif; font-weight: 700; }
        a { color: var(--primary); text-decoration: none; transition: var(--transition); }
        a:hover { color: var(--primary-dark); }

        header { position: fixed; top: 0; left: 0; right: 0; z-index: 1000; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 12px 0; box-shadow: var(--shadow); }
        .navbar { max-width: 1400px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .logo-container img { height: 45px; width: auto; border-radius: 8px; animation: float 3s ease-in-out infinite; }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-5px); } }
        .logo-text { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; color: var(--gray-800); }
        .logo-text span { color: var(--primary); }
        .nav-links { display: flex; list-style: none; gap: 8px; align-items: center; }
        .nav-links a { display: flex; padding: 10px 18px; color: var(--gray-600); font-weight: 500; border-radius: 8px; transition: var(--transition); }
        .nav-links a:hover, .nav-links a.active { color: var(--primary); background: var(--primary-light); }
        .nav-links .login-btn { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white !important; margin-left: 8px; }
        .mobile-menu-btn { display: none; background: none; border: none; font-size: 1.5rem; color: var(--gray-600); cursor: pointer; }
        @media (max-width: 1024px) { .mobile-menu-btn { display: block; } .nav-links { display: none; position: fixed; top: 70px; left: 0; right: 0; background: white; flex-direction: column; padding: 20px; box-shadow: var(--shadow); } .nav-links.active { display: flex; } .nav-links li { width: 100%; } .nav-links a { padding: 15px 20px; border-radius: 8px; } }

        .page-hero { background: linear-gradient(135deg, var(--dark) 0%, #374151 100%); padding: 140px 0 80px; text-align: center; position: relative; overflow: hidden; }
        .page-hero::before { content: ''; position: absolute; inset: 0; background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
        .page-hero h1 { color: white !important; font-size: 2.8rem; margin-bottom: 16px; position: relative; }
        .page-hero p { color: rgba(255,255,255,0.85) !important; font-size: 1.15rem; max-width: 600px; margin: 0 auto; position: relative; }

        .main-content { padding: 60px 0; }
        .container { max-width: 1400px; margin: 0 auto; padding: 0 24px; }

        .filters-bar { background: white; padding: 24px; border-radius: var(--radius); margin-bottom: 40px; display: flex; gap: 16px; flex-wrap: wrap; box-shadow: var(--shadow); }
        .filters-bar select { flex: 1; min-width: 200px; padding: 14px 40px 14px 16px; border: 2px solid var(--gray-200); border-radius: 10px; font-size: 0.95rem; cursor: pointer; background: white; color: var(--gray-600); appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 16 16'%3E%3Cpath fill='%2364748b' d='M4 6l4 4 4-4H4z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; }
        .filters-bar select:focus { outline: none; border-color: var(--primary); }

        .resource-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 24px; }
        .resource-card { background: white; border-radius: var(--radius); padding: 28px; box-shadow: var(--shadow); transition: var(--transition); border: 1px solid var(--gray-200); position: relative; overflow: hidden; }
        .resource-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, var(--primary), var(--accent)); transform: scaleX(0); transition: transform 0.3s ease; }
        .resource-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(0,0,0,0.12); }
        .resource-card:hover::before { transform: scaleX(1); }
        .resource-type { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; margin-bottom: 16px; background: var(--primary); color: white; }
        .resource-type.ebook { background: #10b981; }
        .resource-type.ejournal { background: #3b82f6; }
        .resource-type.database { background: var(--accent); }
        .resource-type.video { background: #ef4444; }
        .resource-type.audio { background: #8b5cf6; }
        .resource-title { font-size: 1.15rem; font-weight: 600; margin-bottom: 10px; color: var(--gray-800); line-height: 1.4; }
        .resource-publisher { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 14px; display: flex; align-items: center; gap: 6px; }
        .resource-publisher i { color: var(--gray-600); }
        .resource-desc { color: var(--text-muted); font-size: 0.9rem; line-height: 1.7; margin-bottom: 20px; }
        .resource-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 16px; border-top: 1px solid var(--gray-100); }
        .access-badge { display: flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 20px; font-size: 0.8rem; font-weight: 500; }
        .access-badge.open { background: #dcfce7; color: #10b981; }
        .access-badge.subscription { background: #dbeafe; color: #3b82f6; }
        .access-badge.restricted { background: #fef3c7; color: #d97706; }

        .databases-section { background: var(--gray-100); padding: 80px 0; margin-top: 60px; }
        .section-header { text-align: center; margin-bottom: 50px; }
        .section-header h2 { font-size: 2.5rem; color: var(--gray-800); margin-bottom: 15px; }
        .section-header p { color: var(--text-muted); font-size: 1.1rem; }
        .text-gradient { background: linear-gradient(135deg, var(--primary), var(--accent)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .database-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 24px; }
        .database-item { background: white; padding: 32px 24px; border-radius: var(--radius); text-align: center; box-shadow: var(--shadow); transition: var(--transition); border: 1px solid var(--gray-200); }
        .database-item:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
        .database-icon { width: 64px; height: 64px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border-radius: var(--radius); display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
        .database-icon i { font-size: 1.8rem; color: white; }
        .database-item h4 { color: var(--gray-800); font-size: 1rem; margin-bottom: 6px; }
        .database-item p { font-size: 0.85rem; color: var(--text-muted); }

        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 20px; border-radius: 10px; font-weight: 600; font-size: 0.9rem; cursor: pointer; transition: var(--transition); border: none; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(220,38,38,0.4); color: white; }
        .btn-secondary { background: var(--gray-100); color: var(--gray-600); }
        .btn-secondary:hover { background: var(--gray-200); }

        footer { background: var(--dark); color: white; padding: 60px 24px 30px; }
        .footer-grid { max-width: 1400px; margin: 0 auto; display: grid; grid-template-columns: 2fr repeat(3, 1fr); gap: 50px; }
        @media (max-width: 768px) { .footer-grid { grid-template-columns: 1fr; gap: 30px; } }
        .footer-logo { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
        .footer-logo img { width: 45px; height: 45px; }
        .footer-logo span { font-family: 'Lora', serif; font-size: 1.4rem; font-weight: 700; }
        .footer-logo span span { color: var(--primary); }
        footer p { color: var(--gray-400); line-height: 1.7; }
        footer h4 { margin-bottom: 20px; font-family: 'Inter', sans-serif; }
        footer ul { list-style: none; }
        footer li { margin-bottom: 12px; }
        footer a { color: var(--gray-400); }
        footer a:hover { color: var(--primary); padding-left: 5px; }
        .footer-bottom { max-width: 1400px; margin: 50px auto 0; padding-top: 25px; border-top: 1px solid rgba(255,255,255,0.1); text-align: center; color: var(--gray-400); }

        .scroll-animate { opacity: 0; transform: translateY(30px); transition: all 0.6s ease; }
        .scroll-animate.visible { opacity: 1; transform: translateY(0); }
    </style>
</head>
<body>
    <header>
        <nav class="navbar">
            <a href="index.php" class="logo-container">
                <img src="assets/images/logo.jpg" alt="OSTSC Library">
                <span class="logo-text">OSTSC <span>Library</span></span>
            </a>
            <button class="mobile-menu-btn" onclick="document.querySelector('.nav-links').classList.toggle('active')">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="nav-links">
                <li><a href="index.php"><i class="fas fa-home me-2"></i> Home</a></li>
                <li><a href="opac.php"><i class="fas fa-book me-2"></i> Catalog</a></li>
                <li><a href="eresources.php" class="active"><i class="fas fa-database me-2"></i> E-Resources</a></li>
                <li><a href="events.php"><i class="fas fa-calendar-alt me-2"></i> Events</a></li>
                <li><a href="rooms.php"><i class="fas fa-door-open me-2"></i> Study Rooms</a></li>
                <li><a href="login.php" class="login-btn"><i class="fas fa-user-circle me-2"></i> Login</a></li>
            </ul>
        </nav>
    </header>

    <section class="page-hero">
        <div class="container">
            <h1><i class="fas fa-database"></i> E-Resources Portal</h1>
            <p>Access journals, e-books, databases, and digital collections for your research and learning</p>
        </div>
    </section>

    <div class="main-content">
        <div class="container">
            <div class="filters-bar scroll-animate">
                <select onchange="location.href='eresources.php?type='+this.value+'&access=<?= $access ?>'">
                    <option value="all">All Types</option>
                    <option value="ebook" <?= $type === 'ebook' ? 'selected' : '' ?>>E-Books</option>
                    <option value="ejournal" <?= $type === 'ejournal' ? 'selected' : '' ?>>E-Journals</option>
                    <option value="database" <?= $type === 'database' ? 'selected' : '' ?>>Databases</option>
                    <option value="video" <?= $type === 'video' ? 'selected' : '' ?>>Videos</option>
                    <option value="audio" <?= $type === 'audio' ? 'selected' : '' ?>>Audio</option>
                </select>
                <select onchange="location.href='eresources.php?type=<?= $type ?>&access='+this.value">
                    <option value="all">All Access</option>
                    <option value="open" <?= $access === 'open' ? 'selected' : '' ?>>Open Access</option>
                    <option value="subscription" <?= $access === 'subscription' ? 'selected' : '' ?>>Subscription</option>
                    <option value="restricted" <?= $access === 'restricted' ? 'selected' : '' ?>>Restricted</option>
                </select>
                <a href="eresources.php" class="btn btn-secondary">Clear Filters</a>
            </div>

            <?php if (empty($resources)): ?>
                <div class="empty-state" style="text-align: center; padding: 80px 24px; background: white; border-radius: 16px;">
                    <i class="fas fa-folder-open" style="font-size: 5rem; color: var(--gray-200); margin-bottom: 24px;"></i>
                    <h3>No resources found</h3>
                    <p style="color: var(--text-muted);">Check back soon for new additions!</p>
                </div>
            <?php else: ?>
                <div class="resource-grid">
                    <?php foreach ($resources as $resource): ?>
                    <div class="resource-card scroll-animate">
                        <span class="resource-type <?= $resource['resource_type'] ?>">
                            <i class="fas fa-<?= match($resource['resource_type']) { 'ebook' => 'book', 'ejournal' => 'newspaper', 'database' => 'database', 'video' => 'video', 'audio' => 'headphones', default => 'file' } ?>"></i>
                            <?= ucfirst(str_replace('_', ' ', $resource['resource_type'])) ?>
                        </span>
                        <h3 class="resource-title"><?= htmlspecialchars($resource['title']) ?></h3>
                        <?php if ($resource['publisher']): ?>
                            <p class="resource-publisher"><i class="fas fa-building"></i> <?= htmlspecialchars($resource['publisher']) ?></p>
                        <?php endif; ?>
                        <?php if ($resource['description']): ?>
                            <p class="resource-desc"><?= htmlspecialchars(substr($resource['description'], 0, 150)) ?>...</p>
                        <?php endif; ?>
                        <div class="resource-footer">
                            <span class="access-badge <?= $resource['access_type'] ?>">
                                <i class="fas fa-<?= match($resource['access_type']) { 'open' => 'lock-open', 'subscription' => 'key', 'restricted' => 'user-lock', default => 'lock' } ?>"></i>
                                <?= ucfirst($resource['access_type']) ?> Access
                            </span>
                            <?php if ($resource['url']): ?>
                                <a href="<?= htmlspecialchars($resource['url']) ?>" target="_blank" class="btn btn-primary btn-sm">Access Resource</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <section class="databases-section">
        <div class="container">
            <div class="section-header scroll-animate">
                <h2>Popular <span class="text-gradient">Databases</span></h2>
                <p>Access world-class academic resources</p>
            </div>
            <div class="database-grid">
                <a href="https://www.jstor.org/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #005475, #003d55);"><i class="fas fa-landmark"></i></div>
                    <h4>JSTOR</h4>
                    <p>Academic Journals & Books</p>
                    <span style="color: var(--primary); font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-external-link-alt"></i> Access JSTOR</span>
                </a>
                <a href="https://scholar.google.com/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #4285f4, #1a73e8);"><i class="fas fa-graduation-cap"></i></div>
                    <h4>Google Scholar</h4>
                    <p>Research Search Engine</p>
                    <span style="color: var(--primary); font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-external-link-alt"></i> Search Google Scholar</span>
                </a>
                <a href="https://pubmed.ncbi.nlm.nih.gov/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #1e8e3e, #137333);"><i class="fas fa-dna"></i></div>
                    <h4>PubMed</h4>
                    <p>Medical & Life Sciences</p>
                    <span style="color: var(--primary); font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-external-link-alt"></i> Access PubMed</span>
                </a>
                <a href="https://www.researchgate.net/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #00bbe6, #0095c5);"><i class="fas fa-user-graduate"></i></div>
                    <h4>ResearchGate</h4>
                    <p>Academic Social Network</p>
                    <span style="color: var(--primary); font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-external-link-alt"></i> Visit ResearchGate</span>
                </a>
                <a href="https://www.sciencedirect.com/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #ff6c00, #e65100);"><i class="fas fa-atom"></i></div>
                    <h4>ScienceDirect</h4>
                    <p>Science & Technology</p>
                    <span style="color: var(--primary); font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-external-link-alt"></i> Access ScienceDirect</span>
                </a>
                <a href="https://muse.jhu.edu/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);"><i class="fas fa-book-reader"></i></div>
                    <h4>Project MUSE</h4>
                    <p>Humanities & Social Sciences</p>
                    <span style="color: var(--primary); font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-external-link-alt"></i> Access Project MUSE</span>
                </a>
            </div>
        </div>
    </section>
    
    <section style="padding: 80px 24px; background: white;">
        <div class="container">
            <div class="section-header scroll-animate">
                <h2>Open Access <span class="text-gradient">Resources</span></h2>
                <p>Free academic resources available to everyone</p>
            </div>
            <div class="database-grid">
                <a href="https://www.ncbi.nlm.nih.gov/pmc/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #6c5ce7, #5f4dd0);"><i class="fas fa-dna"></i></div>
                    <h4>PubMed Central</h4>
                    <p>Free Full-Text Articles</p>
                    <span style="color: #10b981; font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-unlock"></i> Completely Free</span>
                </a>
                <a href="https://doaj.org/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #00cec9, #00b5b0);"><i class="fas fa-journal-whills"></i></div>
                    <h4>DOAJ</h4>
                    <p>Directory of Open Access Journals</p>
                    <span style="color: #10b981; font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-unlock"></i> Completely Free</span>
                </a>
                <a href="https://arxiv.org/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #fdcb6e, #f39c12);"><i class="fas fa-file-alt"></i></div>
                    <h4>arXiv</h4>
                    <p>Open Access Preprints</p>
                    <span style="color: #10b981; font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-unlock"></i> Completely Free</span>
                </a>
                <a href="https://www.openaccessbutton.org/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #e17055, #d35400);"><i class="fas fa-door-open"></i></div>
                    <h4>Open Access Button</h4>
                    <p>Free Research Papers</p>
                    <span style="color: #10b981; font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-unlock"></i> Completely Free</span>
                </a>
                <a href="https://core.ac.uk/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #74b9ff, #0984e3);"><i class="fas fa-database"></i></div>
                    <h4>CORE</h4>
                    <p>Open Research Papers</p>
                    <span style="color: #10b981; font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-unlock"></i> Completely Free</span>
                </a>
                <a href="https://www.mdpi.com/" target="_blank" class="database-item scroll-animate" style="text-decoration: none;">
                    <div class="database-icon" style="background: linear-gradient(135deg, #55a3ff, #003d8f);"><i class="fas fa-flask"></i></div>
                    <h4>MDPI</h4>
                    <p>Open Access Publishing</p>
                    <span style="color: #10b981; font-size: 0.8rem; margin-top: 8px; display: block;"><i class="fas fa-unlock"></i> Open Access</span>
                </a>
            </div>
        </div>
    </section>
    
    <!-- JSTOR Integration Section -->
    <section style="padding: 80px 24px; background: linear-gradient(135deg, #001f3f 0%, #003366 100%); color: white;">
        <div class="container">
            <div class="section-header scroll-animate" style="text-align: center; margin-bottom: 50px;">
                <h2 style="color: white; font-size: 2.5rem; margin-bottom: 15px;">
                    <i class="fas fa-university" style="color: #f59e0b;"></i> JSTOR Integration
                </h2>
                <p style="color: rgba(255,255,255,0.8); font-size: 1.1rem; max-width: 700px; margin: 0 auto;">
                    Access millions of academic journals, books, and primary sources through our JSTOR partnership. Available both online and on our library intranet.
                </p>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; max-width: 1000px; margin: 0 auto;">
                <div style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); padding: 30px; border-radius: 16px; text-align: center;">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #005475, #003d55); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i class="fas fa-book" style="font-size: 2rem; color: white;"></i>
                    </div>
                    <h3 style="color: white; margin-bottom: 10px;">JSTOR Books</h3>
                    <p style="color: rgba(255,255,255,0.8); margin-bottom: 20px;">Access thousands of academic books and manuscripts</p>
                    <a href="https://www.jstor.org/" target="_blank" style="display: inline-block; padding: 12px 28px; background: #f59e0b; color: #001f3f; border-radius: 8px; font-weight: 600; text-decoration: none; transition: all 0.3s;">
                        <i class="fas fa-external-link-alt"></i> Access JSTOR
                    </a>
                </div>
                
                <div style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); padding: 30px; border-radius: 16px; text-align: center;">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #005475, #003d55); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i class="fas fa-newspaper" style="font-size: 2rem; color: white;"></i>
                    </div>
                    <h3 style="color: white; margin-bottom: 10px;">JSTOR Journals</h3>
                    <p style="color: rgba(255,255,255,0.8); margin-bottom: 20px;">Peer-reviewed academic journals and articles</p>
                    <a href="https://www.jstor.org/" target="_blank" style="display: inline-block; padding: 12px 28px; background: #f59e0b; color: #001f3f; border-radius: 8px; font-weight: 600; text-decoration: none; transition: all 0.3s;">
                        <i class="fas fa-external-link-alt"></i> Browse Journals
                    </a>
                </div>
                
                <div style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); padding: 30px; border-radius: 16px; text-align: center;">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #005475, #003d55); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i class="fas fa-building" style="font-size: 2rem; color: white;"></i>
                    </div>
                    <h3 style="color: white; margin-bottom: 10px;">Library Intranet</h3>
                    <p style="color: rgba(255,255,255,0.8); margin-bottom: 20px;">Access all resources from library computers</p>
                    <a href="#" style="display: inline-block; padding: 12px 28px; background: rgba(255,255,255,0.2); color: white; border-radius: 8px; font-weight: 600; text-decoration: none; transition: all 0.3s;">
                        <i class="fas fa-wifi"></i> Intranet Access
                    </a>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 40px; padding: 20px; background: rgba(255,255,255,0.05); border-radius: 12px;">
                <p style="color: rgba(255,255,255,0.8); margin-bottom: 10px;">
                    <i class="fas fa-info-circle"></i> JSTOR access is available on-site at the library or through our authenticated proxy for registered members.
                </p>
                <a href="login.php" style="color: #f59e0b; text-decoration: none; font-weight: 600;">
                    Login to access <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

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

    <script src="assets/js/enhancements.js"></script>
    <script src="assets/js/pwa.js"></script>
</body>
</html>
