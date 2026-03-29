<?php
if (!isset($page_title)) $page_title = 'Admin';
require_once '../config/config.php';
require_once '../config/session.php';
requireAdmin();
require_once '../config/database.php';
$db = Database::getInstance();

$admin_stats = [];
$admin_stats['books'] = $db->fetchOne("SELECT COUNT(*) as count FROM books")['count'];
$admin_stats['members'] = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'member'")['count'];
$admin_stats['active_loans'] = $db->fetchOne("SELECT COUNT(*) as count FROM loans WHERE status = 'active'")['count'];
$admin_stats['overdue'] = $db->fetchOne("SELECT COUNT(*) as count FROM loans WHERE status = 'overdue'")['count'];
$admin_stats['pending_reservations'] = $db->fetchOne("SELECT COUNT(*) as count FROM room_reservations WHERE status = 'pending'")['count'];
$admin_stats['pending_feedback'] = $db->fetchOne("SELECT COUNT(*) as count FROM feedback WHERE status = 'pending'")['count'];
$admin_stats['new_messages'] = $db->fetchOne("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'")['count'];
$admin_stats['reservations_today'] = $db->fetchOne("SELECT COUNT(*) as count FROM room_reservations WHERE reservation_date = CURDATE()")['count'];

// Get unread notifications for admin
$admin_stats['unread_notifications'] = $db->fetchOne("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0", [$_SESSION['user_id']])['count'];
$recent_notifications = $db->fetchAll("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5", [$_SESSION['user_id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Oromia Science Cafe Library Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --primary-light: #fef2f2;
            --accent: #f59e0b;
            --dark: #1f2937;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --white: #ffffff;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-400: #9ca3af;
            --gray-600: #4b5563;
            --gray-800: #1f2937;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.08);
            --shadow-md: 0 4px 20px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 40px rgba(0,0,0,0.15);
            --radius: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
            --transition: all 0.3s ease;
        }
        body { background: var(--gray-100); font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .admin-layout { display: flex; min-height: 100vh; }
        .admin-sidebar {
            width: 270px;
            background: linear-gradient(180deg, var(--dark) 0%, var(--primary-dark) 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
        }
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
            background: rgba(0,0,0,0.1);
        }
        .sidebar-header .logo { display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 8px; }
        .sidebar-header img { width: 45px; height: 45px; border-radius: 12px; }
        .sidebar-header .logo-text { font-family: 'Lora', serif; font-size: 1.3rem; font-weight: bold; color: white; }
        .sidebar-header .logo-text span { color: var(--primary); }
        .sidebar-header .subtitle { font-size: 0.75rem; color: rgba(255,255,255,0.6); }
        .admin-nav { padding: 15px 0; }
        .nav-section { margin-bottom: 5px; }
        .nav-section-title {
            padding: 10px 20px 5px;
            font-size: 0.65rem;
            text-transform: uppercase;
            color: rgba(255,255,255,0.4);
            letter-spacing: 1.5px;
        }
        .nav-item { margin: 2px 10px; }
        .nav-item a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: rgba(255,255,255,0.75);
            border-radius: var(--radius);
            transition: var(--transition);
            text-decoration: none;
            font-size: 0.9rem;
            position: relative;
        }
        .nav-item a:hover { background: rgba(255, 255, 255, 0.15); color: white; }
        .nav-item a.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);
        }
        .nav-item a i { width: 20px; text-align: center; font-size: 1rem; }
        .nav-badge {
            background: var(--warning);
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            margin-left: auto;
            font-weight: 600;
        }
        .admin-content {
            flex: 1;
            margin-left: 270px;
            padding: 25px;
            min-height: 100vh;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px 25px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border-left: 4px solid var(--primary);
        }
        .admin-header h1 { color: var(--gray-800); font-family: 'Lora', serif; font-size: 1.5rem; margin: 0; }
        .admin-header .breadcrumb { color: var(--gray-600); font-size: 0.85rem; }
        .header-actions { display: flex; gap: 10px; align-items: center; position: relative; }
        
        .notification-bell { position: relative; cursor: pointer; padding: 12px; border-radius: 50%; transition: var(--transition); }
        .notification-bell:hover { background: var(--gray-100); }
        .notification-bell i { font-size: 1.3rem; color: var(--gray-600); }
        .notification-bell .badge {
            position: absolute; top: 5px; right: 5px;
            background: var(--danger); color: white;
            font-size: 0.65rem; font-weight: 700;
            min-width: 18px; height: 18px;
            border-radius: 50%; display: flex;
            align-items: center; justify-content: center;
            padding: 0 5px;
        }
        .notification-panel {
            position: absolute; top: 100%; right: 0;
            width: 360px; max-height: 450px;
            background: white; border-radius: var(--radius-lg);
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            z-index: 1000; display: none;
            overflow: hidden;
        }
        .notification-panel.active { display: block; }
        .notification-panel-header {
            padding: 15px 20px; border-bottom: 1px solid var(--gray-200);
            display: flex; justify-content: space-between; align-items: center;
        }
        .notification-panel-header h4 { margin: 0; color: var(--gray-800); font-size: 0.95rem; }
        .notification-list { max-height: 350px; overflow-y: auto; }
        .notification-item {
            padding: 15px 20px; border-bottom: 1px solid var(--gray-100);
            display: flex; gap: 12px; align-items: flex-start;
            transition: var(--transition); text-decoration: none; color: inherit;
        }
        .notification-item:hover { background: var(--gray-100); }
        .notification-item.unread { background: #fef2f2; }
        .notification-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1rem; }
        .notification-icon.info { background: #dbeafe; color: #2563eb; }
        .notification-icon.warning { background: #fef3c7; color: #d97706; }
        .notification-icon.danger { background: #fee2e2; color: var(--primary); }
        .notification-icon.success { background: #d1fae5; color: #059669; }
        .notification-icon.system { background: #e0e7ff; color: #4338ca; }
        .notification-content { flex: 1; min-width: 0; }
        .notification-content h5 { margin: 0 0 4px; font-size: 0.85rem; color: var(--gray-800); }
        .notification-content p { margin: 0; font-size: 0.8rem; color: var(--gray-600); line-height: 1.4; }
        .notification-content .time { font-size: 0.7rem; color: var(--gray-400); margin-top: 4px; }
        .notification-panel-footer { padding: 12px 20px; border-top: 1px solid var(--gray-200); text-align: center; }
        .notification-panel-footer a { color: var(--primary); font-size: 0.85rem; font-weight: 600; text-decoration: none; }
        .notification-panel-footer a:hover { text-decoration: underline; }
        .mark-all-read { font-size: 0.75rem; color: var(--primary); cursor: pointer; }
        .mark-all-read:hover { text-decoration: underline; }
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border-left: 4px solid;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(220,38,38,0.1) 0%, transparent 100%);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-md); }
        .stat-card h3 { color: var(--gray-600); font-size: 0.8rem; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-card .number { font-size: 2.2rem; font-weight: 700; color: var(--gray-800); font-family: 'Lora', serif; }
        .stat-card .number small { font-size: 0.5em; font-weight: 400; color: var(--gray-600); display: block; margin-top: 5px; }
        .stat-card.primary { border-left-color: var(--primary); }
        .stat-card.primary .number { color: var(--primary); }
        .stat-card.warning { border-left-color: var(--warning); }
        .stat-card.warning .number { color: var(--warning); }
        .stat-card.success { border-left-color: var(--success); }
        .stat-card.success .number { color: var(--success); }
        .stat-card.info { border-left-color: var(--info); }
        .stat-card.info .number { color: var(--info); }
        .stat-card.danger { border-left-color: var(--danger); }
        .stat-card.danger .number { color: var(--danger); }
        .admin-card {
            background: white;
            padding: 25px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 25px;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-200);
        }
        .card-header h3 { margin: 0; color: var(--gray-800); font-family: 'Lora', serif; font-weight: 600; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding: 15px; text-align: left; border-bottom: 1px solid var(--gray-200); }
        .data-table th { background: var(--gray-100); font-weight: 600; color: var(--gray-600); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .data-table tr:hover { background: var(--gray-100); }
        .data-table tr:last-child td { border-bottom: none; }
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-success { background: #d1fae5; color: #059669; }
        .badge-warning { background: #fef3c7; color: #d97706; }
        .badge-danger { background: #fee2e2; color: var(--primary); }
        .badge-info { background: #dbeafe; color: #2563eb; }
        .badge-primary { background: var(--primary-light); color: var(--primary); }
        .btn {
            padding: 12px 24px;
            border-radius: var(--radius);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            cursor: pointer;
            border: none;
            font-weight: 600;
            transition: var(--transition);
        }
        .btn:hover { transform: translateY(-2px); }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; box-shadow: 0 4px 15px rgba(220,38,38,0.3); }
        .btn-primary:hover { background: var(--primary-dark); box-shadow: 0 8px 25px rgba(220,38,38,0.4); }
        .btn-dark { background: var(--dark); color: white; }
        .btn-dark:hover { background: #374151; }
        .btn-success { background: linear-gradient(135deg, var(--success), #059669); color: white; }
        .btn-outline { background: transparent; border: 2px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background: var(--primary); color: white; }
        .btn-sm { padding: 8px 16px; font-size: 0.85rem; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--gray-600); font-size: 0.9rem; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px 15px; border: 2px solid var(--gray-200); border-radius: var(--radius); font-size: 0.95rem; transition: var(--transition); }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 4px rgba(220,38,38,0.1); }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px; }
        .alert { padding: 16px 20px; border-radius: var(--radius); margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #ecfdf5; color: #059669; border: 1px solid #d1fae5; }
        .alert-danger { background: #fef2f2; color: var(--primary); border: 1px solid #fee2e2; }
        .alert-warning { background: #fffbeb; color: #d97706; border: 1px solid #fef3c7; }
        .alert-info { background: #eff6ff; color: #2563eb; border: 1px solid #dbeafe; }
        .pagination { display: flex; gap: 8px; margin-top: 25px; justify-content: center; }
        .pagination a { padding: 10px 16px; border: 1px solid var(--gray-200); border-radius: var(--radius); text-decoration: none; color: var(--gray-600); transition: var(--transition); }
        .pagination a:hover { background: var(--primary); border-color: var(--primary); color: white; }
        .pagination a.active { background: var(--primary); border-color: var(--primary); color: white; }
        .search-box { display: flex; gap: 12px; margin-bottom: 25px; }
        .search-box input { flex: 1; padding: 12px 18px; border: 2px solid var(--gray-200); border-radius: var(--radius); }
        .quick-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 25px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; backdrop-filter: blur(5px); }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 30px; border-radius: var(--radius-xl); max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 80px rgba(0,0,0,0.3); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid var(--gray-200); }
        .modal-header h3 { margin: 0; color: var(--gray-800); font-family: 'Lora', serif; font-weight: 600; }
        .modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--gray-400); transition: color 0.3s ease; }
        .modal-close:hover { color: var(--primary); }
        @media (max-width: 1024px) {
            .admin-sidebar { width: 70px; }
            .sidebar-header .logo-text, .sidebar-header .subtitle, .nav-item span, .nav-section-title, .nav-badge { display: none; }
            .nav-item a { justify-content: center; padding: 15px; }
            .admin-content { margin-left: 70px; }
        }
        @media (max-width: 768px) {
            .admin-sidebar { width: 0; transform: translateX(-100%); }
            .admin-content { margin-left: 0; }
            .admin-header { flex-direction: column; gap: 15px; align-items: flex-start; }
            .admin-stats { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <img src="../assets/images/logo.jpg" alt="Oromia Science Cafe Library">
                    <span class="logo-text"><span>Oromia Science Cafe</span></span>
                </div>
                <div class="subtitle">Admin Panel</div>
            </div>
            
            <nav class="admin-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main</div>
                    <div class="nav-item"><a href="dashboard.php" class="<?= $current_page == 'dashboard' ? 'active' : '' ?>"><i class="fas fa-home"></i><span>Dashboard</span></a></div>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Cataloging</div>
                    <div class="nav-item"><a href="books.php" class="<?= $current_page == 'books' ? 'active' : '' ?>"><i class="fas fa-book"></i><span>Books</span></a></div>
                    <div class="nav-item"><a href="cataloging.php" class="<?= $current_page == 'cataloging' ? 'active' : '' ?>"><i class="fas fa-tags"></i><span>Cataloging</span></a></div>
                    <div class="nav-item"><a href="authorities.php" class="<?= $current_page == 'authorities' ? 'active' : '' ?>"><i class="fas fa-user-edit"></i><span>Authorities</span></a></div>
                    <div class="nav-item"><a href="labels.php" class="<?= $current_page == 'labels' ? 'active' : '' ?>"><i class="fas fa-barcode"></i><span>Labels/Print</span></a></div>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Circulation</div>
                    <div class="nav-item"><a href="loans.php" class="<?= $current_page == 'loans' ? 'active' : '' ?>"><i class="fas fa-exchange-alt"></i><span>Loans</span></a></div>
                    <div class="nav-item"><a href="fines.php" class="<?= $current_page == 'fines' ? 'active' : '' ?>"><i class="fas fa-money-bill"></i><span>Fines</span><?= $admin_stats['overdue'] > 0 ? '<span class="nav-badge">' . $admin_stats['overdue'] . '</span>' : '' ?></a></div>
                    <div class="nav-item"><a href="circulation-rules.php" class="<?= $current_page == 'circulation-rules' ? 'active' : '' ?>"><i class="fas fa-gavel"></i><span>Circulation Rules</span></a></div>
                    <div class="nav-item"><a href="acquisitions.php" class="<?= $current_page == 'acquisitions' ? 'active' : '' ?>"><i class="fas fa-shopping-cart"></i><span>Acquisitions</span></a></div>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Members</div>
                    <div class="nav-item"><a href="members.php" class="<?= $current_page == 'members' ? 'active' : '' ?>"><i class="fas fa-users"></i><span>Members</span></a></div>
                    <div class="nav-item"><a href="member-cards.php" class="<?= $current_page == 'member-cards' ? 'active' : '' ?>"><i class="fas fa-id-card"></i><span>Member Cards</span></a></div>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Services</div>
                    <div class="nav-item"><a href="rooms-admin.php" class="<?= $current_page == 'rooms' ? 'active' : '' ?>"><i class="fas fa-door-open"></i><span>Study Rooms</span><?= $admin_stats['pending_reservations'] > 0 ? '<span class="nav-badge">' . $admin_stats['pending_reservations'] . '</span>' : '' ?></a></div>
                    <div class="nav-item"><a href="events-admin.php" class="<?= $current_page == 'events' ? 'active' : '' ?>"><i class="fas fa-calendar-alt"></i><span>Events</span></a></div>
                    <div class="nav-item"><a href="eresources-admin.php" class="<?= $current_page == 'eresources' ? 'active' : '' ?>"><i class="fas fa-database"></i><span>E-Resources</span></a></div>
                    <div class="nav-item"><a href="digital-collections.php" class="<?= $current_page == 'digital' ? 'active' : '' ?>"><i class="fas fa-archive"></i><span>Digital Repository</span></a></div>
                    <div class="nav-item"><a href="dms-reports.php" class="<?= $current_page == 'dms-reports' ? 'active' : '' ?>"><i class="fas fa-chart-bar"></i><span>DMS Reports</span></a></div>
                    <div class="nav-item"><a href="announcements.php" class="<?= $current_page == 'announcements' ? 'active' : '' ?>"><i class="fas fa-bullhorn"></i><span>Announcements</span></a></div>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Communication</div>
                    <div class="nav-item"><a href="feedback-admin.php" class="<?= $current_page == 'feedback' ? 'active' : '' ?>"><i class="fas fa-comment"></i><span>Feedback</span><?= $admin_stats['pending_feedback'] > 0 ? '<span class="nav-badge">' . $admin_stats['pending_feedback'] . '</span>' : '' ?></a></div>
                    <div class="nav-item"><a href="contact-messages.php" class="<?= $current_page == 'messages' ? 'active' : '' ?>"><i class="fas fa-envelope"></i><span>Messages</span><?= $admin_stats['new_messages'] > 0 ? '<span class="nav-badge">' . $admin_stats['new_messages'] . '</span>' : '' ?></a></div>
                    <div class="nav-item"><a href="notices.php" class="<?= $current_page == 'notices' ? 'active' : '' ?>"><i class="fas fa-bell"></i><span>Notices</span></a></div>
                    <div class="nav-item"><a href="newsletter.php" class="<?= $current_page == 'newsletter' ? 'active' : '' ?>"><i class="fas fa-newspaper"></i><span>Newsletter</span></a></div>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Reports</div>
                    <div class="nav-item"><a href="reports.php" class="<?= $current_page == 'reports' ? 'active' : '' ?>"><i class="fas fa-chart-bar"></i><span>Reports</span></a></div>
                    <div class="nav-item"><a href="audit-log.php" class="<?= $current_page == 'audit' ? 'active' : '' ?>"><i class="fas fa-history"></i><span>Audit Log</span></a></div>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">System</div>
                    <div class="nav-item"><a href="settings.php" class="<?= $current_page == 'settings' ? 'active' : '' ?>"><i class="fas fa-cog"></i><span>Settings</span></a></div>
                    <div class="nav-item"><a href="backup.php" class="<?= $current_page == 'backup' ? 'active' : '' ?>"><i class="fas fa-database"></i><span>Backup</span></a></div>
                    <div class="nav-item"><a href="import-export.php" class="<?= $current_page == 'import' ? 'active' : '' ?>"><i class="fas fa-file-import"></i><span>Import/Export</span></a></div>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Quick Access</div>
                    <div class="nav-item"><a href="../index.php"><i class="fas fa-external-link-alt"></i><span>View Website</span></a></div>
                    <div class="nav-item"><a href="../logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></div>
                </div>
            </nav>
        </aside>
        
        <main class="admin-content">
        
        <!-- Notification Bell -->
        <div style="position:fixed;top:20px;right:30px;z-index:1000;">
            <div class="notification-bell" onclick="toggleNotificationPanel()">
                <i class="fas fa-bell"></i>
                <?php if ($admin_stats['unread_notifications'] > 0): ?>
                <span class="badge"><?= $admin_stats['unread_notifications'] > 99 ? '99+' : $admin_stats['unread_notifications'] ?></span>
                <?php endif; ?>
            </div>
            <div class="notification-panel" id="notificationPanel">
                <div class="notification-panel-header">
                    <h4><i class="fas fa-bell"></i> Notifications</h4>
                    <?php if ($admin_stats['unread_notifications'] > 0): ?>
                    <span class="mark-all-read" onclick="markAllNotificationsRead()">Mark all as read</span>
                    <?php endif; ?>
                </div>
                <div class="notification-list">
                    <?php if (empty($recent_notifications)): ?>
                    <div style="padding:40px 20px;text-align:center;color:#9ca3af;">
                        <i class="fas fa-bell-slash" style="font-size:2rem;margin-bottom:10px;display:block;"></i>
                        <p style="margin:0;font-size:0.9rem;">No notifications yet</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($recent_notifications as $notif): ?>
                    <?php
                    $icon_class = match($notif['type'] ?? 'info') {
                        'overdue' => 'danger',
                        'warning' => 'warning',
                        'success' => 'success',
                        'reservation' => 'info',
                        'system' => 'system',
                        default => 'info'
                    };
                    $icon = match($notif['type'] ?? 'info') {
                        'overdue' => 'fa-exclamation-circle',
                        'warning' => 'fa-exclamation-triangle',
                        'success' => 'fa-check-circle',
                        'reservation' => 'fa-bookmark',
                        'system' => 'fa-cog',
                        default => 'fa-info-circle'
                    };
                    $time_ago = '';
                    $notif_time = strtotime($notif['created_at']);
                    $diff = time() - $notif_time;
                    if ($diff < 60) $time_ago = 'Just now';
                    elseif ($diff < 3600) $time_ago = floor($diff/60) . 'm ago';
                    elseif ($diff < 86400) $time_ago = floor($diff/3600) . 'h ago';
                    else $time_ago = floor($diff/86400) . 'd ago';
                    ?>
                    <a href="<?= htmlspecialchars($notif['link'] ?? '#') ?>" class="notification-item <?= $notif['is_read'] ? '' : 'unread' ?>" onclick="markNotificationRead(<?= $notif['id'] ?>)">
                        <div class="notification-icon <?= $icon_class ?>">
                            <i class="fas <?= $icon ?>"></i>
                        </div>
                        <div class="notification-content">
                            <h5><?= htmlspecialchars($notif['title']) ?></h5>
                            <p><?= htmlspecialchars(substr($notif['message'], 0, 80)) ?><?= strlen($notif['message']) > 80 ? '...' : '' ?></p>
                            <div class="time"><?= $time_ago ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="notification-panel-footer">
                    <a href="notifications.php">View All Notifications</a>
                </div>
            </div>
        </div>
        
        <script>
        function toggleNotificationPanel() {
            const panel = document.getElementById('notificationPanel');
            panel.classList.toggle('active');
            event.stopPropagation();
        }
        
        function markNotificationRead(id) {
            fetch('ajax.php?action=mark_notification_read&id=' + id)
                .then(() => location.reload());
        }
        
        function markAllNotificationsRead() {
            fetch('ajax.php?action=mark_all_notifications_read')
                .then(() => location.reload());
        }
        
        document.addEventListener('click', function(e) {
            const panel = document.getElementById('notificationPanel');
            const bell = document.querySelector('.notification-bell');
            if (!bell.contains(e.target) && !panel.contains(e.target)) {
                panel.classList.remove('active');
            }
        });
        </script>
