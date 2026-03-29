<?php
/**
 * OSTSC Library - Reading History & Challenges Page
 */

require_once 'config/config.php';
require_once 'config/session.php';
requireLogin();
require_once 'config/database.php';
require_once 'includes/ReadingTracker.php';
require_once 'includes/LibraryEnhancer.php';

$db = Database::getInstance();
$tracker = new ReadingTracker();
$enhancer = new LibraryEnhancer();
$userId = $_SESSION['user_id'];

$activeTab = $_GET['tab'] ?? 'history';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$stats = $tracker->getUserStats($userId);
$badges = $tracker->getUserBadges($userId);
$challenges = $tracker->getActiveChallenges($userId);
$streak = $tracker->getReadingStreak($userId);
$history = $tracker->getHistory($userId, $perPage, $offset);

$allChallenges = $db->fetchAll("SELECT * FROM reading_challenges WHERE is_active = 1 AND end_date >= CURDATE() ORDER BY end_date");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reading - OSTSC Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root { --primary: #dc2626; --primary-dark: #991b1b; --primary-light: #fef2f2; --accent: #f59e0b; --dark: #1f2937; --white: #ffffff; --gray-100: #f3f4f6; --gray-200: #e5e7eb; --gray-400: #9ca3af; --gray-600: #4b5563; --shadow: 0 4px 20px rgba(0,0,0,0.08); --radius: 16px; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--gray-100); color: var(--gray-800); }
        h1, h2, h3 { font-family: 'Lora', serif; font-weight: 700; }
        a { color: var(--primary); text-decoration: none; }
        
        header { background: white; padding: 15px 0; box-shadow: var(--shadow); position: sticky; top: 0; z-index: 100; }
        .header-inner { max-width: 1200px; margin: 0 auto; padding: 0 24px; display: flex; justify-content: space-between; align-items: center; }
        .logo { display: flex; align-items: center; gap: 10px; font-family: 'Lora', serif; font-size: 1.3rem; font-weight: 700; }
        .logo span { color: var(--primary); }
        
        .container { max-width: 1200px; margin: 40px auto; padding: 0 24px; }
        
        .page-header { margin-bottom: 30px; }
        .page-header h1 { font-size: 2rem; margin-bottom: 8px; }
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 24px; border-radius: var(--radius); text-align: center; box-shadow: var(--shadow); }
        .stat-card i { font-size: 2rem; color: var(--primary); margin-bottom: 12px; }
        .stat-card .number { font-size: 2.5rem; font-weight: 700; color: var(--dark); }
        .stat-card .label { color: var(--gray-600); font-size: 0.9rem; }
        
        /* Tabs */
        .tabs { display: flex; gap: 8px; margin-bottom: 30px; background: white; padding: 8px; border-radius: var(--radius); box-shadow: var(--shadow); }
        .tab { padding: 12px 24px; border-radius: 10px; font-weight: 600; color: var(--gray-600); cursor: pointer; border: none; background: transparent; font-size: 0.95rem; transition: all 0.3s; }
        .tab:hover { background: var(--gray-100); color: var(--primary); }
        .tab.active { background: var(--primary); color: white; }
        
        /* History */
        .history-list { background: white; border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); }
        .history-item { display: flex; gap: 20px; padding: 20px; border-bottom: 1px solid var(--gray-200); transition: all 0.3s; }
        .history-item:hover { background: var(--gray-100); }
        .history-item:last-child { border-bottom: none; }
        .history-cover { width: 80px; height: 110px; border-radius: 8px; background: var(--gray-200); display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0; }
        .history-cover img { width: 100%; height: 100%; object-fit: cover; }
        .history-cover i { font-size: 2rem; color: var(--gray-400); }
        .history-info { flex: 1; }
        .history-info h3 { font-size: 1.1rem; margin-bottom: 4px; }
        .history-info h3 a { color: var(--dark); }
        .history-info h3 a:hover { color: var(--primary); }
        .history-meta { display: flex; gap: 20px; color: var(--gray-600); font-size: 0.9rem; margin-bottom: 8px; }
        .history-meta span { display: flex; align-items: center; gap: 6px; }
        .history-rating { color: var(--accent); }
        
        /* Badges */
        .badges-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; }
        .badge-card { background: white; padding: 24px; border-radius: var(--radius); text-align: center; box-shadow: var(--shadow); transition: all 0.3s; }
        .badge-card:hover { transform: translateY(-4px); }
        .badge-icon { width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-size: 2rem; }
        .badge-icon.bronze { background: linear-gradient(135deg, #cd7f32, #b87333); color: white; }
        .badge-icon.silver { background: linear-gradient(135deg, #c0c0c0, #a8a8a8); color: white; }
        .badge-icon.gold { background: linear-gradient(135deg, #ffd700, #daa520); color: white; }
        .badge-icon.platinum { background: linear-gradient(135deg, #8b008b, #4b0082); color: white; }
        .badge-card h3 { font-size: 1rem; margin-bottom: 4px; color: var(--dark); }
        .badge-card p { font-size: 0.85rem; color: var(--gray-600); margin-bottom: 8px; }
        .badge-date { font-size: 0.8rem; color: var(--gray-400); }
        
        /* Challenges */
        .challenges-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 24px; }
        .challenge-card { background: white; border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); }
        .challenge-header { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; padding: 24px; }
        .challenge-header h3 { font-size: 1.2rem; margin-bottom: 4px; }
        .challenge-header p { opacity: 0.9; font-size: 0.9rem; }
        .challenge-body { padding: 24px; }
        .progress-bar { height: 12px; background: var(--gray-200); border-radius: 6px; overflow: hidden; margin: 16px 0; }
        .progress-fill { height: 100%; background: linear-gradient(90deg, var(--primary), var(--accent)); border-radius: 6px; transition: width 0.5s ease; }
        .challenge-stats { display: flex; justify-content: space-between; color: var(--gray-600); font-size: 0.9rem; margin-bottom: 16px; }
        .challenge-actions { display: flex; gap: 12px; }
        
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; border: none; cursor: pointer; transition: all 0.3s; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-secondary { background: var(--gray-200); color: var(--gray-600); }
        .btn-secondary:hover { background: var(--gray-300); }
        
        .join-card { border: 2px dashed var(--gray-300); background: var(--gray-100); }
        .join-card .challenge-header { background: var(--gray-600); }
        
        .empty-state { text-align: center; padding: 60px 24px; background: white; border-radius: var(--radius); }
        .empty-state i { font-size: 4rem; color: var(--gray-300); margin-bottom: 16px; }
        .empty-state h3 { color: var(--gray-600); margin-bottom: 8px; }
        .empty-state p { color: var(--gray-400); }
        
        footer { background: var(--dark); color: white; text-align: center; padding: 40px 24px; margin-top: 60px; }
        footer p { color: rgba(255,255,255,0.6); }
    </style>
</head>
<body>
    <header>
        <div class="header-inner">
            <a href="index.php" class="logo">
                <img src="assets/images/logo.jpg" alt="" style="height:40px;border-radius:8px;">
                OSTSC <span>Library</span>
            </a>
            <div style="display:flex;gap:12px;">
                <a href="my-account.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Account</a>
                <a href="logout.php" class="btn btn-secondary"><i class="fas fa-sign-out"></i> Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-book-reader" style="color:var(--primary);margin-right:12px;"></i>My Reading</h1>
            <p style="color:var(--gray-600);">Track your reading journey, earn badges, and join challenges!</p>
        </div>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-book"></i>
                <div class="number"><?php echo number_format($stats['total_borrowed']); ?></div>
                <div class="label">Books Borrowed</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle"></i>
                <div class="number"><?php echo number_format($stats['total_returned']); ?></div>
                <div class="label">Books Returned</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-pen"></i>
                <div class="number"><?php echo number_format($stats['reviews_written']); ?></div>
                <div class="label">Reviews Written</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-medal"></i>
                <div class="number"><?php echo number_format($stats['badges_earned']); ?></div>
                <div class="label">Badges Earned</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-fire" style="color:#f59e0b;"></i>
                <div class="number"><?php echo number_format($streak); ?></div>
                <div class="label">Day Streak</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-calendar"></i>
                <div class="number"><?php echo number_format($stats['this_year']); ?></div>
                <div class="label">This Year</div>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="tabs">
            <button class="tab <?php echo $activeTab === 'history' ? 'active' : ''; ?>" onclick="location.href='?tab=history'">
                <i class="fas fa-history"></i> History
            </button>
            <button class="tab <?php echo $activeTab === 'badges' ? 'active' : ''; ?>" onclick="location.href='?tab=badges'">
                <i class="fas fa-medal"></i> Badges
            </button>
            <button class="tab <?php echo $activeTab === 'challenges' ? 'active' : ''; ?>" onclick="location.href='?tab=challenges'">
                <i class="fas fa-trophy"></i> Challenges
            </button>
        </div>
        
        <?php if ($activeTab === 'history'): ?>
        <div class="history-list">
            <?php if (empty($history)): ?>
            <div class="empty-state">
                <i class="fas fa-book-open"></i>
                <h3>No Reading History Yet</h3>
                <p>Start borrowing books to track your reading journey!</p>
                <a href="opac.php" class="btn btn-primary" style="margin-top:16px;"><i class="fas fa-search"></i> Browse Books</a>
            </div>
            <?php else: foreach ($history as $item): ?>
            <div class="history-item">
                <div class="history-cover">
                    <?php if (!empty($item['cover_image'])): ?>
                    <img src="<?php echo htmlspecialchars($item['cover_image']); ?>" alt="">
                    <?php else: ?>
                    <i class="fas fa-book"></i>
                    <?php endif; ?>
                </div>
                <div class="history-info">
                    <h3><a href="opac-detail.php?id=<?php echo $item['book_id']; ?>"><?php echo htmlspecialchars($item['title']); ?></a></h3>
                    <div class="history-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($item['author'] ?? 'Unknown'); ?></span>
                        <span><i class="fas fa-calendar"></i> Borrowed: <?php echo date('M d, Y', strtotime($item['borrowed_at'])); ?></span>
                        <?php if ($item['returned_at']): ?>
                        <span><i class="fas fa-undo"></i> Returned: <?php echo date('M d, Y', strtotime($item['returned_at'])); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($item['user_rating']): ?>
                    <div class="history-rating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star <?php echo $i <= $item['user_rating'] ? '' : 'empty'; ?>" style="color:#f59e0b;"></i>
                        <?php endfor; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
        <?php elseif ($activeTab === 'badges'): ?>
        <?php if (empty($badges)): ?>
        <div class="empty-state">
            <i class="fas fa-medal"></i>
            <h3>No Badges Yet</h3>
            <p>Keep reading and writing reviews to earn badges!</p>
        </div>
        <?php else: ?>
        <div class="badges-grid">
            <?php foreach ($badges as $badge): ?>
            <div class="badge-card">
                <div class="badge-icon <?php echo $badge['tier']; ?>">
                    <i class="fas <?php echo $badge['icon']; ?>"></i>
                </div>
                <h3><?php echo htmlspecialchars($badge['name']); ?></h3>
                <p><?php echo htmlspecialchars($badge['description']); ?></p>
                <div class="badge-date">
                    <i class="fas fa-calendar"></i> Earned <?php echo date('M d, Y', strtotime($badge['earned_at'])); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <?php elseif ($activeTab === 'challenges'): ?>
        <div class="challenges-grid">
            <!-- Active Challenges -->
            <?php if (!empty($challenges)): foreach ($challenges as $ch): ?>
            <div class="challenge-card">
                <div class="challenge-header">
                    <h3><i class="fas fa-trophy" style="margin-right:8px;"></i><?php echo htmlspecialchars($ch['title']); ?></h3>
                    <p><?php echo htmlspecialchars($ch['description']); ?></p>
                </div>
                <div class="challenge-body">
                    <div class="challenge-stats">
                        <span><?php echo $ch['books_completed']; ?> / <?php echo $ch['target_books']; ?> books</span>
                        <span><?php echo $ch['progress']; ?>%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width:<?php echo min(100, $ch['progress']); ?>%;"></div>
                    </div>
                    <p style="font-size:0.85rem;color:var(--gray-600);margin-bottom:16px;">
                        Ends: <?php echo date('M d, Y', strtotime($ch['end_date'])); ?>
                    </p>
                    <?php if ($ch['completed_at']): ?>
                    <span class="btn" style="background:#10b981;color:white;"><i class="fas fa-check-circle"></i> Completed!</span>
                    <?php else: ?>
                    <a href="opac.php" class="btn btn-primary"><i class="fas fa-book"></i> Continue Reading</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; endif; ?>
            
            <!-- Available Challenges to Join -->
            <?php 
            $joinedIds = array_column($challenges, 'id');
            foreach ($allChallenges as $ch): 
                if (in_array($ch['id'], $joinedIds)) continue;
            ?>
            <div class="challenge-card join-card">
                <div class="challenge-header" style="background:var(--gray-500);">
                    <h3><i class="fas fa-plus-circle" style="margin-right:8px;"></i><?php echo htmlspecialchars($ch['title']); ?></h3>
                    <p><?php echo htmlspecialchars($ch['description']); ?></p>
                </div>
                <div class="challenge-body">
                    <p style="margin-bottom:16px;">
                        <strong>Goal:</strong> Read <?php echo $ch['target_books']; ?> books<br>
                        <strong>Ends:</strong> <?php echo date('M d, Y', strtotime($ch['end_date'])); ?>
                    </p>
                    <?php 
                    $user = $db->fetchOne("SELECT reading_history_enabled FROM users WHERE id = ?", [$userId]);
                    $canJoin = $user && $user['reading_history_enabled'];
                    ?>
                    <?php if ($canJoin): ?>
                    <form method="POST" action="join-challenge.php">
                        <input type="hidden" name="challenge_id" value="<?php echo $ch['id']; ?>">
                        <button type="submit" class="btn btn-primary" style="width:100%;">
                            <i class="fas fa-plus"></i> Join Challenge
                        </button>
                    </form>
                    <?php else: ?>
                    <p style="color:var(--gray-400);font-size:0.85rem;">
                        <i class="fas fa-info-circle"></i> Enable reading history in settings to join
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($allChallenges)): ?>
            <div class="empty-state" style="grid-column:1/-1;">
                <i class="fas fa-calendar-alt"></i>
                <h3>No Active Challenges</h3>
                <p>Check back soon for new reading challenges!</p>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> OSTSC Library. All Rights Reserved.</p>
    </footer>
</body>
</html>
