<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';
$db = Database::getInstance();

$message = '';
$message_type = 'success';

if (isset($_GET['cancel']) && isset($_SESSION['user_id'])) {
    $cancel_id = intval($_GET['cancel']);
    $reservation = $db->fetchOne("SELECT * FROM room_reservations WHERE id = ? AND user_id = ? AND status != 'cancelled'", [$cancel_id, $_SESSION['user_id']]);
    if ($reservation) {
        $db->update('room_reservations', ['status' => 'cancelled'], 'id = ?', [$cancel_id]);
        $message = 'Reservation cancelled successfully.';
        $message_type = 'success';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $room_id = intval($_POST['room_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $purpose = trim($_POST['purpose'] ?? '');
    
    if ($room_id && $date && $start_time && $end_time) {
        $existing = $db->fetchOne("SELECT id FROM room_reservations WHERE room_id = ? AND reservation_date = ? AND status != 'cancelled' AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))", 
            [$room_id, $date, $start_time, $start_time, $end_time, $end_time]);
        
        if ($existing) {
            $message = 'This time slot is already booked. Please choose another time.';
            $message_type = 'error';
        } else {
            $db->insert('room_reservations', [
                'room_id' => $room_id,
                'user_id' => $_SESSION['user_id'],
                'reservation_date' => $date,
                'start_time' => $start_time,
                'end_time' => $end_time,
                'purpose' => $purpose,
                'status' => 'pending'
            ]);
            $message = 'Your reservation request has been submitted! You will receive an email once approved.';
            $message_type = 'success';
        }
    }
}

$reserve_id = $_GET['reserve'] ?? null;
$rooms = $db->fetchAll("SELECT * FROM rooms WHERE status = 'active' ORDER BY name");
$user_reservations = [];
if (isset($_SESSION['user_id'])) {
    $user_reservations = $db->fetchAll("SELECT r.*, rm.name as room_name, rm.room_number 
        FROM room_reservations r 
        JOIN rooms rm ON r.room_id = rm.id 
        WHERE r.user_id = ? AND r.reservation_date >= CURDATE() AND r.status != 'cancelled'
        ORDER BY r.reservation_date ASC", [$_SESSION['user_id']]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Rooms - Oromia Science Cafe Library</title>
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
            --radius-lg: 20px;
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
        .section-header { text-align: center; margin-bottom: 50px; }
        .section-header h2 { font-size: 2.5rem; color: var(--gray-800); margin-bottom: 15px; }
        .section-header p { color: var(--text-muted); font-size: 1.1rem; }
        .text-gradient { background: linear-gradient(135deg, var(--primary), var(--accent)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }

        .rooms-grid { display: grid; gap: 40px; }
        .room-card { background: white; border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow); border: 1px solid var(--gray-200); transition: var(--transition); }
        .room-card:hover { box-shadow: 0 20px 50px rgba(0,0,0,0.1); }
        .room-header { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); padding: 32px; color: white; display: flex; align-items: center; gap: 20px; }
        .room-icon { width: 70px; height: 70px; background: rgba(255,255,255,0.2); border-radius: var(--radius); display: flex; align-items: center; justify-content: center; }
        .room-icon i { font-size: 2rem; }
        .room-header h3 { color: white; margin-bottom: 6px; font-size: 1.4rem; }
        .room-header p { color: rgba(255,255,255,0.85); margin: 0; }
        .room-body { padding: 32px; }
        .room-desc { color: var(--text-muted); line-height: 1.7; margin-bottom: 24px; }
        .room-features { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 24px; }
        .room-feature { display: flex; align-items: center; gap: 8px; padding: 10px 18px; background: var(--gray-100); border-radius: 20px; font-size: 0.9rem; color: var(--gray-600); }
        .room-feature i { color: var(--primary); }

        .reservation-form { background: var(--gray-100); padding: 28px; border-radius: var(--radius); margin-top: 24px; }
        .reservation-form h3 { margin-bottom: 20px; font-size: 1.2rem; color: var(--gray-800); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
        .form-group { margin-bottom: 0; }
        .form-group label { display: block; font-weight: 500; margin-bottom: 8px; color: var(--gray-600); }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 14px 16px; border: 2px solid var(--gray-200); border-radius: 10px; font-size: 0.95rem; transition: border-color 0.2s; background: white; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--primary); }

        .login-required { text-align: center; padding: 40px; background: var(--primary-light); border-radius: var(--radius); margin-top: 24px; border: 1px solid #fecaca; }
        .login-required i { font-size: 3rem; color: var(--primary); margin-bottom: 16px; }
        .login-required h3 { margin-bottom: 12px; }
        .login-required p { color: var(--text-muted); margin-bottom: 20px; }

        .policies-section { background: var(--gray-100); padding: 80px 0; margin-top: 60px; }
        .policies-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; }
        .policy-card { background: white; padding: 32px; border-radius: var(--radius); box-shadow: var(--shadow); border: 1px solid var(--gray-200); }
        .policy-card h4 { color: var(--primary); margin-bottom: 20px; font-size: 1.2rem; display: flex; align-items: center; gap: 10px; }
        .policy-card ul { padding-left: 0; list-style: none; }
        .policy-card li { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 14px; color: var(--gray-600); line-height: 1.6; }
        .policy-card li i { color: #10b981; margin-top: 4px; }

        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 24px; border-radius: 10px; font-weight: 600; font-size: 0.9rem; cursor: pointer; transition: var(--transition); border: none; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(220,38,38,0.4); color: white; }
        .btn-secondary { background: var(--gray-100); color: var(--gray-600); }
        .btn-secondary:hover { background: var(--gray-200); }

        .alert { padding: 16px 20px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #dcfce7; color: #10b981; border: 1px solid #bbf7d0; }
        .alert-error { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        
        .my-reservations { background: var(--primary-light); border: 1px solid #fecaca; border-radius: var(--radius); padding: 24px; margin-bottom: 30px; }
        .my-reservations h3 { color: var(--primary); margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .reservation-list { display: flex; flex-direction: column; gap: 12px; }
        .reservation-item { background: white; padding: 16px 20px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .reservation-info h4 { color: var(--gray-800); margin-bottom: 4px; }
        .reservation-info p { color: var(--text-muted); font-size: 0.9rem; }
        .reservation-status { display: flex; align-items: center; gap: 10px; }
        .status-badge { padding: 6px 14px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-approved { background: #dcfce7; color: #10b981; }
        .cancel-btn { padding: 8px 16px; background: var(--gray-100); color: var(--gray-600); border-radius: 8px; font-size: 0.85rem; }
        .cancel-btn:hover { background: #fee2e2; color: #dc2626; }
        
        .time-slots { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 8px; margin-top: 12px; }
        .time-slot { padding: 8px; text-align: center; background: var(--gray-100); border-radius: 8px; font-size: 0.85rem; cursor: pointer; transition: var(--transition); }
        .time-slot:hover { background: var(--primary-light); color: var(--primary); }
        .time-slot.unavailable { background: #fecaca; color: #dc2626; cursor: not-allowed; opacity: 0.6; }
        .time-slot.selected { background: var(--primary); color: white; }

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
                <li><a href="events.php"><i class="fas fa-calendar-alt me-2"></i> Events</a></li>
                <li><a href="rooms.php" class="active"><i class="fas fa-door-open me-2"></i> Study Rooms</a></li>
                <li><a href="login.php" class="login-btn"><i class="fas fa-user-circle me-2"></i> Login</a></li>
            </ul>
        </nav>
    </header>

    <section class="page-hero">
        <div class="container">
            <h1><i class="fas fa-door-open"></i> Study Rooms</h1>
            <p>Book individual or group study rooms with modern technology and amenities</p>
        </div>
    </section>

    <div class="main-content">
        <div class="container">
            <?php if (isset($_SESSION['user_id']) && !empty($user_reservations)): ?>
            <div class="my-reservations scroll-animate">
                <h3><i class="fas fa-calendar-check"></i> My Reservations</h3>
                <div class="reservation-list">
                    <?php foreach ($user_reservations as $res): ?>
                    <div class="reservation-item">
                        <div class="reservation-info">
                            <h4><?= htmlspecialchars($res['room_name']) ?></h4>
                            <p><i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($res['reservation_date'])) ?> | 
                               <i class="fas fa-clock"></i> <?= date('g:i A', strtotime($res['start_time'])) ?> - <?= date('g:i A', strtotime($res['end_time'])) ?>
                            </p>
                        </div>
                        <div class="reservation-status">
                            <span class="status-badge <?= $res['status'] === 'approved' ? 'status-approved' : 'status-pending' ?>">
                                <?= ucfirst($res['status']) ?>
                            </span>
                            <a href="rooms.php?cancel=<?= $res['id'] ?>" class="cancel-btn" onclick="return confirm('Cancel this reservation?')">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($message): ?>
            <div class="alert <?= $message_type === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 24px;">
                <i class="fas fa-<?= $message_type === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
            <?php endif; ?>
            
            <div class="section-header scroll-animate">
                <h2>Our Study <span class="text-gradient">Spaces</span></h2>
                <p>Our library offers a variety of study rooms to accommodate different needs</p>
            </div>
        
            <div class="rooms-grid">
                <?php foreach ($rooms as $room): ?>
                <div class="room-card scroll-animate" id="room-<?= $room['id'] ?>">
                    <div class="room-header">
                        <div class="room-icon">
                            <i class="fas fa-door-open"></i>
                        </div>
                        <div>
                            <h3><?= htmlspecialchars($room['name']) ?></h3>
                            <p><?= htmlspecialchars($room['room_number'] ?? '') ?><?= isset($room['floor']) ? ' - Floor ' . htmlspecialchars($room['floor']) : '' ?></p>
                        </div>
                    </div>
                    <div class="room-body">
                        <p class="room-desc"><?= htmlspecialchars($room['description'] ?? '') ?></p>
                        
                        <div class="room-features">
                            <span class="room-feature"><i class="fas fa-users"></i> Capacity: <?= $room['capacity'] ?> people</span>
                            <span class="room-feature"><i class="fas fa-chalkboard"></i> Whiteboard</span>
                            <span class="room-feature"><i class="fas fa-plug"></i> Power outlets</span>
                            <span class="room-feature"><i class="fas fa-wifi"></i> Free Wi-Fi</span>
                            <span class="room-feature"><i class="fas fa-tv"></i> Display screen</span>
                        </div>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="reservation-form">
                            <h3><i class="fas fa-calendar-check"></i> Reserve This Room</h3>
                            <?php if ($message && $reserve_id == $room['id']): ?>
                                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
                            <?php endif; ?>
                            <form method="POST">
                                <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Date</label>
                                        <input type="date" name="date" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+2 weeks')) ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Start Time</label>
                                        <input type="time" name="start_time" required>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>End Time</label>
                                        <input type="time" name="end_time" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Purpose</label>
                                        <input type="text" name="purpose" placeholder="Study group, meeting, etc.">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Submit Reservation</button>
                            </form>
                        </div>
                        <?php else: ?>
                        <div class="login-required">
                            <i class="fas fa-lock"></i>
                            <h3>Login Required</h3>
                            <p>To reserve a room, please login or sign up as a member.</p>
                            <a href="login.php" class="btn btn-primary">Login</a>
                            <a href="register.php" class="btn btn-secondary" style="margin-left: 12px;">Sign Up</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <section class="policies-section">
        <div class="container">
            <div class="section-header scroll-animate">
                <h2>Room <span class="text-gradient">Policies</span></h2>
                <p>Guidelines for using our study rooms</p>
            </div>
            
            <div class="policies-grid">
                <div class="policy-card scroll-animate">
                    <h4><i class="fas fa-calendar-alt"></i> Reservation Rules</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Rooms can be reserved up to 2 weeks in advance</li>
                        <li><i class="fas fa-check"></i> Maximum reservation duration is 4 hours per day</li>
                        <li><i class="fas fa-check"></i> Members can make up to 3 reservations per week</li>
                        <li><i class="fas fa-check"></i> Cancellations must be made at least 2 hours in advance</li>
                    </ul>
                </div>
                <div class="policy-card scroll-animate">
                    <h4><i class="fas fa-info-circle"></i> Room Usage Guidelines</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Maintain a quiet environment suitable for studying</li>
                        <li><i class="fas fa-check"></i> No food allowed, only covered beverages permitted</li>
                        <li><i class="fas fa-check"></i> Leave the room clean and organized for the next user</li>
                        <li><i class="fas fa-check"></i> Report any issues or damages to the library staff</li>
                    </ul>
                </div>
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
</body>
</html>
