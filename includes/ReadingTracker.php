<?php
/**
 * OSTSC Library - Reading History & Badges Tracker
 * Call this after a loan is created or returned to track reading history
 */

require_once __DIR__ . '/../config/database.php';

class ReadingTracker {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Track when a book is borrowed
     */
    public function trackBorrow($loanId, $userId, $bookId, $itemId) {
        try {
            // Check if reading_history_enabled for user
            $user = $this->db->fetchOne("SELECT reading_history_enabled FROM users WHERE id = ?", [$userId]);
            if ($user && !$user['reading_history_enabled']) return;
            
            // Check if already tracking this loan
            $existing = $this->db->fetchOne(
                "SELECT id FROM reading_history WHERE loan_id = ?",
                [$loanId]
            );
            
            if (!$existing) {
                $this->db->insert('reading_history', [
                    'user_id' => $userId,
                    'book_id' => $bookId,
                    'item_id' => $itemId,
                    'loan_id' => $loanId,
                    'borrowed_at' => date('Y-m-d H:i:s')
                ]);
            }
            
            // Check for new badges
            $enhancer = $this->checkBadges($userId);
            
        } catch (Exception $e) {
            // Silently fail
        }
    }
    
    /**
     * Track when a book is returned
     */
    public function trackReturn($loanId, $userId, $bookId, $rating = null) {
        try {
            // Update reading history
            $this->db->query(
                "UPDATE reading_history SET returned_at = NOW() WHERE loan_id = ?",
                [$loanId]
            );
            
            // Update rating if provided
            if ($rating !== null) {
                $this->db->query(
                    "UPDATE reading_history SET rating_given = ? WHERE loan_id = ?",
                    [$rating, $loanId]
                );
            }
            
            // Check for badges (books_returned type)
            $this->checkBadges($userId);
            
        } catch (Exception $e) {
            // Silently fail
        }
    }
    
    /**
     * Check and award badges
     */
    public function checkBadges($userId) {
        try {
            require_once __DIR__ . '/LibraryEnhancer.php';
            $enhancer = new LibraryEnhancer();
            return $enhancer->checkAndAwardBadges($userId);
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get user's reading statistics
     */
    public function getUserStats($userId) {
        try {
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
            
            return $stats;
        } catch (Exception $e) {
            return [
                'total_borrowed' => 0,
                'total_returned' => 0,
                'reviews_written' => 0,
                'badges_earned' => 0,
                'this_year' => 0
            ];
        }
    }
    
    /**
     * Get user's badges
     */
    public function getUserBadges($userId) {
        try {
            return $this->db->fetchAll("
                SELECT rb.*, bd.name, bd.slug, bd.description, bd.icon, bd.color, bd.tier
                FROM reading_badges rb
                JOIN badge_definitions bd ON rb.badge_id = bd.id
                WHERE rb.user_id = ?
                ORDER BY rb.earned_at DESC
            ", [$userId]);
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get user's active challenges
     */
    public function getActiveChallenges($userId) {
        try {
            return $this->db->fetchAll("
                SELECT rc.*, rcp.books_completed, rcp.joined_at, rcp.completed_at,
                    ROUND((rcp.books_completed / rc.target_books) * 100) as progress
                FROM reading_challenges rc
                JOIN reading_challenge_participants rcp ON rc.id = rcp.challenge_id
                WHERE rcp.user_id = ? AND rc.is_active = 1 AND rc.end_date >= CURDATE()
                ORDER BY rc.end_date ASC
            ", [$userId]);
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Join a reading challenge
     */
    public function joinChallenge($challengeId, $userId) {
        try {
            $existing = $this->db->fetchOne(
                "SELECT id FROM reading_challenge_participants WHERE challenge_id = ? AND user_id = ?",
                [$challengeId, $userId]
            );
            
            if (!$existing) {
                $this->db->insert('reading_challenge_participants', [
                    'challenge_id' => $challengeId,
                    'user_id' => $userId,
                    'books_completed' => 0
                ]);
                return true;
            }
            return false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Update challenge progress when a book is returned
     */
    public function updateChallengeProgress($userId) {
        try {
            // Get active challenges
            $challenges = $this->db->fetchAll("
                SELECT rcp.id, rcp.books_completed, rc.target_books
                FROM reading_challenge_participants rcp
                JOIN reading_challenges rc ON rcp.challenge_id = rc.id
                WHERE rcp.user_id = ? AND rc.is_active = 1 
                AND rc.end_date >= CURDATE() 
                AND rcp.completed_at IS NULL
            ", [$userId]);
            
            // Get this year's returned books count
            $returnedCount = $this->db->fetchOne("
                SELECT COUNT(*) as count FROM reading_history 
                WHERE user_id = ? AND returned_at IS NOT NULL 
                AND YEAR(borrowed_at) = YEAR(NOW())
            ", [$userId])['count'] ?? 0;
            
            foreach ($challenges as $ch) {
                $this->db->query(
                    "UPDATE reading_challenge_participants SET books_completed = ? WHERE id = ?",
                    [$returnedCount, $ch['id']]
                );
                
                // Check if challenge is completed
                if ($returnedCount >= $ch['target_books']) {
                    $this->db->query(
                        "UPDATE reading_challenge_participants SET completed_at = NOW() WHERE id = ?",
                        [$ch['id']]
                    );
                    
                    // Create notification
                    $this->db->insert('notifications', [
                        'user_id' => $userId,
                        'title' => 'Challenge Completed!',
                        'message' => 'Congratulations! You completed your reading challenge!',
                        'type' => 'achievement',
                        'link' => '/ostsc/my-account.php?tab=challenges',
                        'is_read' => 0
                    ]);
                }
            }
            
        } catch (Exception $e) {
            // Silently fail
        }
    }
    
    /**
     * Get reading history with pagination
     */
    public function getHistory($userId, $limit = 20, $offset = 0) {
        try {
            return $this->db->fetchAll("
                SELECT rh.*, b.title, b.author, b.cover_image, b.isbn,
                    (SELECT rating FROM book_reviews WHERE book_id = b.id AND user_id = ? LIMIT 1) as user_rating
                FROM reading_history rh
                JOIN books b ON rh.book_id = b.id
                WHERE rh.user_id = ?
                ORDER BY rh.borrowed_at DESC
                LIMIT ? OFFSET ?
            ", [$userId, $userId, $limit, $offset]);
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get reading streak (consecutive days with activity)
     */
    public function getReadingStreak($userId) {
        try {
            $result = $this->db->fetchAll("
                SELECT DATE(borrowed_at) as activity_date
                FROM reading_history
                WHERE user_id = ?
                GROUP BY DATE(borrowed_at)
                ORDER BY activity_date DESC
            ", [$userId]);
            
            if (empty($result)) return 0;
            
            $streak = 0;
            $lastDate = null;
            
            foreach ($result as $row) {
                $date = $row['activity_date'];
                
                if ($lastDate === null) {
                    // Check if most recent activity is today or yesterday
                    $daysDiff = (time() - strtotime($date)) / 86400;
                    if ($daysDiff > 1) break;
                    $streak = 1;
                    $lastDate = $date;
                } else {
                    $daysDiff = (strtotime($lastDate) - strtotime($date)) / 86400;
                    if ($daysDiff == 1) {
                        $streak++;
                        $lastDate = $date;
                    } else {
                        break;
                    }
                }
            }
            
            return $streak;
        } catch (Exception $e) {
            return 0;
        }
    }
}
