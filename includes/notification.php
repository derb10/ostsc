<?php
/**
 * Notification Helper Class for OSTSC Library
 * Handles in-app notifications to users
 */

class Notification {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create a notification for a user
     */
    public function create($user_id, $title, $message, $type = 'info', $link = null) {
        $data = [
            'user_id' => $user_id,
            'title' => trim($title),
            'message' => trim($message),
            'type' => $type,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        if ($link) {
            $data['link'] = $link;
        }
        
        return $this->db->insert('notifications', $data);
    }
    
    /**
     * Create notification for multiple users
     */
    public function createBulk($user_ids, $title, $message, $type = 'info', $link = null) {
        $count = 0;
        foreach ($user_ids as $user_id) {
            if ($this->create($user_id, $title, $message, $type, $link)) {
                $count++;
            }
        }
        return $count;
    }
    
    /**
     * Create notification for all members
     */
    public function createForAllMembers($title, $message, $type = 'info', $link = null) {
        $users = $this->db->fetchAll("SELECT id FROM users WHERE role = 'member' AND status = 'active'");
        $user_ids = array_column($users, 'id');
        return $this->createBulk($user_ids, $title, $message, $type, $link);
    }
    
    /**
     * Create notification for all users (including staff)
     */
    public function createForAllUsers($title, $message, $type = 'system', $link = null) {
        $users = $this->db->fetchAll("SELECT id FROM users WHERE status = 'active'");
        $user_ids = array_column($users, 'id');
        return $this->createBulk($user_ids, $title, $message, $type, $link);
    }
    
    /**
     * Get unread count for a user
     */
    public function getUnreadCount($user_id) {
        $result = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0",
            [$user_id]
        );
        return $result['count'] ?? 0;
    }
    
    /**
     * Get notifications for a user
     */
    public function getForUser($user_id, $limit = 20, $offset = 0) {
        return $this->db->fetchAll(
            "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$user_id, $limit, $offset]
        );
    }
    
    /**
     * Get unread notifications for a user
     */
    public function getUnreadForUser($user_id, $limit = 10) {
        return $this->db->fetchAll(
            "SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT ?",
            [$user_id, $limit]
        );
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead($notification_id, $user_id) {
        return $this->db->update(
            'notifications',
            ['is_read' => 1],
            'id = ? AND user_id = ?',
            [$notification_id, $user_id]
        );
    }
    
    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead($user_id) {
        return $this->db->update(
            'notifications',
            ['is_read' => 1],
            'user_id = ? AND is_read = 0',
            [$user_id]
        );
    }
    
    /**
     * Delete a notification
     */
    public function delete($notification_id, $user_id) {
        return $this->db->delete(
            'notifications',
            'id = ? AND user_id = ?',
            [$notification_id, $user_id]
        );
    }
    
    /**
     * Delete old read notifications (cleanup)
     */
    public function cleanupOld($days = 30) {
        $cutoff = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        return $this->db->query(
            "DELETE FROM notifications WHERE is_read = 1 AND created_at < ?",
            [$cutoff]
        );
    }
    
    /**
     * Create overdue notification
     */
    public function notifyOverdue($loan, $user, $book) {
        $days_overdue = floor((time() - strtotime($loan['due_date'])) / (60 * 60 * 24));
        
        return $this->create(
            $user['id'],
            "📚 Book Overdue",
            "Your book \"{$book['title']}\" is {$days_overdue} days overdue. Please return it as soon as possible.",
            'overdue',
            '/ostsc/my-account.php'
        );
    }
    
    /**
     * Create due reminder notification
     */
    public function notifyDueSoon($loan, $user, $book, $days_until) {
        return $this->create(
            $user['id'],
            "⏰ Book Due Soon",
            "Your book \"{$book['title']}\" is due in {$days_until} day(s).",
            'info',
            '/ostsc/my-account.php'
        );
    }
    
    /**
     * Create welcome notification for new user
     */
    public function notifyWelcome($user) {
        return $this->create(
            $user['id'],
            "🎉 Welcome to Oromia Science Cafe Library!",
            "Welcome, {$user['name']}! Your library account is now active. Start exploring our collection!",
            'info',
            '/ostsc/opac.php'
        );
    }
    
    /**
     * Create reservation available notification
     */
    public function notifyReservationAvailable($user_id, $book_title) {
        return $this->create(
            $user_id,
            "📖 Reserved Book Available",
            "The book \"{$book_title}\" you reserved is now available for pickup!",
            'reservation',
            '/ostsc/my-reservations.php'
        );
    }
    
    /**
     * Create room reservation confirmation
     */
    public function notifyRoomReservation($user_id, $room_name, $date, $time) {
        return $this->create(
            $user_id,
            "🏢 Room Reservation Confirmed",
            "Your reservation for {$room_name} on " . date('M d, Y', strtotime($date)) . " at {$time} has been confirmed.",
            'info',
            '/ostsc/my-reservations.php'
        );
    }
    
    /**
     * Create fine notification
     */
    public function notifyFine($user_id, $amount, $reason) {
        return $this->create(
            $user_id,
            "💰 Fine Applied",
            "A fine of {$amount} ETB has been applied to your account. Reason: {$reason}",
            'warning',
            '/ostsc/my-account.php'
        );
    }
    
    /**
     * Create announcement notification
     */
    public function notifyAnnouncement($title, $content) {
        return $this->createForAllMembers($title, $content, 'system', '/ostsc/');
    }
    
    /**
     * Create event reminder notification
     */
    public function notifyEventReminder($user_id, $event_title, $event_date) {
        return $this->create(
            $user_id,
            "📅 Event Reminder",
            "Reminder: \"{$event_title}\" is happening on " . date('M d, Y', strtotime($event_date)),
            'info',
            '/ostsc/events.php'
        );
    }
}

/**
 * Process due date reminders - run via cron or on page load
 */
function processDueReminders() {
    require_once __DIR__ . '/../config/database.php';
    $db = Database::getInstance();
    $notification = new Notification();
    
    $reminder_days = [1, 3, 7];
    
    foreach ($reminder_days as $days) {
        $target_date = date('Y-m-d', strtotime("+{$days} days"));
        
        $loans = $db->fetchAll("
            SELECT l.*, u.id as user_id, u.name as user_name, b.title, b.author
            FROM loans l
            JOIN users u ON l.user_id = u.id
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            WHERE l.status = 'active' AND l.due_date = ?
            AND NOT EXISTS (
                SELECT 1 FROM notifications n 
                WHERE n.user_id = l.user_id 
                AND n.title LIKE '%due in {$days} day%'
                AND n.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
            )
        ", [$target_date]);
        
        foreach ($loans as $loan) {
            $notification->notifyDueSoon($loan, ['id' => $loan['user_id'], 'name' => $loan['user_name']], ['title' => $loan['title']], $days);
        }
    }
    
    return count($loans ?? []);
}

/**
 * Process overdue notifications - run via cron or on page load
 */
function processOverdueNotifications() {
    require_once __DIR__ . '/../config/database.php';
    $db = Database::getInstance();
    $notification = new Notification();
    
    $overdue_loans = $db->fetchAll("
        SELECT l.*, u.id as user_id, u.name as user_name, b.title, b.author
        FROM loans l
        JOIN users u ON l.user_id = u.id
        JOIN items i ON l.item_id = i.id
        JOIN books b ON i.book_id = b.id
        WHERE l.status = 'active' AND l.due_date < CURDATE()
        AND NOT EXISTS (
            SELECT 1 FROM notifications n 
            WHERE n.user_id = l.user_id 
            AND n.title LIKE '%Overdue%'
            AND n.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
        )
    ");
    
    $count = 0;
    foreach ($overdue_loans as $loan) {
        $notification->notifyOverdue($loan, ['id' => $loan['user_id'], 'name' => $loan['user_name']], ['title' => $loan['title']]);
        $count++;
    }
    
    return $count;
}
?>
