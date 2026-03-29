<?php
$current_page = 'audit';
$page_title = 'Audit Log';
require_once 'template_start.php';

$logs = $db->fetchAll("SELECT al.*, u.name as user_name 
    FROM audit_log al 
    LEFT JOIN users u ON al.user_id = u.id 
    ORDER BY al.created_at DESC LIMIT 200");

$actions = $db->fetchAll("SELECT DISTINCT action FROM audit_log ORDER BY action");
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-history"></i> Audit Log</h1>
        <p class="breadcrumb">Home / System / Audit Log</p>
    </div>
    <div class="header-actions">
        <form method="POST" action="export-audit.php" style="display:inline;">
            <button type="submit" class="btn btn-dark"><i class="fas fa-download"></i> Export Log</button>
        </form>
    </div>
</div>

<div class="admin-stats">
    <div class="stat-card">
        <h3>Total Actions</h3>
        <div class="number"><?= count($logs) ?></div>
    </div>
    <div class="stat-card">
        <h3>Unique Actions</h3>
        <div class="number"><?= count($actions) ?></div>
    </div>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3>System Activity Log</h3>
        <form method="GET" style="display:flex;gap:10px;">
            <input type="text" name="search" placeholder="Search actions..." value="<?= $_GET['search'] ?? '' ?>">
            <button type="submit" class="btn btn-sm btn-dark">Filter</button>
        </form>
    </div>
    <div style="max-height: 500px; overflow-y: auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Table</th>
                    <th>Record</th>
                    <th>Details</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $search = $_GET['search'] ?? '';
                foreach ($logs as $log): 
                    if ($search && stripos($log['action'], $search) === false && stripos($log['details'], $search) === false) continue;
                ?>
                <tr>
                    <td><?= date('M d, H:i:s', strtotime($log['created_at'])) ?></td>
                    <td><?= htmlspecialchars($log['user_name'] ?? 'System') ?></td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($log['action']) ?></span></td>
                    <td><?= htmlspecialchars($log['table_name'] ?? 'N/A') ?></td>
                    <td><?= $log['record_id'] ?? 'N/A' ?></td>
                    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;" title="<?= htmlspecialchars($log['details'] ?? '') ?>">
                        <?= htmlspecialchars(substr($log['details'] ?? '', 0, 50)) ?>...
                    </td>
                    <td style="font-family:monospace;font-size:0.8rem;"><?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?>
                <tr><td colspan="7" style="text-align:center;">No logs recorded yet</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'template_end.php'; ?>
