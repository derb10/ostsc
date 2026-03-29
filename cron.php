<?php
/**
 * OSTSC Library - Automated Cron Job Script
 * 
 * This script handles automated tasks like:
 * - Sending email notifications for due dates and overdue books
 * - Creating in-app notifications
 * - Processing available reservations
 * - Cleaning up old notifications
 * 
 * Setup Instructions:
 * ===================
 * Add this to your server's crontab:
 * 
 * # Run every day at 8:00 AM
 * 0 8 * * * /usr/bin/php /var/www/html/ostsc/cron.php >> /var/log/ostsc-cron.log 2>&1
 * 
 * # Or run every hour
 * 0 * * * * /usr/bin/php /var/www/html/ostsc/cron.php >> /var/log/ostsc-cron.log 2>&1
 * 
 * Windows Task Scheduler alternative:
 * schtasks /create /sc hourly /tn "OSTSC Notifications" /tr "php.exe C:\xampp\htdocs\ostsc\cron.php"
 */

define('OSTSC_CRON', true);

// Change to project root
chdir(__DIR__);

// Load configuration
require_once 'config/config.php';
require_once 'config/database.php';

// Set timezone
date_default_timezone_set('Africa/Nairobi');

$log = [];
$start_time = microtime(true);

// Base URL for links in emails
$base_url = defined('SITE_URL') ? SITE_URL : 'http://localhost/ostsc';

/**
 * Log message with timestamp
 */
function cron_log($message, $type = 'INFO') {
    global $log;
    $timestamp = date('Y-m-d H:i:s');
    $entry = "[{$timestamp}] [{$type}] {$message}";
    $log[] = $entry;
    echo $entry . PHP_EOL;
}

/**
 * Send email notification
 */
function send_email($to, $subject, $body, $is_html = true) {
    $headers = [
        'From: OSTSC Library <noreply@ostsc.org.et>',
        'MIME-Version: 1.0',
        'Content-Type: text/' . ($is_html ? 'html' : 'plain') . '; charset=UTF-8',
        'X-Mailer: OSTSC-Library/1.0'
    ];
    
    return mail($to, $subject, $body, implode("\r\n", $headers));
}

try {
    cron_log("=== OSTSC Library Cron Job Started ===");
    
    $db = Database::getInstance();
    
    // ========================================
    // 1. Process Due Date Reminders
    // ========================================
    cron_log("Processing due date reminders...");
    
    $reminder_days = [3, 7]; // Days before due date to send reminders
    
    foreach ($reminder_days as $days) {
        $target_date = date('Y-m-d', strtotime("+{$days} days"));
        
        $due_loans = $db->fetchAll("
            SELECT l.*, u.name, u.email, b.title, b.author
            FROM loans l
            JOIN users u ON l.user_id = u.id
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            WHERE l.status = 'active' 
            AND l.due_date = ?
            AND u.email IS NOT NULL 
            AND u.email != ''
        ", [$target_date]);
        
        foreach ($due_loans as $loan) {
            // Create in-app notification
            $db->insert('notifications', [
                'user_id' => $loan['user_id'],
                'title' => 'Book Due Soon',
                'message' => "Your book \"{$loan['title']}\" is due in {$days} day(s) on " . date('M d, Y', strtotime($loan['due_date'])) . ".",
                'type' => 'info',
                'link' => '/ostsc/my-account.php',
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Send email notification
            $email_subject = "Reminder: Book Due in {$days} Day(s)";
            $email_body = "
                <html>
                <body style='font-family: Arial, sans-serif;'>
                    <h2>Oromia Science Cafe Library - Due Date Reminder</h2>
                    <p>Dear {$loan['name']},</p>
                    <p>This is a friendly reminder that the following book is due in <strong>{$days} day(s)</strong>:</p>
                    <div style='background: #f3f4f6; padding: 15px; border-radius: 8px; margin: 20px 0;'>
                        <p><strong>Title:</strong> {$loan['title']}</p>
                        <p><strong>Author:</strong> {$loan['author']}</p>
                        <p><strong>Due Date:</strong> " . date('M d, Y', strtotime($loan['due_date'])) . "</p>
                    </div>
                    <p>Please return or renew the book by the due date to avoid fines.</p>
                    <p><a href='" . (defined('$base_url') ? $base_url : 'http://localhost/ostsc') . "/my-account.php' style='background: #dc2626; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View My Account</a></p>
                    <hr style='margin: 30px 0; border: none; border-top: 1px solid #e5e7eb;'>
            <p style='color: #6b7280; font-size: 12px;'>OSTSC Oromia Science Cafe Library<br>Finfine, Oromia Region, Ethiopia</p>
                </body>
                </html>
            ";
            
            if (send_email($loan['email'], $email_subject, $email_body)) {
                cron_log("Sent due reminder to {$loan['email']} for '{$loan['title']}'", 'INFO');
            }
        }
    }
    
    // ========================================
    // 2. Process Overdue Books
    // ========================================
    cron_log("Processing overdue notifications...");
    
    $overdue_loans = $db->fetchAll("
        SELECT l.*, u.name, u.email, b.title, b.author,
               DATEDIFF(CURDATE(), l.due_date) as days_overdue
        FROM loans l
        JOIN users u ON l.user_id = u.id
        JOIN items i ON l.item_id = i.id
        JOIN books b ON i.book_id = b.id
        WHERE l.status = 'active' 
        AND l.due_date < CURDATE()
        AND u.email IS NOT NULL 
        AND u.email != ''
    ");
    
    $fine_per_day = floatval($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'overdue_fine_per_day'")['setting_value'] ?? 5);
    
    foreach ($overdue_loans as $loan) {
        $days_overdue = $loan['days_overdue'];
        $accumulated_fine = $days_overdue * $fine_per_day;
        
        // Create in-app notification
        $db->insert('notifications', [
            'user_id' => $loan['user_id'],
            'title' => 'Book Overdue!',
            'message' => "Your book \"{$loan['title']}\" is {$days_overdue} day(s) overdue. Accumulated fine: " . number_format($accumulated_fine, 2) . " ETB",
            'type' => 'overdue',
            'link' => '/ostsc/my-account.php',
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        // Update overdue notice count
        $db->update('loans', [
            'status' => 'overdue',
            'overdue_notice_count' => ($loan['overdue_notice_count'] ?? 0) + 1,
            'last_notice_date' => date('Y-m-d')
        ], 'id = ?', [$loan['id']]);
        
        // Send overdue email (only once per day)
        $last_notice = $loan['last_notice_date'] ?? '';
        if ($last_notice != date('Y-m-d')) {
            $email_subject = "OVERDUE: '{$loan['title']}' - " . number_format($accumulated_fine, 2) . " ETB Fine";
            $email_body = "
                <html>
                <body style='font-family: Arial, sans-serif;'>
                    <h2 style='color: #dc2626;'>Oromia Science Cafe Library - Overdue Notice</h2>
                    <p>Dear {$loan['name']},</p>
                    <p style='color: #dc2626; font-weight: bold;'>Your book is overdue!</p>
                    <div style='background: #fef2f2; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #dc2626;'>
                        <p><strong>Title:</strong> {$loan['title']}</p>
                        <p><strong>Author:</strong> {$loan['author']}</p>
                        <p><strong>Due Date:</strong> " . date('M d, Y', strtotime($loan['due_date'])) . "</p>
                        <p><strong>Days Overdue:</strong> {$days_overdue}</p>
                        <p><strong>Accumulated Fine:</strong> " . number_format($accumulated_fine, 2) . " ETB</p>
                    </div>
                    <p>Please return the book immediately to stop further fines.</p>
                    <p><a href='" . (defined('$base_url') ? $base_url : 'http://localhost/ostsc') . "/my-account.php' style='background: #dc2626; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View My Account</a></p>
                    <hr style='margin: 30px 0; border: none; border-top: 1px solid #e5e7eb;'>
                    <p style='color: #6b7280; font-size: 12px;'>Oromia Science Cafe Library<br>Finfine, Oromia Region, Ethiopia</p>
                </body>
                </html>
            ";
            
            if (send_email($loan['email'], $email_subject, $email_body)) {
                cron_log("Sent overdue notice to {$loan['email']} for '{$loan['title']}'", 'WARN');
            }
        }
    }
    
    // ========================================
    // 3. Process Available Reservations
    // ========================================
    cron_log("Processing available reservations...");
    
    $available_reservations = $db->fetchAll("
        SELECT br.*, b.title, b.author, u.name, u.email
        FROM book_reservations br
        JOIN books b ON br.book_id = b.id
        JOIN users u ON br.user_id = u.id
        WHERE br.status = 'pending' 
        AND br.notified = 0
        AND EXISTS (SELECT 1 FROM items WHERE book_id = br.book_id AND status = 'available')
    ");
    
    foreach ($available_reservations as $res) {
        // Update reservation status
        $db->update('book_reservations', [
            'status' => 'available',
            'notified' => 1
        ], 'id = ?', [$res['id']]);
        
        // Create in-app notification
        $db->insert('notifications', [
            'user_id' => $res['user_id'],
            'title' => 'Reserved Book Available!',
            'message' => "The book \"{$res['title']}\" you reserved is now available for pickup!",
            'type' => 'reservation',
            'link' => '/ostsc/my-reservations.php',
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        // Send email
        $email_subject = "Reserved Book Available: {$res['title']}";
        $email_body = "
            <html>
            <body style='font-family: Arial, sans-serif;'>
                <h2>Oromia Science Cafe Library - Reservation Available</h2>
                <p>Dear {$res['name']},</p>
                <p>The book you reserved is now available!</p>
                <div style='background: #d1fae5; padding: 15px; border-radius: 8px; margin: 20px 0;'>
                    <p><strong>Title:</strong> {$res['title']}</p>
                    <p><strong>Author:</strong> {$res['author']}</p>
                </div>
                <p>Please pick up your book within the next 7 days.</p>
                <p><a href='" . (defined('$base_url') ? $base_url : 'http://localhost/ostsc') . "/my-reservations.php' style='background: #059669; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View Reservations</a></p>
            </body>
            </html>
        ";
        
        if (send_email($res['email'], $email_subject, $email_body)) {
            cron_log("Sent reservation available to {$res['email']} for '{$res['title']}'", 'INFO');
        }
    }
    
    // ========================================
    // 4. Expire Old Reservations
    // ========================================
    cron_log("Expiring old reservations...");
    
    $expired_count = $db->update('book_reservations', [
        'status' => 'expired'
    ], 'status = ? AND expiry_date < CURDATE()', ['available']);
    
    if ($expired_count > 0) {
        cron_log("Expired {$expired_count} old reservations", 'INFO');
    }
    
    // ========================================
    // 5. Clean Up Old Notifications
    // ========================================
    cron_log("Cleaning up old notifications...");
    
    $cutoff_date = date('Y-m-d H:i:s', strtotime('-30 days'));
    $deleted = $db->query("DELETE FROM notifications WHERE is_read = 1 AND created_at < ?", [$cutoff_date]);
    cron_log("Cleaned up old read notifications", 'INFO');
    
    // ========================================
    // Summary
    // ========================================
    $execution_time = round(microtime(true) - $start_time, 2);
    cron_log("=== Cron Job Completed in {$execution_time} seconds ===");
    cron_log("Processed: {$overdue_loans} overdue loans, " . count($available_reservations) . " reservations");
    
} catch (Exception $e) {
    cron_log("ERROR: " . $e->getMessage(), 'ERROR');
}

// Write log to file
$log_file = __DIR__ . '/logs/cron.log';
if (!is_dir(dirname($log_file))) {
    @mkdir(dirname($log_file), 0755, true);
}
file_put_contents($log_file, implode("\n", $log) . "\n", FILE_APPEND);
