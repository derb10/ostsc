<?php
class SMSNotification {
    private $apiKey;
    private $senderId;
    private $enabled = false;
    
    public function __construct() {
        $this->apiKey = defined('SMS_API_KEY') ? SMS_API_KEY : '';
        $this->senderId = defined('SMS_SENDER_ID') ? SMS_SENDER_ID : 'OSTSC';
        $this->enabled = !empty($this->apiKey);
    }
    
    public function isEnabled() {
        return $this->enabled;
    }
    
    public function send($phone, $message) {
        if (!$this->enabled) {
            return ['success' => false, 'error' => 'SMS service not configured'];
        }
        
        $phone = $this->formatPhone($phone);
        
        if (!$phone) {
            return ['success' => false, 'error' => 'Invalid phone number'];
        }
        
        return $this->sendSMS($phone, $message);
    }
    
    private function formatPhone($phone) {
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        if (substr($phone, 0, 3) === '+251') {
            return $phone;
        } elseif (substr($phone, 0, 2) === '01') {
            return '+251' . substr($phone, 1);
        } elseif (substr($phone, 0, 4) === '2511') {
            return '+' . $phone;
        } elseif (substr($phone, 0, 3) === '251') {
            return '+' . $phone;
        }
        
        return null;
    }
    
    private function sendSMS($phone, $message) {
        $url = 'https://api.semicolonapps.com/api/sms/send';
        
        $data = [
            'api_key' => $this->apiKey,
            'sender_id' => $this->senderId,
            'phone' => $phone,
            'message' => $message
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200 && $response) {
            return ['success' => true, 'response' => json_decode($response, true)];
        }
        
        return ['success' => false, 'error' => 'Failed to send SMS'];
    }
    
    public function sendLoanReminder($member, $loan) {
        if (empty($member['phone'])) {
            return ['success' => false, 'error' => 'No phone number'];
        }
        
        $message = "OSTSC Library Reminder: Your book '" . $loan['title'] . "' is due on " . 
                   date('M d, Y', strtotime($loan['due_date'])) . ". Please return on time to avoid fines.";
        
        return $this->send($member['phone'], $message);
    }
    
    public function sendOverdueNotice($member, $loan, $fine) {
        if (empty($member['phone'])) {
            return ['success' => false, 'error' => 'No phone number'];
        }
        
        $days = (strtotime('now') - strtotime($loan['due_date'])) / (60 * 60 * 24);
        $message = "OSTSC Library: Your book '" . $loan['title'] . "' is " . 
                   floor($days) . " days overdue. Please return immediately. Fine: " . 
                   number_format($fine, 2) . " ETB";
        
        return $this->send($member['phone'], $message);
    }
    
    public function sendReservationConfirmation($member, $room, $reservation) {
        if (empty($member['phone'])) {
            return ['success' => false, 'error' => 'No phone number'];
        }
        
        $message = "OSTSC Library: Your reservation for " . $room['name'] . " on " . 
                   date('M d', strtotime($reservation['date'])) . " from " . 
                   $reservation['start'] . " to " . $reservation['end'] . " is confirmed.";
        
        return $this->send($member['phone'], $message);
    }
    
    public function sendWelcomeMessage($member) {
        if (empty($member['phone'])) {
            return ['success' => false, 'error' => 'No phone number'];
        }
        
        $message = "Welcome to OSTSC Library! Your membership is now active. " . 
                   "Card Number: " . ($member['card_number'] ?? 'N/A') . ". " . 
                   "Visit us at Adama, Oromia.";
        
        return $this->send($member['phone'], $message);
    }
    
    public function queueNotification($userId, $type, $message, $data = []) {
        global $db;
        
        if (!$db) {
            require_once __DIR__ . '/database.php';
            $db = Database::getInstance();
        }
        
        $db->insert('notification_queue', [
            'user_id' => $userId,
            'type' => $type,
            'message' => $message,
            'data' => json_encode($data),
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        return ['success' => true];
    }
    
    public function processQueue() {
        global $db;
        
        if (!$db) {
            require_once __DIR__ . '/database.php';
            $db = Database::getInstance();
        }
        
        $pending = $db->fetchAll("SELECT * FROM notification_queue WHERE status = 'pending' LIMIT 100");
        
        $processed = 0;
        foreach ($pending as $notification) {
            $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$notification['user_id']]);
            
            if ($user && !empty($user['phone'])) {
                $result = $this->send($user['phone'], $notification['message']);
                
                $db->update('notification_queue', 
                    ['status' => $result['success'] ? 'sent' : 'failed'],
                    'id = ?',
                    [$notification['id']]
                );
                
                if ($result['success']) {
                    $processed++;
                }
            } else {
                $db->update('notification_queue',
                    ['status' => 'no_phone'],
                    'id = ?',
                    [$notification['id']]
                );
            }
        }
        
        return ['processed' => $processed, 'total' => count($pending)];
    }
}
