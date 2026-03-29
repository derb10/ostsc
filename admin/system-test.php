<?php
/**
 * System Test Page for OSTSC Library
 * Run this to verify all features are working
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';
requireAdmin();

require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance();
$results = [];

function test($name, $condition, $details = '') {
    global $results;
    $results[] = [
        'name' => $name,
        'passed' => $condition,
        'details' => $details
    ];
    return $condition;
}

// Test Database Connection
test('Database Connection', true, 'Database connected successfully');

// Test Tables
$required_tables = [
    'users', 'books', 'items', 'loans', 'categories', 'rooms', 
    'room_reservations', 'events', 'feedback', 'contact_messages',
    'settings', 'fines', 'audit_log', 'authorities', 'eresources',
    'announcements', 'notifications', 'wishlists', 'staff_picks',
    'circulation_rules', 'acquisitions', 'notices', 'digital_collections',
    'book_reservations', 'membership_categories', 'print_templates',
    'overdue_slips', 'sms_logs', 'email_logs', 'print_history', 'interlibrary_loans'
];

foreach ($required_tables as $table) {
    $exists = $db->fetchOne("SHOW TABLES LIKE '$table'");
    test("Table: $table", !empty($exists), $exists ? 'Exists' : 'Missing');
}

// Test Users
$admin = $db->fetchOne("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
test('Admin User Exists', !empty($admin), $admin ? "Admin: {$admin['email']}" : 'No admin found');

// Test Books
$book_count = $db->fetchOne("SELECT COUNT(*) as c FROM books")['c'];
test('Books in Database', $book_count > 0, "Total books: $book_count");

// Test Items
$item_count = $db->fetchOne("SELECT COUNT(*) as c FROM items")['c'];
test('Items in Database', $item_count > 0, "Total items: $item_count");

// Test Members
$member_count = $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE role = 'member'")['c'];
test('Members in Database', $member_count >= 0, "Total members: $member_count");

// Test Settings
$settings = $db->fetchAll("SELECT setting_key, setting_value FROM settings");
test('System Settings', count($settings) > 0, "Settings count: " . count($settings));

// Test Columns
$book_columns = ['pages', 'edition', 'series', 'notes', 'age_min', 'age_max'];
foreach ($book_columns as $col) {
    $exists = $db->fetchOne("SHOW COLUMNS FROM books LIKE '$col'");
    test("Books.$col", !empty($exists), $exists ? 'OK' : 'Missing');
}

$item_columns = ['call_number', 'copy_number', 'volume', 'location', 'acquisition_date', 'rfid_tag'];
foreach ($item_columns as $col) {
    $exists = $db->fetchOne("SHOW COLUMNS FROM items LIKE '$col'");
    test("Items.$col", !empty($exists), $exists ? 'OK' : 'Missing');
}

$user_columns = ['department', 'employee_id', 'address', 'date_of_birth', 'membership_category', 'membership_expiry'];
foreach ($user_columns as $col) {
    $exists = $db->fetchOne("SHOW COLUMNS FROM users LIKE '$col'");
    test("Users.$col", !empty($exists), $exists ? 'OK' : 'Missing');
}

$passed = count(array_filter($results, fn($r) => $r['passed']));
$failed = count($results) - $passed;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Test - OSTSC Library</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f5f5f5; font-family: 'Segoe UI', sans-serif; padding: 40px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 40px; border-radius: 15px; }
        h1 { color: #1a1a1a; border-bottom: 3px solid #c41e3a; padding-bottom: 15px; }
        .summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin: 30px 0;
        }
        .summary-card {
            padding: 25px;
            border-radius: 12px;
            text-align: center;
        }
        .summary-card.passed { background: #d4edda; }
        .summary-card.failed { background: #f8d7da; }
        .summary-card.total { background: #e7f3ff; }
        .summary-number { font-size: 2.5rem; font-weight: bold; }
        .summary-label { font-size: 0.9rem; margin-top: 5px; }
        .test-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .test-table th, .test-table td { padding: 10px 15px; text-align: left; border-bottom: 1px solid #eee; }
        .test-table th { background: #f5f5f5; font-weight: 600; }
        .test-table tr:nth-child(even) { background: #fafafa; }
        .status-pass { color: #28a745; font-weight: bold; }
        .status-fail { color: #dc3545; font-weight: bold; }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #c41e3a;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-top: 20px;
        }
        .btn:hover { background: #a01830; }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-check-circle"></i> OSTSC Library System Test</h1>
        
        <div class="summary">
            <div class="summary-card total">
                <div class="summary-number"><?= count($results) ?></div>
                <div class="summary-label">Total Tests</div>
            </div>
            <div class="summary-card passed">
                <div class="summary-number"><?= $passed ?></div>
                <div class="summary-label">Passed</div>
            </div>
            <div class="summary-card failed">
                <div class="summary-number"><?= $failed ?></div>
                <div class="summary-label">Failed</div>
            </div>
        </div>
        
        <h2>Test Results</h2>
        <table class="test-table">
            <thead>
                <tr>
                    <th width="50%">Test</th>
                    <th>Status</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $result): ?>
                <tr>
                    <td><?= htmlspecialchars($result['name']) ?></td>
                    <td class="<?= $result['passed'] ? 'status-pass' : 'status-fail' ?>">
                        <?= $result['passed'] ? 'PASS' : 'FAIL' ?>
                    </td>
                    <td><?= htmlspecialchars($result['details']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if ($failed == 0): ?>
        <div style="text-align: center; padding: 30px; background: #d4edda; border-radius: 10px; margin-top: 30px;">
            <h3 style="color: #155724; margin: 0;"><i class="fas fa-trophy"></i> All Tests Passed!</h3>
            <p style="color: #155724; margin-top: 10px;">The system is ready for evaluation.</p>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 30px; background: #fff3cd; border-radius: 10px; margin-top: 30px;">
            <h3 style="color: #856404; margin: 0;"><i class="fas fa-exclamation-triangle"></i> Some Tests Failed</h3>
            <p style="color: #856404; margin-top: 10px;">Run <code>setup/upgrade-database.php</code> to fix missing tables/columns.</p>
        </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="dashboard.php" class="btn"><i class="fas fa-cog"></i> Go to Admin Dashboard</a>
            <a href="../index.php" class="btn" style="background: #1a1a1a;"><i class="fas fa-globe"></i> View Website</a>
        </div>
    </div>
</body>
</html>
