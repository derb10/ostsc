<?php
/**
 * Email Notification Class for OSTSC Library
 * Handles all email notifications to members
 */

class EmailNotification {
    private $db;
    private $from_email;
    private $from_name;
    private $library_name;
    
    public function __construct() {
        $this->db = Database::getInstance();
        
        // Get settings
        $settings = $this->db->fetchAll("SELECT setting_key, setting_value FROM settings");
        $settings_array = [];
        foreach ($settings as $s) {
            $settings_array[$s['setting_key']] = $s['setting_value'];
        }
        
        $this->from_email = $settings_array['library_email'] ?? 'admin@ostsc.org.et';
        $this->from_name = $settings_array['library_name'] ?? 'OSTSC Library';
        $this->library_name = $this->from_name;
    }
    
    /**
     * Send email using PHP mail() function
     */
    public function send($to_email, $subject, $body, $is_html = true) {
        $headers = [
            "From: {$this->from_name} <{$this->from_email}>",
            "Reply-To: {$this->from_email}",
            "X-Mailer: PHP/" . phpversion()
        ];
        
        if ($is_html) {
            $headers[] = "MIME-Version: 1.0";
            $headers[] = "Content-Type: text/html; charset=UTF-8";
        }
        
        $result = @mail($to_email, $subject, $body, implode("\r\n", $headers));
        
        // Log the email
        $this->logEmail($to_email, $subject, $body, $result ? 'sent' : 'failed');
        
        return $result;
    }
    
    /**
     * Log email to database
     */
    private function logEmail($email, $subject, $body, $status) {
        try {
            $this->db->insert('email_logs', [
                'email' => $email,
                'subject' => $subject,
                'body' => $body,
                'status' => $status
            ]);
        } catch (Exception $e) {
            // Silently fail if logging fails
        }
    }
    
    /**
     * Send welcome email to new members
     */
    public function sendWelcomeEmail($user) {
        $subject = "Welcome to {$this->library_name}!";
        
        $body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1a1a1a; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .btn { display: inline-block; padding: 12px 24px; background: #c41e3a; color: white; text-decoration: none; border-radius: 5px; }
                .footer { padding: 20px; text-align: center; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>{$this->library_name}</h1>
                </div>
                <div class='content'>
                    <h2>Welcome, {$user['name']}!</h2>
                    <p>Thank you for joining {$this->library_name}. Your account has been successfully created.</p>
                    <p><strong>Your Library Card Number:</strong> {$user['card_number']}</p>
                    <p>You can now:</p>
                    <ul>
                        <li>Browse our catalog of over 100,000 books</li>
                        <li>Borrow up to 5 books at a time</li>
                        <li>Access e-resources and databases</li>
                        <li>Reserve study rooms</li>
                    </ul>
                    <p style='margin-top: 20px;'>
                        <a href='" . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . "://{$_SERVER['HTTP_HOST']}/ostsc/login.php' class='btn'>Login to Your Account</a>
                    </p>
                </div>
                <div class='footer'>
                    <p>This is an automated message from {$this->library_name}</p>
                    <p>Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>";
        
        return $this->send($user['email'], $subject, $body);
    }
    
    /**
     * Send overdue notification
     */
    public function sendOverdueNotice($loan, $user, $book) {
        $subject = "Overdue Book Notice - {$book['title']}";
        
        $days_overdue = floor((time() - strtotime($loan['due_date'])) / (60 * 60 * 24));
        $fine_amount = $days_overdue * 5.00; // 5 birr per day
        
        $body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #c41e3a; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .alert { background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 5px; margin: 15px 0; }
                .footer { padding: 20px; text-align: center; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Overdue Notice</h1>
                </div>
                <div class='content'>
                    <p>Dear {$user['name']},</p>
                    
                    <div class='alert'>
                        <strong>This is a reminder that the following book is overdue:</strong>
                    </div>
                    
                    <p><strong>Book:</strong> {$book['title']}</p>
                    <p><strong>Author:</strong> " . ($book['author'] ?? 'Unknown') . "</p>
                    <p><strong>Due Date:</strong> " . date('F d, Y', strtotime($loan['due_date'])) . "</p>
                    <p><strong>Days Overdue:</strong> {$days_overdue} days</p>
                    <p><strong>Accumulated Fine:</strong> {$fine_amount} ETB</p>
                    
                    <p>Please return the book as soon as possible to avoid additional fines.</p>
                    
                    <p style='margin-top: 20px;'>
                        <a href='" . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . "://{$_SERVER['HTTP_HOST']}/ostsc/my-account.php' class='btn'>View Your Account</a>
                    </p>
                </div>
                <div class='footer'>
                    <p>{$this->library_name}</p>
                    <p>Library Hours: Monday - Saturday, 8:00 AM - 8:00 PM</p>
                </div>
            </div>
        </body>
        </html>";
        
        return $this->send($user['email'], $subject, $body);
    }
    
    /**
     * Send reservation available notification
     */
    public function sendReservationAvailable($reservation, $user, $book) {
        $subject = "Your Reserved Book is Available!";
        
        $body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #28a745; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .btn { display: inline-block; padding: 12px 24px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; }
                .footer { padding: 20px; text-align: center; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Book Available!</h1>
                </div>
                <div class='content'>
                    <p>Dear {$user['name']},</p>
                    <p>Great news! The book you reserved is now available.</p>
                    
                    <p><strong>Book:</strong> {$book['title']}</p>
                    <p><strong>Author:</strong> " . ($book['author'] ?? 'Unknown') . "</p>
                    <p><strong>Available Until:</strong> " . date('F d, Y', strtotime($reservation['expiry_date'])) . "</p>
                    
                    <p>Please borrow the book within the next 7 days, otherwise your reservation will be cancelled.</p>
                    
                    <p style='margin-top: 20px;'>
                        <a href='" . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . "://{$_SERVER['HTTP_HOST']}/ostsc/my-reservations.php' class='btn'>Borrow Now</a>
                    </p>
                </div>
                <div class='footer'>
                    <p>{$this->library_name}</p>
                </div>
            </div>
        </body>
        </html>";
        
        return $this->send($user['email'], $subject, $body);
    }
    
    /**
     * Send due date reminder
     */
    public function sendDueDateReminder($loan, $user, $book, $days_until_due) {
        $subject = "Book Due Soon - {$book['title']}";
        
        $body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #17a2b8; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .footer { padding: 20px; text-align: center; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Due Date Reminder</h1>
                </div>
                <div class='content'>
                    <p>Dear {$user['name']},</p>
                    <p>This is a friendly reminder that your borrowed book is due soon.</p>
                    
                    <p><strong>Book:</strong> {$book['title']}</p>
                    <p><strong>Due Date:</strong> " . date('F d, Y', strtotime($loan['due_date'])) . "</p>
                    <p><strong>Days Until Due:</strong> {$days_until_due} days</p>
                    
                    <p>Please return or renew the book by the due date to avoid fines.</p>
                </div>
                <div class='footer'>
                    <p>{$this->library_name}</p>
                </div>
            </div>
        </body>
        </html>";
        
        return $this->send($user['email'], $subject, $body);
    }
    
    /**
     * Send bulk notification to all members
     */
    public function sendBulkNotification($subject, $message) {
        $members = $this->db->fetchAll("SELECT email FROM users WHERE role = 'member' AND status = 'active' AND email IS NOT NULL");
        
        $count = 0;
        foreach ($members as $member) {
            if ($this->send($member['email'], $subject, $message)) {
                $count++;
            }
        }
        
        return $count;
    }
}

/**
 * Cron job function to process overdue notices
 * Run this daily via cron: php -f /path/to/email-notifications.php
 */
function processOverdueNotices() {
    require_once __DIR__ . '/../config/database.php';
    $db = Database::getInstance();
    $email = new EmailNotification();
    
    // Find overdue loans
    $overdue_loans = $db->fetchAll("
        SELECT l.*, u.name, u.email, b.title, b.author
        FROM loans l
        JOIN users u ON l.user_id = u.id
        JOIN items i ON l.item_id = i.id
        JOIN books b ON i.book_id = b.id
        WHERE l.status = 'active' AND l.due_date < CURDATE()
        AND u.email IS NOT NULL AND u.email != ''
    ");
    
    $count = 0;
    foreach ($overdue_loans as $loan) {
        $user = ['name' => $loan['name'], 'email' => $loan['email']];
        $book = ['title' => $loan['title'], 'author' => $loan['author']];
        
        if ($email->sendOverdueNotice($loan, $user, $book)) {
            $count++;
            // Update notification count
            $db->update('loans', [
                'overdue_notice_count' => ($loan['overdue_notice_count'] ?? 0) + 1,
                'last_notice_date' => date('Y-m-d')
            ], 'id = ?', [$loan['id']]);
        }
    }
    
    return $count;
}

/**
 * Process available reservations
 */
function processAvailableReservations() {
    require_once __DIR__ . '/../config/database.php';
    $db = Database::getInstance();
    $email = new EmailNotification();
    
    // Find pending reservations where items are now available
    $reservations = $db->fetchAll("
        SELECT br.*, b.title, b.author, u.name, u.email
        FROM book_reservations br
        JOIN books b ON br.book_id = b.id
        JOIN users u ON br.user_id = u.id
        WHERE br.status = 'pending' AND br.notified = 0
        AND EXISTS (SELECT 1 FROM items WHERE book_id = br.book_id AND status = 'available')
    ");
    
    $count = 0;
    foreach ($reservations as $res) {
        // Update reservation status
        $db->update('book_reservations', ['status' => 'available', 'notified' => 1], 'id = ?', [$res['id']]);
        
        $user = ['name' => $res['name'], 'email' => $res['email']];
        $book = ['title' => $res['title'], 'author' => $res['author']];
        
        if ($email->sendReservationAvailable($res, $user, $book)) {
            $count++;
        }
    }
    
    return $count;
}

// If run from command line (cron job)
if (php_sapi_name() === 'cli' && isset($argv[0]) && basename($argv[0]) === basename(__FILE__)) {
    echo "Processing overdue notices...\n";
    $overdue_count = processOverdueNotices();
    echo "Sent {$overdue_count} overdue notices.\n";
    
    echo "Processing available reservations...\n";
    $res_count = processAvailableReservations();
    echo "Notified {$res_count} members of available books.\n";
}
