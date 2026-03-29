<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';
$db = Database::getInstance();

$filter = $_GET['filter'] ?? 'upcoming';
$month = $_GET['month'] ?? date('n');
$year = $_GET['year'] ?? date('Y');

$where = "WHERE 1=1";
$params = [];

if ($filter === 'upcoming') {
    $where .= " AND event_date >= CURDATE()";
} elseif ($filter === 'past') {
    $where .= " AND event_date < CURDATE()";
}
if ($month && $month !== 'all') {
    $where .= " AND MONTH(event_date) = ? AND YEAR(event_date) = ?";
    $params[] = intval($month);
    $params[] = intval($year ?: date('Y'));
}

$events = $db->fetchAll("SELECT e.*, 
    (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id) as reg_count 
    FROM events e {$where} ORDER BY e.event_date ASC", $params);

$user_registrations = [];
if (isset($_SESSION['user_id'])) {
    $user_regs = $db->fetchAll("SELECT event_id FROM event_registrations WHERE user_id = ?", [$_SESSION['user_id']]);
    $user_registrations = array_column($user_regs, 'event_id');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $event_id = intval($_POST['event_id'] ?? 0);
    if (isset($_POST['unregister'])) {
        $db->query("DELETE FROM event_registrations WHERE event_id = ? AND user_id = ?", [$event_id, $_SESSION['user_id']]);
        $success = 'Registration cancelled successfully!';
    } else {
        $existing = $db->fetchOne("SELECT id FROM event_registrations WHERE event_id = ? AND user_id = ?", [$event_id, $_SESSION['user_id']]);
        if (!$existing) {
            $db->insert('event_registrations', ['event_id' => $event_id, 'user_id' => $_SESSION['user_id']]);
            $success = 'Successfully registered for this event!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events - Oromia Science Cafe Library</title>
    <link rel="icon" href="https://library.abrehot.org.et/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=5">
    <link rel="stylesheet" href="assets/css/enhancements.css?v=5">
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
            --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--white); color: var(--gray-800); line-height: 1.6; }
        h1, h2, h3 { font-family: 'Lora', serif; font-weight: 700; }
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
        @media (max-width: 1024px) { .mobile-menu-btn { display: block; } .nav-links { display: none; position: fixed; top: 70px; left: 0; right: 0; background: white; flex-direction: column; padding: 20px; box-shadow: var(--shadow); } .nav-links.active { display: flex; } .nav-links li { width: 100%; } .nav-links a { padding: 15px 20px; } }

        .page-hero { background: linear-gradient(135deg, var(--dark) 0%, #374151 100%); padding: 140px 0 80px; text-align: center; position: relative; overflow: hidden; }
        .page-hero::before { content: ''; position: absolute; inset: 0; background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
        .page-hero h1 { color: white !important; font-size: 2.8rem; margin-bottom: 16px; position: relative; }
        .page-hero p { color: rgba(255,255,255,0.85) !important; font-size: 1.15rem; position: relative; }

        .main-content { padding: 60px 0; }
        .container { max-width: 1400px; margin: 0 auto; padding: 0 24px; }

        .events-filters { display: flex; gap: 16px; margin-bottom: 40px; flex-wrap: wrap; align-items: center; }
        .filter-tabs { display: flex; gap: 8px; background: var(--gray-100); padding: 6px; border-radius: 12px; }
        .filter-tabs a { padding: 12px 24px; border-radius: 8px; font-weight: 500; color: var(--gray-600); transition: var(--transition); }
        .filter-tabs a:hover { color: var(--primary); background: white; }
        .filter-tabs a.active { background: white; color: var(--primary); box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .month-filter select { padding: 12px 40px 12px 16px; border: 2px solid var(--gray-200); border-radius: 10px; font-size: 0.95rem; background: white; color: var(--gray-600); cursor: pointer; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 16 16'%3E%3Cpath fill='%2364748b' d='M4 6l4 4 4-4H4z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; }

        .events-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 24px; }
        .event-card { background: white; border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); border: 1px solid var(--gray-200); display: flex; transition: var(--transition); }
        .event-card:hover { transform: translateY(-5px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
        .event-date { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; padding: 28px 24px; text-align: center; min-width: 110px; display: flex; flex-direction: column; justify-content: center; }
        .event-date .day { font-size: 2.8rem; font-weight: 700; line-height: 1; }
        .event-date .month { text-transform: uppercase; font-size: 0.95rem; font-weight: 600; opacity: 0.9; }
        .event-details { padding: 24px; flex: 1; }
        .event-details h3 { font-size: 1.2rem; color: var(--gray-800); margin-bottom: 10px; }
        .event-details p { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 15px; line-height: 1.6; }
        .event-meta { display: flex; gap: 20px; font-size: 0.85rem; color: var(--gray-400); margin-bottom: 18px; flex-wrap: wrap; }
        .event-meta span { display: flex; align-items: center; gap: 6px; }
        .event-meta i { color: var(--primary); }

        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 20px; border-radius: 10px; font-weight: 600; font-size: 0.9rem; cursor: pointer; transition: var(--transition); border: none; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(220,38,38,0.4); color: white; }

        .alert { padding: 16px 20px; border-radius: 12px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #dcfce7; color: #10b981; border: 1px solid #bbf7d0; }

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
        footer a:hover { color: var(--primary); }
        .footer-bottom { max-width: 1400px; margin: 50px auto 0; padding-top: 25px; border-top: 1px solid rgba(255,255,255,0.1); text-align: center; color: var(--gray-400); }

        .scroll-animate { opacity: 0; transform: translateY(30px); transition: all 0.6s ease; }
        .scroll-animate.visible { opacity: 1; transform: translateY(0); }

        @media (max-width: 768px) {
            .event-card { flex-direction: column; }
            .event-date { flex-direction: row; gap: 12px; padding: 16px 20px; min-width: auto; }
            .event-date .day { font-size: 1.8rem; }
            .filter-tabs { width: 100%; flex-direction: column; }
            .filter-tabs a { text-align: center; }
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
            <button class="mobile-menu-btn" onclick="document.querySelector('.nav-links').classList.toggle('active')">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="nav-links">
                <li><a href="index.php"><i class="fas fa-home me-2"></i> Home</a></li>
                <li><a href="opac.php"><i class="fas fa-book me-2"></i> Catalog</a></li>
                <li><a href="eresources.php"><i class="fas fa-database me-2"></i> E-Resources</a></li>
                <li><a href="events.php" class="active"><i class="fas fa-calendar-alt me-2"></i> Events</a></li>
                <li><a href="rooms.php"><i class="fas fa-door-open me-2"></i> Study Rooms</a></li>
                <li><a href="login.php" class="login-btn"><i class="fas fa-user-circle me-2"></i> Login</a></li>
            </ul>
        </nav>
    </header>

    <section class="page-hero">
        <div class="container">
            <h1><i class="fas fa-calendar-alt"></i> Events & Workshops</h1>
            <p>Join our workshops, book clubs, and community programs throughout the year</p>
        </div>
    </section>

    <div class="main-content">
        <div class="container">
            <div class="events-filters scroll-animate">
                <div class="filter-tabs">
                    <a href="?filter=upcoming" class="<?php echo $filter === 'upcoming' ? 'active' : ''; ?>">Upcoming Events</a>
                    <a href="?filter=past" class="<?php echo $filter === 'past' ? 'active' : ''; ?>">Past Events</a>
                </div>
                <div class="month-filter">
                    <select onchange="location.href='?filter=<?php echo $filter; ?>&month='+this.value">
                        <option value="all">All Months</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>><?php echo date('F', mktime(0,0,0,$m)); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if (empty($events)): ?>
                <div class="empty-state" style="text-align: center; padding: 80px 24px; background: white; border-radius: 16px;">
                    <i class="fas fa-calendar-times" style="font-size: 5rem; color: var(--gray-200); margin-bottom: 24px;"></i>
                    <h3>No Events Found</h3>
                    <p style="color: var(--text-muted);">We don't have any events matching your criteria. Please check back later.</p>
                </div>
            <?php else: ?>
                <div class="events-grid">
                    <?php foreach ($events as $event): 
                        $date = new DateTime($event['event_date']);
                        $is_registered = in_array($event['id'], $user_registrations);
                        $is_full = $event['max_participants'] && $event['reg_count'] >= $event['max_participants'];
                    ?>
                    <div class="event-card scroll-animate">
                        <div class="event-date">
                            <span class="day"><?php echo $date->format('d'); ?></span>
                            <span class="month"><?php echo $date->format('M'); ?></span>
                        </div>
                        <div class="event-details">
                            <h3><?php echo htmlspecialchars($event['title']); ?></h3>
                            <div class="event-meta">
                                <?php if ($event['start_time']): ?>
                                <span><i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($event['start_time'])); ?></span>
                                <?php endif; ?>
                                <?php if ($event['location']): ?>
                                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['location']); ?></span>
                                <?php endif; ?>
                                <span><i class="fas fa-users"></i> <?php echo $event['reg_count']; ?><?php if ($event['max_participants']): ?>/<?php echo $event['max_participants']; ?><?php endif; ?> registered</span>
                            </div>
                            <p><?php echo htmlspecialchars(substr($event['description'] ?? '', 0, 150)); ?>...</p>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <?php if ($is_registered): ?>
                                <div style="display: flex; gap: 10px; align-items: center;">
                                    <span style="background: #dcfce7; color: #10b981; padding: 10px 20px; border-radius: 10px; font-weight: 600;">
                                        <i class="fas fa-check-circle"></i> Registered
                                    </span>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                        <input type="hidden" name="unregister" value="1">
                                        <button type="submit" class="btn" style="background: #fef2f2; color: #dc2626;">Cancel Registration</button>
                                    </form>
                                </div>
                                <?php elseif ($is_full): ?>
                                <span style="background: #fef2f2; color: #dc2626; padding: 10px 20px; border-radius: 10px; font-weight: 600;">
                                    <i class="fas fa-ban"></i> Event Full
                                </span>
                                <?php else: ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                    <button type="submit" class="btn btn-primary">Register for Event</button>
                                </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-primary">Login to Register</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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
            <p>&copy; <?php echo date('Y'); ?> OSTSC Library. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="assets/js/enhancements.js"></script>
</body>
</html>
