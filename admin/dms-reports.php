<?php
$current_page = 'digital';
$page_title = 'Document Reports';
require_once 'template_start.php';

$period = $_GET['period'] ?? 'all';
$date_condition = '';
$params = [];

if ($period === 'today') {
    $date_condition = "AND DATE(d.created_at) = CURDATE()";
} elseif ($period === 'week') {
    $date_condition = "AND d.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($period === 'month') {
    $date_condition = "AND d.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
} elseif ($period === 'year') {
    $date_condition = "AND d.created_at >= DATE_SUB(NOW(), INTERVAL 365 DAY)";
}

$stats['total_docs'] = $db->fetchOne("SELECT COUNT(*) as c FROM digital_collections")['c'];
$stats['total_downloads'] = $db->fetchOne("SELECT SUM(download_count) as c FROM digital_collections")['c'] ?? 0;
$stats['total_size'] = $db->fetchOne("SELECT SUM(file_size) as c FROM digital_collections WHERE file_size > 0")['c'] ?? 0;

$top_downloaded = $db->fetchAll("SELECT * FROM digital_collections WHERE status = 'published' ORDER BY download_count DESC LIMIT 10");
$recent_uploads = $db->fetchAll("SELECT d.*, u.name as uploaded_by FROM digital_collections d LEFT JOIN users u ON d.created_by = u.id ORDER BY d.created_at DESC LIMIT 10");
$downloads_by_type = $db->fetchAll("SELECT collection_type, COUNT(*) as count, SUM(download_count) as downloads FROM digital_collections GROUP BY collection_type ORDER BY count DESC");
$downloads_by_folder = $db->fetchAll("SELECT f.name, COUNT(d.id) as doc_count, SUM(d.download_count) as downloads 
    FROM document_folders f 
    LEFT JOIN digital_collections d ON f.id = d.folder_id AND d.status = 'published' 
    GROUP BY f.id 
    ORDER BY doc_count DESC");

$recent_downloads = $db->fetchAll("SELECT dd.*, d.title, u.name as user_name 
    FROM document_downloads dd 
    JOIN digital_collections d ON dd.document_id = d.id 
    LEFT JOIN users u ON dd.user_id = u.id 
    ORDER BY dd.downloaded_at DESC LIMIT 20");

$monthly_uploads = $db->fetchAll("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count 
    FROM digital_collections 
    GROUP BY month 
    ORDER BY month DESC 
    LIMIT 12");
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-chart-bar"></i> Document Reports</h1>
        <p class="breadcrumb">Home / Reports / Document Management</p>
    </div>
    <div class="header-actions">
        <select onchange="location.href='?period='+this.value" style="padding:10px;border-radius:8px;border:2px solid var(--gray-200);">
            <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>All Time</option>
            <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Today</option>
            <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>Last 7 Days</option>
            <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Last 30 Days</option>
            <option value="year" <?= $period === 'year' ? 'selected' : '' ?>>Last Year</option>
        </select>
        <a href="digital-collections.php" class="btn btn-primary"><i class="fas fa-archive"></i> View DMS</a>
    </div>
</div>

<div class="admin-stats">
    <div class="stat-card primary">
        <h3><i class="fas fa-file-alt"></i> Total Documents</h3>
        <div class="number"><?= number_format($stats['total_docs']) ?></div>
    </div>
    <div class="stat-card success">
        <h3><i class="fas fa-download"></i> Total Downloads</h3>
        <div class="number"><?= number_format($stats['total_downloads']) ?></div>
    </div>
    <div class="stat-card info">
        <h3><i class="fas fa-database"></i> Storage Used</h3>
        <div class="number"><?= number_format($stats['total_size'] / 1024 / 1024, 1) ?> <small>MB</small></div>
    </div>
    <div class="stat-card warning">
        <h3><i class="fas fa-folder"></i> Folders</h3>
        <div class="number"><?= count($downloads_by_folder) ?></div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-trophy"></i> Most Downloaded Documents</h3>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Document</th>
                    <th>Downloads</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top_downloaded as $i => $doc): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars(substr($doc['title'], 0, 40)) ?>...</td>
                    <td><span class="badge badge-success"><i class="fas fa-download"></i> <?= $doc['download_count'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($top_downloaded)): ?>
                <tr><td colspan="3" style="text-align:center;padding:30px;color:#9ca3af;">No data yet</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-clock"></i> Recent Downloads</h3>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Document</th>
                    <th>User</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_downloads as $dl): ?>
                <tr>
                    <td><?= htmlspecialchars(substr($dl['title'], 0, 30)) ?>...</td>
                    <td><?= htmlspecialchars($dl['user_name'] ?? 'Guest') ?></td>
                    <td><?= date('M d, H:i', strtotime($dl['downloaded_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_downloads)): ?>
                <tr><td colspan="3" style="text-align:center;padding:30px;color:#9ca3af;">No downloads yet</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-upload"></i> Recent Uploads</h3>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Document</th>
                    <th>Type</th>
                    <th>Uploaded By</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_uploads as $doc): ?>
                <tr>
                    <td><?= htmlspecialchars(substr($doc['title'], 0, 35)) ?>...</td>
                    <td><span class="badge badge-info"><?= ucfirst($doc['collection_type']) ?></span></td>
                    <td><?= htmlspecialchars($doc['uploaded_by'] ?? 'Admin') ?></td>
                    <td><?= date('M d, Y', strtotime($doc['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_uploads)): ?>
                <tr><td colspan="4" style="text-align:center;padding:30px;color:#9ca3af;">No uploads yet</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-chart-pie"></i> Downloads by Type</h3>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Documents</th>
                    <th>Downloads</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($downloads_by_type as $type): ?>
                <tr>
                    <td><span class="badge" style="background:var(--primary-light);color:var(--primary);"><?= ucfirst($type['collection_type']) ?></span></td>
                    <td><?= $type['count'] ?></td>
                    <td><?= $type['downloads'] ?? 0 ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($downloads_by_type)): ?>
                <tr><td colspan="3" style="text-align:center;padding:30px;color:#9ca3af;">No data</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-card" style="margin-top:24px;">
    <div class="card-header">
        <h3><i class="fas fa-folder-tree"></i> Downloads by Folder</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Folder</th>
                <th>Documents</th>
                <th>Total Downloads</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($downloads_by_folder as $folder): ?>
            <tr>
                <td><?= htmlspecialchars($folder['name'] ?? 'Uncategorized') ?></td>
                <td><?= $folder['doc_count'] ?></td>
                <td><?= $folder['downloads'] ?? 0 ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'template_end.php'; ?>
