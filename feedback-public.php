<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';

$db = Database::getInstance();
$publicFeedback = $db->fetchAll("SELECT f.*, u.name as user_name FROM feedback f LEFT JOIN users u ON f.user_id = u.id WHERE f.is_public = 1 OR f.status = 'responded' ORDER BY f.created_at DESC LIMIT 20");

$page_title = 'Public Feedback';
$current_page = 'feedback-public';
?>
<?php include 'includes/header.php'; ?>

<section class="page-hero">
    <div class="container">
        <p class="breadcrumb"><a href="feedback.php">Feedback</a><span>/</span>Public Feedback</p>
        <h1><i class="fas fa-comments"></i> Community Feedback</h1>
        <p>See what other library users are saying about their experiences.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!empty($publicFeedback)): ?>
            <div class="grid-3 mb-5">
                <div class="card text-center card-hover">
                    <i class="fas fa-comments" style="font-size:2rem;color:var(--primary);margin-bottom:10px;"></i>
                    <h3 style="font-size:2rem;margin-bottom:5px;"><?= count($publicFeedback) ?></h3>
                    <p style="color:var(--gray-600);">Reviews Shown</p>
                </div>
                <div class="card text-center card-hover">
                    <i class="fas fa-star" style="font-size:2rem;color:#f59e0b;margin-bottom:10px;"></i>
                    <h3 style="font-size:2rem;margin-bottom:5px;">
                        <?php 
                        $ratings = array_filter(array_column($publicFeedback, 'rating'));
                        echo count($ratings) > 0 ? round(array_sum($ratings) / count($ratings), 1) : 'N/A';
                        ?>
                    </h3>
                    <p style="color:var(--gray-600);">Average Rating</p>
                </div>
                <div class="card text-center card-hover">
                    <i class="fas fa-reply" style="font-size:2rem;color:var(--success);margin-bottom:10px;"></i>
                    <h3 style="font-size:2rem;margin-bottom:5px;">
                        <?= count(array_filter($publicFeedback, fn($f) => !empty($f['admin_response']))) ?>
                    </h3>
                    <p style="color:var(--gray-600);">Responses</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($publicFeedback)): ?>
            <div class="no-results">
                <i class="fas fa-comment-slash"></i>
                <h3>No public feedback yet</h3>
                <p>Be the first to share your experience!</p>
                <a href="feedback.php" class="btn btn-primary" style="margin-top:20px;"><i class="fas fa-plus"></i> Submit Feedback</a>
            </div>
        <?php else: ?>
            <?php foreach ($publicFeedback as $f): ?>
            <?php $initial = strtoupper(substr($f['name'] ?? $f['user_name'] ?? 'A', 0, 1)); ?>
            <div class="card card-hover" style="margin-bottom:25px;border-left:4px solid var(--primary);">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:15px;flex-wrap:wrap;gap:10px;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div style="width:45px;height:45px;background:linear-gradient(135deg,var(--primary),var(--primary-dark));border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:600;font-size:1.1rem;">
                            <?= $initial ?>
                        </div>
                        <div>
                            <h3 style="font-size:1.1rem;margin-bottom:2px;"><?= htmlspecialchars($f['name'] ?? $f['user_name'] ?? 'Anonymous') ?></h3>
                            <span style="color:var(--gray-400);font-size:0.85rem;"><i class="far fa-calendar-alt"></i> <?= date('F d, Y', strtotime($f['created_at'])) ?></span>
                        </div>
                    </div>
                    <span class="badge badge-primary">
                        <i class="fas fa-<?= $f['message_type'] === 'suggestion' ? 'lightbulb' : ($f['message_type'] === 'complaint' ? 'exclamation-circle' : 'comment') ?>"></i>
                        <?= ucfirst($f['message_type']) ?>
                    </span>
                </div>
                <?php if ($f['rating']): ?>
                    <div style="margin-bottom:15px;">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star" style="color:#f59e0b;<?= $i > $f['rating'] ? 'opacity:0.3;' : '' ?>"></i>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
                <p style="color:var(--gray-600);line-height:1.8;margin-bottom:15px;"><?= nl2br(htmlspecialchars($f['message'])) ?></p>
                <?php if ($f['admin_response']): ?>
                    <div style="background:linear-gradient(135deg,#dcfce7,#bbf7d0);padding:20px;border-radius:var(--radius);margin-top:20px;position:relative;">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                            <i class="fas fa-check-circle" style="color:#22c55e;"></i>
                            <strong style="color:#15803d;">Library Response</strong>
                        </div>
                        <p style="color:#166534;line-height:1.7;margin:0;"><?= nl2br(htmlspecialchars($f['admin_response'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="card text-center" style="background:linear-gradient(135deg,var(--dark),var(--primary-dark));color:white;border:none;">
            <h2 style="color:white;margin-bottom:15px;">Share Your Experience</h2>
            <p style="color:rgba(255,255,255,0.8);margin-bottom:25px;">Your feedback helps us improve our services for everyone.</p>
            <a href="feedback.php" class="btn btn-white btn-lg"><i class="fas fa-pen"></i> Submit Your Feedback</a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
