<?php
/**
 * OSTSC Library Enhancer Class
 * Handles: Google Books API, OpenLibrary API, ISBN Auto-fill, Cover Images, Search Suggestions
 * Completely non-breaking - uses existing database methods
 */

class LibraryEnhancer {
    private $db;
    private $base_url;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->base_url = defined('SITE_URL') ? SITE_URL : 'http://localhost/ostsc';
    }
    
    /**
     * Clean cache older than 7 days
     */
    public function cleanExpiredCache() {
        try {
            $this->db->query("DELETE FROM api_cache WHERE expires_at < NOW()");
            $this->db->query("DELETE FROM search_suggestions WHERE is_active = 0 AND updated_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
        } catch (Exception $e) {
            // Silently fail
        }
    }
    
    /**
     * Get cached API data
     */
    private function getCachedData($key, $type = 'google_books') {
        try {
            $row = $this->db->fetchOne(
                "SELECT cache_value FROM api_cache WHERE cache_key = ? AND cache_type = ? AND expires_at > NOW()",
                [$key, $type]
            );
            if ($row && $row['cache_value']) {
                $data = json_decode($row['cache_value'], true);
                if ($data !== null) return $data;
            }
        } catch (Exception $e) {
            // Cache miss or error
        }
        return null;
    }
    
    /**
     * Store API data in cache
     */
    private function setCacheData($key, $data, $type = 'google_books', $hours = 168) {
        try {
            $this->db->query(
                "INSERT INTO api_cache (cache_key, cache_value, cache_type, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR))
                 ON DUPLICATE KEY UPDATE cache_value = VALUES(cache_value), expires_at = VALUES(expires_at)",
                [$key, json_encode($data), $type, $hours]
            );
        } catch (Exception $e) {
            // Cache write failed
        }
    }
    
    /**
     * Fetch book data from Google Books API
     */
    public function fetchFromGoogleBooks($isbn) {
        $isbn = $this->normalizeISBN($isbn);
        $cacheKey = 'google_books_' . $isbn;
        
        // Check cache first
        $cached = $this->getCachedData($cacheKey, 'google_books');
        if ($cached !== null) return $cached;
        
        $result = null;
        $url = "https://www.googleapis.com/books/v1/volumes?q=isbn:{$isbn}";
        
        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'ignore_errors' => true
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response) {
            $data = json_decode($response, true);
            if (isset($data['items']) && count($data['items']) > 0) {
                $book = $data['items'][0]['volumeInfo'];
                $result = [
                    'title' => $book['title'] ?? '',
                    'author' => isset($book['authors']) ? implode(', ', $book['authors']) : '',
                    'publisher' => $book['publisher'] ?? '',
                    'publish_year' => isset($book['publishedDate']) ? (int)substr($book['publishedDate'], 0, 4) : null,
                    'description' => $book['description'] ?? '',
                    'page_count' => $book['pageCount'] ?? null,
                    'language' => strtoupper($book['language'] ?? 'EN'),
                    'isbn' => $isbn,
                    'cover_url' => $book['imageLinks']['thumbnail'] ?? ($book['imageLinks']['smallThumbnail'] ?? ''),
                    'subtitle' => $book['subtitle'] ?? '',
                    'categories' => $book['categories'] ?? [],
                    'source' => 'google_books'
                ];
            }
        }
        
        // Cache the result (even if null, cache the miss)
        $this->setCacheData($cacheKey, $result, 'google_books', 168); // 7 days
        
        return $result;
    }
    
    /**
     * Fetch cover from OpenLibrary by ISBN
     */
    public function fetchOpenLibraryCover($isbn) {
        $isbn = $this->normalizeISBN($isbn);
        if (empty($isbn)) return null;
        
        $cacheKey = 'ol_cover_' . $isbn;
        $cached = $this->getCachedData($cacheKey, 'openlibrary');
        if ($cached !== null) return $cached;
        
        // Return M size URL directly - let img tag handle 404
        $result = "https://covers.openlibrary.org/b/isbn/{$isbn}-M.jpg";
        
        $this->setCacheData($cacheKey, $result, 'openlibrary', 336); // 14 days
        return $result;
    }
    
    /**
     * Fetch book metadata from OpenLibrary API
     */
    public function fetchFromOpenLibrary($isbn) {
        $isbn = $this->normalizeISBN($isbn);
        $cacheKey = 'ol_meta_' . $isbn;
        
        $cached = $this->getCachedData($cacheKey, 'openlibrary');
        if ($cached !== null) return $cached;
        
        $result = null;
        $url = "https://openlibrary.org/api/books?bibkeys=ISBN:{$isbn}&format=json&jscmd=data";
        
        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'ignore_errors' => true
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response) {
            $data = json_decode($response, true);
            $key = 'ISBN:' . $isbn;
            if (isset($data[$key])) {
                $book = $data[$key];
                $result = [
                    'title' => $book['title'] ?? '',
                    'author' => isset($book['authors'][0]['name']) ? $book['authors'][0]['name'] : '',
                    'publisher' => $book['publishers'][0]['name'] ?? '',
                    'publish_year' => $book['publish_date'] ? (int)preg_replace('/[^0-9]/', '', $book['publish_date']) : null,
                    'cover_url' => $book['cover']['medium'] ?? ($book['cover']['small'] ?? ''),
                    'page_count' => $book['number_of_pages'] ?? null,
                    'source' => 'openlibrary'
                ];
            }
        }
        
        $this->setCacheData($cacheKey, $result, 'openlibrary', 168);
        return $result;
    }
    
    /**
     * Fetch from ISBNdb (free tier available)
     */
    public function fetchFromISBNdb($isbn) {
        $isbn = $this->normalizeISBN($isbn);
        $cacheKey = 'isbn_db_' . $isbn;
        
        $cached = $this->getCachedData($cacheKey, 'isbn_api');
        if ($cached !== null) return $cached;
        
        // ISBNdb free tier - using demo key
        $url = "https://api.isbndb.com/book/{$isbn}";
        
        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'ignore_errors' => true,
                'header' => "Authorization: demo\r\n"
            ]
        ]);
        
        $result = null;
        $response = @file_get_contents($url, false, $context);
        
        if ($response) {
            $data = json_decode($response, true);
            if (isset($data['book'])) {
                $book = $data['book'];
                $result = [
                    'title' => $book['title'] ?? '',
                    'author' => isset($book['authors'][0]) ? $book['authors'][0] : '',
                    'publisher' => $book['publisher'] ?? '',
                    'publish_year' => $book['date_published'] ? (int)substr($book['date_published'], 0, 4) : null,
                    'isbn' => $isbn,
                    'source' => 'isbn_db'
                ];
            }
        }
        
        $this->setCacheData($cacheKey, $result, 'isbn_api', 168);
        return $result;
    }
    
    /**
     * Auto-fill book data by ISBN - tries all sources
     */
    public function autofillByISBN($isbn) {
        $isbn = $this->normalizeISBN($isbn);
        if (empty($isbn)) return null;
        
        // Try Google Books first (most comprehensive)
        $data = $this->fetchFromGoogleBooks($isbn);
        
        // If no cover from Google, try OpenLibrary
        if ($data && empty($data['cover_url'])) {
            $olCover = $this->fetchOpenLibraryCover($isbn);
            if ($olCover) {
                $data['cover_url'] = $olCover;
            }
        }
        
        return $data;
    }
    
    /**
     * Get cover image URL for a book (tries cached, then fetches)
     */
    public function getCoverImage($book) {
        // If already has a cover, return it
        if (!empty($book['cover_image'])) {
            return $book['cover_image'];
        }
        if (!empty($book['cover_image_url'])) {
            return $book['cover_image_url'];
        }
        
        // Try to fetch from OpenLibrary (free, no API key)
        $isbn = $book['isbn'] ?? '';
        if ($isbn) {
            $cover = $this->fetchOpenLibraryCover($isbn);
            if ($cover) {
                return $cover;
            }
        }
        
        // Try Google Books cover
        if ($isbn) {
            $gb = $this->fetchFromGoogleBooks($isbn);
            if ($gb && !empty($gb['cover_url'])) {
                return $gb['cover_url'];
            }
        }
        
        return null;
    }
    
    /**
     * Normalize ISBN (remove dashes, spaces)
     */
    public function normalizeISBN($isbn) {
        return preg_replace('/[^0-9X]/', '', trim($isbn));
    }
    
    /**
     * Get "Did You Mean" suggestion using phonetic matching
     */
    public function getSearchSuggestion($term) {
        if (strlen($term) < 3) return null;
        
        $term = trim(mb_strtolower($term));
        
        // Check if we already have a suggestion
        $existing = $this->db->fetchOne(
            "SELECT suggested_term FROM search_suggestions 
             WHERE original_term = ? AND is_active = 1 
             ORDER BY search_count DESC LIMIT 1",
            [$term]
        );
        if ($existing) return $existing['suggested_term'];
        
        // Search in authors
        $authors = $this->db->fetchAll(
            "SELECT author as term FROM books WHERE author IS NOT NULL AND author != '' GROUP BY author"
        );
        
        // Search in titles
        $titles = $this->db->fetchAll(
            "SELECT title as term FROM books WHERE withdrawn = 0"
        );
        
        $allTerms = array_merge(
            array_map(fn($a) => mb_strtolower($a['term']), $authors),
            array_map(fn($t) => mb_strtolower($t['term']), $titles)
        );
        
        $bestMatch = null;
        $bestScore = PHP_INT_MAX;
        
        foreach ($allTerms as $existingTerm) {
            if (empty($existingTerm)) continue;
            
            $score = levenshtein($term, $existingTerm);
            
            // Only suggest if similar enough (within 30% of length, max distance 3)
            $threshold = max(3, strlen($term) * 0.3);
            
            if ($score < $bestScore && $score <= $threshold) {
                $bestScore = $score;
                $bestMatch = $existingTerm;
            }
        }
        
        if ($bestMatch && $bestMatch !== $term) {
            // Save the suggestion for future use
            try {
                $this->db->query(
                    "INSERT INTO search_suggestions (original_term, suggested_term, search_count, success_count) 
                     VALUES (?, ?, 1, 0)
                     ON DUPLICATE KEY UPDATE search_count = search_count + 1",
                    [$term, $bestMatch]
                );
            } catch (Exception $e) {
                // Ignore
            }
            return ucwords($bestMatch);
        }
        
        return null;
    }
    
    /**
     * Track search query for analytics
     */
    public function trackSearch($term, $resultCount, $userId = null, $searchType = 'quick', $filters = []) {
        try {
            $this->db->insert('search_queries', [
                'search_term' => trim($term),
                'result_count' => $resultCount,
                'user_id' => $userId,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'search_type' => $searchType,
                'filters_used' => !empty($filters) ? json_encode($filters) : null
            ]);
            
            // Update suggestion success rate
            if ($resultCount > 0 && strlen($term) >= 3) {
                $this->db->query(
                    "UPDATE search_suggestions SET success_count = success_count + 1 
                     WHERE suggested_term = ? AND is_active = 1",
                    [mb_strtolower(trim($term))]
                );
            }
        } catch (Exception $e) {
            // Silently fail tracking
        }
    }
    
    /**
     * Get related/similar books
     */
    public function getRelatedBooks($bookId, $limit = 5) {
        $book = $this->db->fetchOne("SELECT * FROM books WHERE id = ?", [$bookId]);
        if (!$book) return [];
        
        $related = [];
        
        // 1. Same author
        if (!empty($book['author'])) {
            $sameAuthor = $this->db->fetchAll(
                "SELECT b.*, c.name as cat_name,
                    (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail,
                    (SELECT COUNT(*) FROM items WHERE book_id = b.id) as total_items
                 FROM books b 
                 LEFT JOIN categories c ON b.category_id = c.id
                 WHERE b.author LIKE ? AND b.id != ? AND b.withdrawn = 0
                 ORDER BY b.created_at DESC LIMIT ?",
                ['%' . $book['author'] . '%', $bookId, $limit]
            );
            foreach ($sameAuthor as $b) $related[$b['id']] = $b;
        }
        
        // 2. Same category
        if ($book['category_id']) {
            $sameCategory = $this->db->fetchAll(
                "SELECT b.*, c.name as cat_name,
                    (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail,
                    (SELECT COUNT(*) FROM items WHERE book_id = b.id) as total_items
                 FROM books b 
                 LEFT JOIN categories c ON b.category_id = c.id
                 WHERE b.category_id = ? AND b.id != ? AND b.withdrawn = 0 AND b.id NOT IN (" . 
                 (empty($related) ? "0" : implode(',', array_keys($related))) . ")
                 ORDER BY RAND() LIMIT ?",
                [$book['category_id'], $bookId, $limit - count($related)]
            );
            foreach ($sameCategory as $b) $related[$b['id']] = $b;
        }
        
        // 3. Same language
        if (!empty($book['language']) && count($related) < $limit) {
            $sameLanguage = $this->db->fetchAll(
                "SELECT b.*, c.name as cat_name,
                    (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail,
                    (SELECT COUNT(*) FROM items WHERE book_id = b.id) as total_items
                 FROM books b 
                 LEFT JOIN categories c ON b.category_id = c.id
                 WHERE b.language = ? AND b.id != ? AND b.withdrawn = 0 AND b.id NOT IN (" . 
                 (empty($related) ? "0" : implode(',', array_keys($related))) . ")
                 ORDER BY RAND() LIMIT ?",
                [$book['language'], $bookId, $limit - count($related)]
            );
            foreach ($sameLanguage as $b) $related[$b['id']] = $b;
        }
        
        return array_slice(array_values($related), 0, $limit);
    }
    
    /**
     * Get books frequently borrowed together (co-borrowing)
     */
    public function getFrequentlyBorrowedTogether($bookId, $limit = 5) {
        $coBorrowed = $this->db->fetchAll("
            SELECT b2.id, b2.title, b2.author, b2.cover_image, COUNT(*) as times
            FROM loans l1
            JOIN loans l2 ON l1.user_id = l2.user_id AND l1.id != l2.id
            JOIN items i1 ON l1.item_id = i1.id
            JOIN items i2 ON l2.item_id = i2.id
            JOIN books b2 ON i2.book_id = b2.id
            WHERE i1.book_id = ? AND b2.id != ? AND b2.withdrawn = 0
            GROUP BY b2.id
            ORDER BY times DESC
            LIMIT ?
        ", [$bookId, $bookId, $limit]);
        
        return $coBorrowed;
    }
    
    /**
     * Get popular books (most borrowed in last 30 days)
     */
    public function getPopularBooks($limit = 10) {
        return $this->db->fetchAll("
            SELECT b.*, c.name as cat_name, COUNT(l.id) as borrow_count,
                (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail
            FROM loans l
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE l.loan_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY b.id
            ORDER BY borrow_count DESC
            LIMIT ?
        ", [$limit]);
    }
    
    /**
     * Get new arrivals based on similar users' borrowing patterns
     */
    public function getRecommendedForYou($userId, $limit = 10) {
        // Find books borrowed by users who borrowed the same books as this user
        $myBooks = $this->db->fetchAll(
            "SELECT DISTINCT i.book_id FROM loans l JOIN items i ON l.item_id = i.id WHERE l.user_id = ?",
            [$userId]
        );
        
        if (empty($myBooks)) {
            // Fallback to random featured books
            return $this->db->fetchAll("
                SELECT b.*, c.name as cat_name,
                    (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail
                FROM books b 
                LEFT JOIN categories c ON b.category_id = c.id
                WHERE b.withdrawn = 0 AND b.opac_visible = 1
                ORDER BY b.is_new_arrival DESC, b.created_at DESC
                LIMIT ?
            ", [$limit]);
        }
        
        $myBookIds = array_column($myBooks, 'book_id');
        $placeholders = implode(',', array_fill(0, count($myBookIds), '?'));
        
        return $this->db->fetchAll("
            SELECT b.*, c.name as cat_name, COUNT(DISTINCT l2.user_id) as popularity,
                (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail
            FROM loans l2
            JOIN items i2 ON l2.item_id = i2.id
            JOIN books b ON i2.book_id = b.id
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.id NOT IN ({$placeholders}) AND b.id != ? AND b.withdrawn = 0 AND b.opac_visible = 1
            GROUP BY b.id
            ORDER BY popularity DESC
            LIMIT ?
        ", [...$myBookIds, $bookId ?? 0, $limit]);
    }
    
    /**
     * Get reading statistics for a user
     */
    public function getUserReadingStats($userId) {
        $stats = [];
        
        $stats['total_borrowed'] = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM reading_history WHERE user_id = ?",
            [$userId]
        )['count'] ?? 0;
        
        $stats['total_returned'] = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM reading_history WHERE user_id = ? AND returned_at IS NOT NULL",
            [$userId]
        )['count'] ?? 0;
        
        $stats['reviews_written'] = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM book_reviews WHERE user_id = ? AND status = 'approved'",
            [$userId]
        )['count'] ?? 0;
        
        $stats['badges_earned'] = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM reading_badges WHERE user_id = ?",
            [$userId]
        )['count'] ?? 0;
        
        $stats['this_year'] = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM reading_history WHERE user_id = ? AND YEAR(borrowed_at) = YEAR(NOW())",
            [$userId]
        )['count'] ?? 0;
        
        $stats['this_month'] = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM reading_history WHERE user_id = ? AND MONTH(borrowed_at) = MONTH(NOW()) AND YEAR(borrowed_at) = YEAR(NOW())",
            [$userId]
        )['count'] ?? 0;
        
        return $stats;
    }
    
    /**
     * Check and award badges for a user
     */
    public function checkAndAwardBadges($userId) {
        $stats = $this->getUserReadingStats($userId);
        $badgesToAward = [];
        
        $badgeDefs = $this->db->fetchAll(
            "SELECT * FROM badge_definitions WHERE is_active = 1 ORDER BY criteria_value"
        );
        
        $userBadges = $this->db->fetchAll(
            "SELECT badge_id FROM reading_badges WHERE user_id = ?",
            [$userId]
        );
        $userBadgeIds = array_column($userBadges, 'badge_id');
        
        foreach ($badgeDefs as $def) {
            if (in_array($def['id'], $userBadgeIds)) continue;
            
            $count = 0;
            switch ($def['criteria_type']) {
                case 'books_borrowed':
                    $count = $stats['total_borrowed'];
                    break;
                case 'books_returned':
                    $count = $stats['total_returned'];
                    break;
                case 'reviews_written':
                    $count = $stats['reviews_written'];
                    break;
                case 'badges_earned':
                    $count = $stats['badges_earned'];
                    break;
            }
            
            if ($count >= $def['criteria_value']) {
                try {
                    $this->db->insert('reading_badges', [
                        'user_id' => $userId,
                        'badge_id' => $def['id']
                    ]);
                    $badgesToAward[] = $def;
                    
                    // Create notification
                    $this->db->insert('notifications', [
                        'user_id' => $userId,
                        'title' => 'New Badge Earned!',
                        'message' => "Congratulations! You earned the '{$def['name']}' badge!",
                        'type' => 'badge',
                        'link' => '/ostsc/my-account.php?tab=badges',
                        'is_read' => 0
                    ]);
                } catch (Exception $e) {
                    // Badge already awarded
                }
            }
        }
        
        return $badgesToAward;
    }
    
    /**
     * Update book rating statistics
     */
    public function updateBookRatingStats($bookId) {
        try {
            $stats = $this->db->fetchOne(
                "SELECT AVG(rating) as avg_rating, COUNT(*) as count 
                 FROM book_reviews WHERE book_id = ? AND status = 'approved'",
                [$bookId]
            );
            
            $this->db->query(
                "UPDATE books SET average_rating = ?, review_count = ? WHERE id = ?",
                [$stats['avg_rating'], $stats['count'], $bookId]
            );
        } catch (Exception $e) {
            // Ignore
        }
    }
    
    /**
     * Get all authors starting with a letter
     */
    public function getAuthorsByLetter($letter) {
        if (strlen($letter) !== 1) return [];
        
        $letter = mb_strtoupper($letter);
        
        return $this->db->fetchAll("
            SELECT author, COUNT(*) as book_count 
            FROM books 
            WHERE author IS NOT NULL AND author != '' AND withdrawn = 0
            AND UPPER(LEFT(author, 1)) = ?
            GROUP BY author
            ORDER BY author
        ", [$letter]);
    }
    
    /**
     * Get all subjects/tags
     */
    public function getSubjectsByLetter($letter) {
        if (strlen($letter) !== 1) return [];
        
        $letter = mb_strtoupper($letter);
        
        // From authorities table
        $subjects = $this->db->fetchAll("
            SELECT name, use_count 
            FROM authorities 
            WHERE type = 'subject' AND UPPER(LEFT(name, 1)) = ?
            ORDER BY name
        ", [$letter]);
        
        // Also from categories
        $categories = $this->db->fetchAll("
            SELECT name 
            FROM categories 
            WHERE UPPER(LEFT(name, 1)) = ?
            ORDER BY name
        ", [$letter]);
        
        return array_merge($subjects, $categories);
    }
    
    /**
     * Browse books by title starting letter
     */
    public function browseByTitle($letter, $limit = 50, $offset = 0) {
        if (strlen($letter) !== 1) return [];
        
        $letter = mb_strtoupper($letter);
        
        return $this->db->fetchAll("
            SELECT b.*, c.name as cat_name,
                (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail,
                (SELECT COUNT(*) FROM items WHERE book_id = b.id) as total_items
            FROM books b 
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.withdrawn = 0 AND b.opac_visible = 1 AND UPPER(LEFT(b.title, 1)) = ?
            ORDER BY b.title
            LIMIT ? OFFSET ?
        ", [$letter, $limit, $offset]);
    }
    
    /**
     * Browse books by author starting letter
     */
    public function browseByAuthor($letter, $limit = 50, $offset = 0) {
        if (strlen($letter) !== 1) return [];
        
        $letter = mb_strtoupper($letter);
        
        return $this->db->fetchAll("
            SELECT DISTINCT b.author, 
                (SELECT COUNT(*) FROM books WHERE author = b.author AND withdrawn = 0) as book_count
            FROM books b
            WHERE b.author IS NOT NULL AND b.author != '' AND b.withdrawn = 0 
            AND UPPER(LEFT(b.author, 1)) = ?
            ORDER BY b.author
            LIMIT ? OFFSET ?
        ", [$letter, $limit, $offset]);
    }
}
