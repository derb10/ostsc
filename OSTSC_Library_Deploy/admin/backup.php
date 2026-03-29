<?php
$current_page = 'backup';
$page_title = 'Backup & Restore';
require_once 'template_start.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'backup') {
            try {
                $backup_file = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
                $path = dirname(__DIR__) . '/backups/' . $backup_file;
                
                if (!is_dir(dirname($path))) {
                    mkdir(dirname($path), 0755, true);
                }
                
                $host = DB_HOST;
                $user = DB_USER;
                $pass = DB_PASS;
                $name = DB_NAME;
                
                $cmd = "mysqldump --host=$host --user=$user";
                if ($pass) $cmd .= " --password=$pass";
                $cmd .= " $name > " . escapeshellarg($path);
                
                exec($cmd, $output, $return);
                
                if ($return === 0 && file_exists($path)) {
                    $message = "Backup created successfully: $backup_file (" . number_format(filesize($path) / 1024, 2) . " KB)";
                } else {
                    $error = "Backup command failed. Please ensure mysqldump is available.";
                }
            } catch (Exception $e) {
                $error = "Backup error: " . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'restore') {
            if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] === 0) {
                $file = $_FILES['backup_file']['tmp_name'];
                $filename = $_FILES['backup_file']['name'];
                
                if (pathinfo($filename, PATHINFO_EXTENSION) !== 'sql') {
                    $error = "Please upload a .sql file";
                } else {
                    try {
                        $sql = file_get_contents($file);
                        $statements = explode(';', $sql);
                        
                        foreach ($statements as $statement) {
                            $stmt = trim($statement);
                            if (!empty($stmt)) {
                                $db->query($statement);
                            }
                        }
                        
                        $message = "Database restored successfully from $filename";
                    } catch (Exception $e) {
                        $error = "Restore error: " . $e->getMessage();
                    }
                }
            }
        }
    }
}

$backup_files = [];
$backup_dir = dirname(__DIR__) . '/backups';
if (is_dir($backup_dir)) {
    $files = scandir($backup_dir);
    foreach ($files as $f) {
        if (pathinfo($f, PATHINFO_EXTENSION) === 'sql') {
            $backup_files[] = [
                'name' => $f,
                'size' => filesize($backup_dir . '/' . $f),
                'modified' => filemtime($backup_dir . '/' . $f)
            ];
        }
    }
}
usort($backup_files, function($a, $b) { return $b['modified'] - $a['modified']; });
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-database"></i> Backup & Restore</h1>
        <p class="breadcrumb">Home / System / Backup</p>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="fas fa-times"></i> <?= $error ?></div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-download"></i> Create Backup</h3>
        </div>
        <p style="color:#666;margin-bottom:20px;">Create a full backup of your database. This will export all tables and data.</p>
        <form method="POST">
            <input type="hidden" name="action" value="backup">
            <button type="submit" class="btn btn-primary"><i class="fas fa-download"></i> Create Full Backup</button>
        </form>
        
        <?php if (!empty($backup_files)): ?>
        <h4 style="margin-top:30px;">Recent Backups</h4>
        <table class="data-table">
            <thead>
                <tr><th>File</th><th>Size</th><th>Date</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($backup_files, 0, 5) as $file): ?>
                <tr>
                    <td><?= htmlspecialchars($file['name']) ?></td>
                    <td><?= number_format($file['size'] / 1024, 2) ?> KB</td>
                    <td><?= date('M d, Y H:i', $file['modified']) ?></td>
                    <td>
                        <a href="../backups/<?= htmlspecialchars($file['name']) ?>" class="btn btn-sm btn-dark" download><i class="fas fa-download"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-upload"></i> Restore from Backup</h3>
        </div>
        <p style="color:#666;margin-bottom:20px;"><strong>Warning:</strong> This will replace all current data with the backup data.</p>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="restore">
            <div class="form-group">
                <label>Select Backup File (.sql)</label>
                <input type="file" name="backup_file" accept=".sql" required>
            </div>
            <button type="submit" class="btn btn-primary" onclick="return confirm('Are you sure? This will overwrite all current data!')"><i class="fas fa-upload"></i> Restore Backup</button>
        </form>
    </div>
</div>

<div class="admin-card" style="margin-top:20px;">
    <div class="card-header">
        <h3><i class="fas fa-info-circle"></i> Backup Information</h3>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;">
        <div style="padding:15px;background:var(--oromo-light);border-radius:8px;">
            <h4>Database</h4>
            <p><?= DB_NAME ?></p>
        </div>
        <div style="padding:15px;background:var(--oromo-light);border-radius:8px;">
            <h4>Host</h4>
            <p><?= DB_HOST ?></p>
        </div>
        <div style="padding:15px;background:var(--oromo-light);border-radius:8px;">
            <h4>Last Backup</h4>
            <p><?= !empty($backup_files) ? date('M d, Y H:i', $backup_files[0]['modified']) : 'Never' ?></p>
        </div>
        <div style="padding:15px;background:var(--oromo-light);border-radius:8px;">
            <h4>Total Backups</h4>
            <p><?= count($backup_files) ?></p>
        </div>
    </div>
</div>

<?php require_once 'template_end.php'; ?>
