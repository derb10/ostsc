<?php
require_once '../config/config.php';
require_once '../config/session.php';
requireAdmin();

require_once '../config/database.php';
$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['respond_id'])) {
    $id = intval($_POST['respond_id']);
    $response = trim($_POST['admin_response']);
    $db->update('feedback', ['admin_response' => $response, 'status' => 'responded', 'response_date' => date('Y-m-d H:i:s')], 'id = ?', ['id' => $id]);
}

$feedback = $db->fetchAll("SELECT f.*, u.name as user_name FROM feedback f LEFT JOIN users u ON f.user_id = u.id ORDER BY f.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Feedback - OSTSC Library</title>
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
        .data-table { background: white; padding: 25px; border-radius: 10px; box-shadow: var(--shadow); margin-bottom: 30px; }
        .feedback-item { border-bottom: 1px solid var(--border-color); padding: 20px 0; }
        .feedback-item:last-child { border-bottom: none; }
        .feedback-header { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .feedback-header h4 { color: var(--oromo-black); }
        .feedback-meta { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 10px; }
        .feedback-message { background: var(--oromo-light); padding: 15px; border-radius: 5px; margin: 10px 0; }
        .badge { padding: 4px 10px; border-radius: 15px; font-size: 0.8rem; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-success { background: #d4edda; color: #155724; }
        .stars { color: #f1c40f; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h2>OSTSC <span>Admin</span></h2>
            <ul class="admin-nav">
                <li><a href="dashboard.php"><svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg><span>Dashboard</span></a></li>
                <li><a href="feedback-admin.php" class="active"><svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg><span>Feedback</span></a></li>
            </ul>
        </aside>
        <main class="admin-content">
            <h1 style="margin-bottom:20px;">Feedback & Complaints</h1>
            
            <?php if (empty($feedback)): ?>
                <div class="data-table">
                    <p>No feedback yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($feedback as $f): ?>
                <div class="data-table" style="margin-bottom:20px;">
                    <div class="feedback-item">
                        <div class="feedback-header">
                            <h4><?= htmlspecialchars($f['name'] ?? $f['user_name'] ?? 'Anonymous') ?></h4>
                            <span class="badge <?= $f['status'] === 'responded' ? 'badge-success' : 'badge-warning' ?>">
                                <?= ucfirst($f['status']) ?>
                            </span>
                        </div>
                        <div class="feedback-meta">
                            <?= $f['email'] ?? '' ?> | 
                            <?= ucfirst($f['message_type']) ?> | 
                            <?php if ($f['rating']): ?>
                                <span class="stars"><?= str_repeat('★', $f['rating']) ?></span>
                            <?php endif; ?>
                            | <?= date('M d, Y H:i', strtotime($f['created_at'])) ?>
                        </div>
                        <div class="feedback-message">
                            <?= nl2br(htmlspecialchars($f['message'])) ?>
                        </div>
                        <?php if ($f['admin_response']): ?>
                            <div style="background:#d4edda;padding:15px;border-radius:5px;margin-top:10px;">
                                <strong>Admin Response:</strong>
                                <p><?= nl2br(htmlspecialchars($f['admin_response'])) ?></p>
                                <small><?= date('M d, Y H:i', strtotime($f['response_date'])) ?></small>
                            </div>
                        <?php elseif ($f['status'] !== 'responded'): ?>
                            <form method="POST" style="margin-top:15px;">
                                <input type="hidden" name="respond_id" value="<?= $f['id'] ?>">
                                <div class="form-group">
                                    <label>Admin Response</label>
                                    <textarea name="admin_response" required style="min-height:80px;"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Send Response</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
