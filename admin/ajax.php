<?php
require_once '../config/config.php';
require_once '../config/session.php';
requireAdmin();

require_once '../config/database.php';
$db = Database::getInstance();

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'toggle_status':
        $id = intval($_POST['id']);
        $table = preg_replace('/[^a-z_]/', '', $_POST['table']);
        $field = preg_replace('/[^a-z_]/', '', $_POST['field']);
        $value = intval($_POST['value']);
        
        $allowed_tables = ['books', 'users', 'events', 'rooms', 'announcements', 'acquisitions', 'digital_collections'];
        if (in_array($table, $allowed_tables)) {
            $db->update($table, [$field => $value], 'id = ?', [$id]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid table']);
        }
        break;
        
    case 'get_book_details':
        $id = intval($_POST['id']);
        $book = $db->fetchOne("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE b.id = ?", [$id]);
        echo json_encode($book);
        break;
        
    case 'search_books':
        $term = $_POST['term'] ?? '';
        $books = $db->fetchAll("SELECT b.id, b.title, b.author, i.barcode FROM books b LEFT JOIN items i ON b.id = i.book_id WHERE b.title LIKE ? OR b.author LIKE ? LIMIT 10", ["%{$term}%", "%{$term}%"]);
        echo json_encode($books);
        break;
        
    case 'search_members':
        $term = $_POST['term'] ?? '';
        $members = $db->fetchAll("SELECT id, name, email, card_number FROM users WHERE role = 'member' AND (name LIKE ? OR email LIKE ? OR card_number LIKE ?) LIMIT 10", ["%{$term}%", "%{$term}%", "%{$term}%"]);
        echo json_encode($members);
        break;
        
    case 'get_available_items':
        $book_id = intval($_POST['book_id']);
        $items = $db->fetchAll("SELECT * FROM items WHERE book_id = ? AND status = 'available'", [$book_id]);
        echo json_encode($items);
        break;
        
    case 'check_overdue':
        $db->query("UPDATE loans SET status = 'overdue' WHERE status = 'active' AND due_date < CURDATE()");
        $overdue_count = $db->fetchOne("SELECT COUNT(*) as count FROM loans WHERE status = 'overdue'")['count'];
        echo json_encode(['success' => true, 'overdue_count' => $overdue_count]);
        break;
        
    case 'log_action':
        $user_id = $_SESSION['user_id'] ?? null;
        $action_name = preg_replace('/[^a-z_]/', '', $_POST['action_name'] ?? '');
        $table_name = preg_replace('/[^a-z_]/', '', $_POST['table_name'] ?? '');
        $record_id = intval($_POST['record_id'] ?? 0);
        $details = $_POST['details'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        
        $db->insert('audit_log', [
            'user_id' => $user_id,
            'action' => $action_name,
            'table_name' => $table_name,
            'record_id' => $record_id,
            'details' => $details,
            'ip_address' => $ip
        ]);
        echo json_encode(['success' => true]);
        break;
        
    case 'get_loan_details':
        $id = intval($_POST['id']);
        $loan = $db->fetchOne("SELECT l.*, b.title, u.name as user_name, i.barcode 
            FROM loans l 
            JOIN items i ON l.item_id = i.id 
            JOIN books b ON i.book_id = b.id 
            JOIN users u ON l.user_id = u.id 
            WHERE l.id = ?", [$id]);
        echo json_encode($loan);
        break;
        
    case 'renew_loan':
        $id = intval($_POST['id']);
        $loan = $db->fetchOne("SELECT * FROM loans WHERE id = ?", [$id]);
        
        $max_renewals = intval($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'max_renewal_count'")['setting_value'] ?? 2);
        $loan_duration = intval($db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'loan_duration_days'")['setting_value'] ?? 14);
        
        if ($loan['renewal_count'] >= $max_renewals) {
            echo json_encode(['success' => false, 'error' => 'Maximum renewals reached']);
        } else {
            $new_due = date('Y-m-d', strtotime($loan['due_date'] . " +{$loan_duration} days"));
            $db->update('loans', [
                'due_date' => $new_due,
                'renewal_count' => $loan['renewal_count'] + 1
            ], 'id = ?', [$id]);
            echo json_encode(['success' => true, 'new_due' => $new_due]);
        }
        break;
        
    case 'get_member_loans':
        $user_id = intval($_POST['user_id']);
        $loans = $db->fetchAll("SELECT l.*, b.title, i.barcode 
            FROM loans l 
            JOIN items i ON l.item_id = i.id 
            JOIN books b ON i.book_id = b.id 
            WHERE l.user_id = ? AND l.status = 'active'", [$user_id]);
        echo json_encode($loans);
        break;
        
    case 'mark_notification_read':
        $id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($id > 0) {
            $db->update('notifications', ['is_read' => 1], 'id = ? AND user_id = ?', [$id, $_SESSION['user_id']]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid notification ID']);
        }
        break;
        
    case 'mark_all_notifications_read':
        $db->update('notifications', ['is_read' => 1], 'user_id = ? AND is_read = 0', [$_SESSION['user_id']]);
        echo json_encode(['success' => true]);
        break;
        
    case 'get_unread_notification_count':
        $count = $db->fetchOne("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0", [$_SESSION['user_id']])['count'];
        echo json_encode(['count' => $count]);
        break;
        
    default:
        echo json_encode(['error' => 'Unknown action']);
}
?>
