<?php
/**
 * OSTSC Library - Chatbot API
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/VirtualLibrarian.php';

$response = ['success' => false, 'reply' => '', 'type' => 'error'];

try {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $message = trim($input['message'] ?? '');
    $session_id = $input['session_id'] ?? session_id();
    $user_id = $_SESSION['user_id'] ?? null;
    
    if (empty($message)) {
        $response['reply'] = "Please send a message.";
        echo json_encode($response);
        exit;
    }
    
    $librarian = new VirtualLibrarian();
    $result = $librarian->chat($message, $user_id, $session_id);
    
    $response['success'] = true;
    $response['reply'] = $result['reply'];
    $response['type'] = $result['type'];
    $response['session_id'] = $session_id;
    
    if (isset($result['books'])) {
        $response['books'] = $result['books'];
    }
    if (isset($result['suggestion'])) {
        $response['suggestion'] = $result['suggestion'];
    }
    
} catch (Exception $e) {
    $response['reply'] = "I'm having trouble understanding right now. Please try again.";
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
