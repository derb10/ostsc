<?php
/**
 * OSTSC Library - Reviews API
 * Handles: GET (list reviews), POST (add review), PUT (update), DELETE
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/LibraryEnhancer.php';

$response = ['success' => false, 'data' => null, 'error' => null];

try {
    $db = Database::getInstance();
    $enhancer = new LibraryEnhancer();
    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'GET':
            $book_id = intval($_GET['book_id'] ?? 0);
            $limit = min(50, intval($_GET['limit'] ?? 10));
            $offset = intval($_GET['offset'] ?? 0);
            
            if (!$book_id) {
                $response['error'] = 'Book ID is required';
                break;
            }
            
            $reviews = $db->fetchAll("
                SELECT br.*, u.name as user_name, u.photo_path as user_photo
                FROM book_reviews br
                JOIN users u ON br.user_id = u.id
                WHERE br.book_id = ? AND br.status = 'approved'
                ORDER BY br.created_at DESC
                LIMIT ? OFFSET ?
            ", [$book_id, $limit, $offset]);
            
            $total = $db->fetchOne(
                "SELECT COUNT(*) as count FROM book_reviews WHERE book_id = ? AND status = 'approved'",
                [$book_id]
            )['count'] ?? 0;
            
            $avgRating = $db->fetchOne(
                "SELECT AVG(rating) as avg, COUNT(*) as count FROM book_reviews WHERE book_id = ? AND status = 'approved'",
                [$book_id]
            );
            
            $response['success'] = true;
            $response['data'] = [
                'reviews' => $reviews,
                'total' => $total,
                'average_rating' => round($avgRating['avg'] ?? 0, 1),
                'rating_count' => $avgRating['count'] ?? 0
            ];
            break;
            
        case 'POST':
            // Require login for posting reviews
            if (!isset($_SESSION['user_id'])) {
                $response['error'] = 'You must be logged in to write a review';
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $book_id = intval($input['book_id'] ?? 0);
            $rating = intval($input['rating'] ?? 0);
            $review_title = trim($input['review_title'] ?? '');
            $review_text = trim($input['review_text'] ?? '');
            
            if (!$book_id) {
                $response['error'] = 'Book ID is required';
                break;
            }
            
            if ($rating < 1 || $rating > 5) {
                $response['error'] = 'Rating must be between 1 and 5';
                break;
            }
            
            // Check if user already reviewed this book
            $existing = $db->fetchOne(
                "SELECT id FROM book_reviews WHERE book_id = ? AND user_id = ?",
                [$book_id, $_SESSION['user_id']]
            );
            
            if ($existing) {
                $response['error'] = 'You have already reviewed this book';
                break;
            }
            
            // Check if user has borrowed this book (verified borrower)
            $hasBorrowed = $db->fetchOne(
                "SELECT l.id FROM loans l 
                 JOIN items i ON l.item_id = i.id 
                 WHERE i.book_id = ? AND l.user_id = ?",
                [$book_id, $_SESSION['user_id']]
            );
            
            $review_id = $db->insert('book_reviews', [
                'book_id' => $book_id,
                'user_id' => $_SESSION['user_id'],
                'rating' => $rating,
                'review_title' => $review_title ?: null,
                'review_text' => $review_text ?: null,
                'is_verified_borrower' => $hasBorrowed ? 1 : 0,
                'is_approved' => 1, // Auto-approve for now
                'status' => 'approved'
            ]);
            
            // Update book rating stats
            $enhancer->updateBookRatingStats($book_id);
            
            // Check for new badges
            $newBadges = $enhancer->checkAndAwardBadges($_SESSION['user_id']);
            
            $response['success'] = true;
            $response['data'] = [
                'review_id' => $review_id,
                'message' => 'Review submitted successfully!',
                'new_badges' => $newBadges
            ];
            break;
            
        case 'PUT':
            if (!isset($_SESSION['user_id'])) {
                $response['error'] = 'You must be logged in';
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $review_id = intval($input['review_id'] ?? 0);
            
            if (!$review_id) {
                $response['error'] = 'Review ID is required';
                break;
            }
            
            // Verify ownership
            $review = $db->fetchOne(
                "SELECT * FROM book_reviews WHERE id = ? AND user_id = ?",
                [$review_id, $_SESSION['user_id']]
            );
            
            if (!$review) {
                $response['error'] = 'Review not found or unauthorized';
                break;
            }
            
            $updateData = [];
            if (isset($input['rating'])) $updateData['rating'] = intval($input['rating']);
            if (isset($input['review_title'])) $updateData['review_title'] = trim($input['review_title']);
            if (isset($input['review_text'])) $updateData['review_text'] = trim($input['review_text']);
            
            if (!empty($updateData)) {
                $db->query(
                    "UPDATE book_reviews SET " . implode(' = ?, ', array_keys($updateData)) . " = ? WHERE id = ?",
                    [...array_values($updateData), $review_id]
                );
                $enhancer->updateBookRatingStats($review['book_id']);
            }
            
            $response['success'] = true;
            $response['data'] = ['message' => 'Review updated successfully'];
            break;
            
        case 'DELETE':
            if (!isset($_SESSION['user_id'])) {
                $response['error'] = 'You must be logged in';
                break;
            }
            
            $review_id = intval($_GET['review_id'] ?? 0);
            
            if (!$review_id) {
                $response['error'] = 'Review ID is required';
                break;
            }
            
            // Verify ownership or admin
            $review = $db->fetchOne(
                "SELECT * FROM book_reviews WHERE id = ?",
                [$review_id]
            );
            
            if (!$review) {
                $response['error'] = 'Review not found';
                break;
            }
            
            if ($review['user_id'] != $_SESSION['user_id'] && !isset($_SESSION['is_admin'])) {
                $response['error'] = 'Unauthorized';
                break;
            }
            
            $db->query("DELETE FROM book_reviews WHERE id = ?", [$review_id]);
            $enhancer->updateBookRatingStats($review['book_id']);
            
            $response['success'] = true;
            $response['data'] = ['message' => 'Review deleted successfully'];
            break;
            
        default:
            $response['error'] = 'Method not allowed';
    }
    
} catch (Exception $e) {
    $response['error'] = 'Server error: ' . $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
