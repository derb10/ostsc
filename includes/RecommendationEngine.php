<?php
/**
 * OSTSC Library - AI Recommendations Engine
 * Collaborative Filtering based on Borrowing Patterns
 */

class RecommendationEngine {
    private $db;
    private $base_url;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->base_url = defined('SITE_URL') ? SITE_URL : 'http://localhost/ostsc';
    }
    
    /**
     * Get personalized recommendations for a user
     */
    public function getRecommendationsForUser($user_id, $limit = 10) {
        $recommendations = [];
        
        // Strategy 1: Books by users with similar borrowing patterns
        $similar_users_recs = $this->getSimilarUsersRecommendations($user_id, $limit);
        
        // Strategy 2: Popular books in user's favorite categories
        $category_recs = $this->getCategoryBasedRecommendations($user_id, $limit);
        
        // Strategy 3: Trending books (frequently borrowed recently)
        $trending_recs = $this->getTrendingBooks($limit);
        
        // Strategy 4: Books similar to books user has borrowed
        $similar_books_recs = $this->getSimilarBooksRecommendations($user_id, $limit);
        
        // Merge and deduplicate
        $all_recs = array_merge($similar_users_recs, $category_recs, $trending_recs, $similar_books_recs);
        $seen = [];
        
        foreach ($all_recs as $rec) {
            if (!isset($seen[$rec['id']])) {
                $seen[$rec['id']] = true;
                $rec['score'] = $rec['score'] ?? 50;
                $rec['reason'] = $rec['reason'] ?? 'Recommended for you';
                $recommendations[] = $rec;
            }
        }
        
        // Sort by score
        usort($recommendations, function($a, $b) {
            return $b['score'] - $a['score'];
        });
        
        return array_slice($recommendations, 0, $limit);
    }
    
    /**
     * Find users with similar borrowing patterns
     */
    private function getSimilarUsersRecommendations($user_id, $limit) {
        $recommendations = [];
        
        // Get user's borrowed books
        $user_books = $this->db->fetchAll("
            SELECT DISTINCT book_id FROM loans 
            WHERE user_id = ? AND status IN ('returned', 'active')
        ", [$user_id]);
        
        if (empty($user_books)) return $recommendations;
        
        $user_book_ids = array_column($user_books, 'book_id');
        $placeholders = implode(',', array_fill(0, count($user_book_ids), '?'));
        
        // Find users who borrowed the same books
        $similar_users = $this->db->fetchAll("
            SELECT user_id, COUNT(*) as common_books
            FROM loans 
            WHERE book_id IN ({$placeholders}) 
            AND user_id != ?
            AND status IN ('returned', 'active')
            GROUP BY user_id
            HAVING common_books >= 2
            ORDER BY common_books DESC
            LIMIT 10
        ", array_merge($user_book_ids, [$user_id]));
        
        if (empty($similar_users)) return $recommendations;
        
        $similar_user_ids = array_column($similar_users, 'user_id');
        $user_placeholders = implode(',', array_fill(0, count($similar_user_ids), '?'));
        
        // Get books borrowed by similar users that user hasn't borrowed
        $recs = $this->db->fetchAll("
            SELECT b.*, c.name as category_name, COUNT(*) as borrow_count,
                'Users who liked similar books also borrowed' as reason
            FROM loans l
            JOIN books b ON l.book_id = b.id
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE l.user_id IN ({$user_placeholders})
            AND l.book_id NOT IN ({$placeholders})
            AND b.opac_visible = 1 AND b.withdrawn = 0
            GROUP BY b.id
            ORDER BY borrow_count DESC, b.average_rating DESC
            LIMIT ?
        ", array_merge($similar_user_ids, $user_book_ids, [$limit]));
        
        foreach ($recs as &$rec) {
            $rec['score'] = min(100, $rec['borrow_count'] * 15 + 30);
            $rec['type'] = 'similar_users';
        }
        
        return $recs;
    }
    
    /**
     * Get recommendations based on user's favorite categories
     */
    private function getCategoryBasedRecommendations($user_id, $limit) {
        // Get user's favorite categories based on borrowing history
        $categories = $this->db->fetchAll("
            SELECT c.id, c.name, COUNT(*) as borrow_count
            FROM loans l
            JOIN books b ON l.book_id = b.id
            JOIN categories c ON b.category_id = c.id
            WHERE l.user_id = ?
            GROUP BY c.id
            ORDER BY borrow_count DESC
            LIMIT 3
        ", [$user_id]);
        
        if (empty($categories)) return [];
        
        $category_ids = array_column($categories, 'id');
        $cat_placeholders = implode(',', array_fill(0, count($category_ids), '?'));
        
        // Get user's borrowed books to exclude
        $borrowed = $this->db->fetchAll("
            SELECT book_id FROM loans WHERE user_id = ? AND book_id IS NOT NULL
        ", [$user_id]);
        $borrowed_ids = array_column($borrowed, 'book_id');
        
        $exclude = '';
        $params = array_merge($category_ids, [$user_id]);
        if (!empty($borrowed_ids)) {
            $exclude_placeholders = implode(',', array_fill(0, count($borrowed_ids), '?'));
            $exclude = "AND b.id NOT IN ({$exclude_placeholders})";
            $params = array_merge($category_ids, $borrowed_ids, [$user_id]);
        }
        
        $recs = $this->db->fetchAll("
            SELECT b.*, c.name as category_name,
                'Popular in your favorite categories' as reason
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.category_id IN ({$cat_placeholders})
            AND b.opac_visible = 1 AND b.withdrawn = 0
            {$exclude}
            ORDER BY b.average_rating DESC, b.is_new_arrival DESC
            LIMIT ?
        ", array_merge($params, [$limit]));
        
        foreach ($recs as &$rec) {
            $rec['score'] = 50 + ($rec['average_rating'] ?? 0) * 10;
            $rec['type'] = 'category';
        }
        
        return $recs;
    }
    
    /**
     * Get trending books (frequently borrowed in last 30 days)
     */
    private function getTrendingBooks($limit) {
        $recs = $this->db->fetchAll("
            SELECT b.*, c.name as category_name, COUNT(*) as recent_borrows,
                'Trending this month' as reason
            FROM loans l
            JOIN books b ON l.book_id = b.id
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE l.loan_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND b.opac_visible = 1 AND b.withdrawn = 0
            GROUP BY b.id
            ORDER BY recent_borrows DESC
            LIMIT ?
        ", [$limit]);
        
        foreach ($recs as &$rec) {
            $rec['score'] = min(100, $rec['recent_borrows'] * 20 + 20);
            $rec['type'] = 'trending';
        }
        
        return $recs;
    }
    
    /**
     * Get books similar to user's previously borrowed books
     */
    private function getSimilarBooksRecommendations($user_id, $limit) {
        // Get categories of books user has borrowed
        $categories = $this->db->fetchAll("
            SELECT DISTINCT b.category_id
            FROM loans l
            JOIN books b ON l.book_id = b.id
            WHERE l.user_id = ?
        ", [$user_id]);
        
        if (empty($categories)) return [];
        
        $category_ids = array_column($categories, 'category_id');
        $cat_placeholders = implode(',', array_fill(0, count($category_ids), '?'));
        
        // Get same author books user hasn't borrowed
        $recs = $this->db->fetchAll("
            SELECT DISTINCT b.*, c.name as category_name,
                'More by authors you enjoy' as reason
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.author IN (
                SELECT DISTINCT b2.author 
                FROM loans l2 
                JOIN books b2 ON l2.book_id = b2.id 
                WHERE l2.user_id = ? AND b2.author != ''
            )
            AND b.id NOT IN (SELECT book_id FROM loans WHERE user_id = ?)
            AND b.opac_visible = 1 AND b.withdrawn = 0
            ORDER BY b.average_rating DESC
            LIMIT ?
        ", array_merge([$user_id], [$user_id], [$limit]));
        
        foreach ($recs as &$rec) {
            $rec['score'] = 60 + ($rec['average_rating'] ?? 0) * 8;
            $rec['type'] = 'author';
        }
        
        return $recs;
    }
    
    /**
     * Get "Because you borrowed X" recommendations
     */
    public function getRecommendationsForBook($book_id, $limit = 6) {
        $book = $this->db->fetchOne("SELECT * FROM books WHERE id = ?", [$book_id]);
        if (!$book) return [];
        
        $recommendations = [];
        
        // Same category
        $same_cat = $this->db->fetchAll("
            SELECT b.*, c.name as category_name,
                'Same category' as reason
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.category_id = ? AND b.id != ?
            AND b.opac_visible = 1 AND b.withdrawn = 0
            ORDER BY b.average_rating DESC
            LIMIT ?
        ", [$book['category_id'], $book_id, ceil($limit / 2)]);
        
        foreach ($same_cat as &$rec) {
            $rec['score'] = 70;
            $rec['type'] = 'category';
        }
        $recommendations = array_merge($recommendations, $same_cat);
        
        // Similar authors
        if (!empty($book['author'])) {
            $same_author = $this->db->fetchAll("
                SELECT b.*, c.name as category_name,
                    'More by this author' as reason
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.id
                WHERE b.author LIKE ? AND b.id != ?
                AND b.opac_visible = 1 AND b.withdrawn = 0
                ORDER BY b.average_rating DESC
                LIMIT ?
            ", ['%' . $book['author'] . '%', $book_id, ceil($limit / 2)]);
            
            foreach ($same_author as &$rec) {
                $rec['score'] = 80;
                $rec['type'] = 'author';
            }
            $recommendations = array_merge($recommendations, $same_author);
        }
        
        // Borrowed together often
        $borrowed_together = $this->db->fetchAll("
            SELECT b.*, c.name as category_name,
                'Often borrowed together' as reason
            FROM (
                SELECT l2.book_id, COUNT(*) as co_count
                FROM loans l1
                JOIN loans l2 ON l1.user_id = l2.user_id AND l1.book_id != l2.book_id
                WHERE l1.book_id = ?
                GROUP BY l2.book_id
                ORDER BY co_count DESC
            ) co
            JOIN books b ON co.book_id = b.id
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.opac_visible = 1 AND b.withdrawn = 0
            LIMIT ?
        ", [$book_id, ceil($limit / 3)]);
        
        foreach ($borrowed_together as &$rec) {
            $rec['score'] = 90;
            $rec['type'] = 'frequently_together';
        }
        $recommendations = array_merge($recommendations, $borrowed_together);
        
        return array_slice($recommendations, 0, $limit);
    }
    
    /**
     * Get "New Arrivals" in user's favorite categories
     */
    public function getNewArrivalsForUser($user_id, $limit = 10) {
        $categories = $this->db->fetchAll("
            SELECT c.id
            FROM loans l
            JOIN books b ON l.book_id = b.id
            JOIN categories c ON b.category_id = c.id
            WHERE l.user_id = ?
            GROUP BY c.id
            ORDER BY COUNT(*) DESC
            LIMIT 2
        ", [$user_id]);
        
        if (empty($categories)) {
            return $this->db->fetchAll("
                SELECT b.*, c.name as category_name
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.id
                WHERE b.is_new_arrival = 1 AND b.opac_visible = 1
                ORDER BY b.created_at DESC LIMIT ?
            ", [$limit]);
        }
        
        $category_ids = array_column($categories, 'id');
        $placeholders = implode(',', array_fill(0, count($category_ids), '?'));
        
        return $this->db->fetchAll("
            SELECT b.*, c.name as category_name
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.is_new_arrival = 1 
            AND b.opac_visible = 1 AND b.withdrawn = 0
            ORDER BY FIELD(b.category_id, {$placeholders}) DESC, b.created_at DESC
            LIMIT ?
        ", array_merge($category_ids, [$limit]));
    }
    
    /**
     * Add recommendation scores to book list
     */
    public function addScoresToBooks($books, $user_id = null) {
        foreach ($books as &$book) {
            $book['score'] = $this->calculateBookScore($book);
            $book['cover_image_url'] = !empty($book['cover_image']) 
                ? $book['cover_image'] 
                : "https://covers.openlibrary.org/b/isbn/{$book['isbn']}-M.jpg";
        }
        usort($books, fn($a, $b) => $b['score'] - $a['score']);
        return $books;
    }
    
    /**
     * Calculate a score for a book based on various factors
     */
    private function calculateBookScore($book) {
        $score = 50;
        
        // Rating contribution
        $rating = floatval($book['average_rating'] ?? 0);
        $score += $rating * 8;
        
        // Review count (popularity signal)
        $reviews = intval($book['review_count'] ?? 0);
        $score += min(20, $reviews * 2);
        
        // New arrival bonus
        if (!empty($book['is_new_arrival'])) {
            $score += 15;
        }
        
        // Featured bonus
        if (!empty($book['is_featured'])) {
            $score += 10;
        }
        
        // Availability bonus (if copies available)
        $available = intval($book['available_count'] ?? 0);
        if ($available > 0) {
            $score += 5;
        }
        
        return min(100, $score);
    }
}
