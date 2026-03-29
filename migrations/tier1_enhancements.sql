-- ============================================================
-- OSTSC Library System - Tier 1 Enhancements Database Migration
-- Adds: Reviews, Ratings, Reading History, Search Suggestions, API Cache, Badges, Challenges
-- Safe to run multiple times - uses DROP IF EXISTS
-- Run this file to add all new tables for Tier 1 features
-- ============================================================

-- ============================================================
-- TABLE: book_reviews (Reviews & Ratings System)
-- ============================================================
DROP TABLE IF EXISTS `book_reviews`;
CREATE TABLE `book_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(1) NOT NULL COMMENT '1-5 stars',
  `review_title` varchar(255) DEFAULT NULL,
  `review_text` text DEFAULT NULL,
  `is_verified_borrower` tinyint(1) DEFAULT 0 COMMENT 'Only borrowers can mark as verified',
  `is_approved` tinyint(1) DEFAULT 1 COMMENT 'Admin approval needed if moderation is on',
  `helpful_count` int(11) DEFAULT 0 COMMENT 'How many found this helpful',
  `report_count` int(11) DEFAULT 0 COMMENT 'Number of reports',
  `status` enum('pending','approved','rejected','flagged') DEFAULT 'approved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_book_review` (`user_id`, `book_id`),
  KEY `book_id` (`book_id`),
  KEY `user_id` (`user_id`),
  KEY `rating` (`rating`),
  KEY `status` (`status`),
  CONSTRAINT `book_reviews_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `book_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: review_helpful_votes (Track helpful votes)
-- ============================================================
DROP TABLE IF EXISTS `review_helpful_votes`;
CREATE TABLE `review_helpful_votes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `review_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `is_helpful` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_review_vote` (`user_id`, `review_id`),
  KEY `review_id` (`review_id`),
  CONSTRAINT `review_helpful_votes_ibfk_1` FOREIGN KEY (`review_id`) REFERENCES `book_reviews` (`id`) ON DELETE CASCADE,
  CONSTRAINT `review_helpful_votes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: reading_history (Track borrowing history per user)
-- ============================================================
DROP TABLE IF EXISTS `reading_history`;
CREATE TABLE `reading_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `loan_id` int(11) DEFAULT NULL,
  `borrowed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `returned_at` timestamp NULL DEFAULT NULL,
  `rating_given` tinyint(1) DEFAULT NULL COMMENT '1-5 stars if user rated after reading',
  `review_written` tinyint(1) DEFAULT 0 COMMENT 'Whether user wrote a review',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `book_id` (`book_id`),
  KEY `loan_id` (`loan_id`),
  CONSTRAINT `reading_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reading_history_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reading_history_ibfk_3` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: search_suggestions (Did You Mean - spelling suggestions)
-- ============================================================
DROP TABLE IF EXISTS `search_suggestions`;
CREATE TABLE `search_suggestions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `original_term` varchar(255) NOT NULL,
  `suggested_term` varchar(255) NOT NULL,
  `search_count` int(11) DEFAULT 1 COMMENT 'How many times this suggestion was used',
  `success_count` int(11) DEFAULT 0 COMMENT 'How many searches led to results',
  `language` varchar(20) DEFAULT 'en',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_suggestion` (`original_term`, `suggested_term`),
  KEY `original_term` (`original_term`),
  KEY `suggested_term` (`suggested_term`),
  KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: search_queries (Track all searches for analytics & suggestions)
-- ============================================================
DROP TABLE IF EXISTS `search_queries`;
CREATE TABLE `search_queries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `search_term` varchar(255) NOT NULL,
  `result_count` int(11) DEFAULT 0,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `search_type` enum('quick','advanced','browse','az') DEFAULT 'quick',
  `filters_used` varchar(255) DEFAULT NULL COMMENT 'JSON of filters used',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `search_term` (`search_term`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`),
  KEY `result_count` (`result_count`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: api_cache (Cache external API calls - Google Books, OpenLibrary)
-- ============================================================
DROP TABLE IF EXISTS `api_cache`;
CREATE TABLE `api_cache` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cache_key` varchar(255) NOT NULL,
  `cache_value` text DEFAULT NULL,
  `cache_type` enum('google_books','openlibrary','isbn_api') DEFAULT 'google_books',
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_cache_key` (`cache_key`, `cache_type`),
  KEY `cache_key` (`cache_key`),
  KEY `expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: reading_badges (User earned badges)
-- ============================================================
DROP TABLE IF EXISTS `reading_badges`;
CREATE TABLE `reading_badges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `badge_id` int(11) NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_badge` (`user_id`, `badge_id`),
  KEY `user_id` (`user_id`),
  KEY `badge_id` (`badge_id`),
  CONSTRAINT `reading_badges_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: badge_definitions (Badge types and criteria)
-- ============================================================
DROP TABLE IF EXISTS `badge_definitions`;
CREATE TABLE `badge_definitions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL UNIQUE,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'fa-star',
  `color` varchar(20) DEFAULT '#dc2626',
  `criteria_type` enum('books_borrowed','books_returned','reviews_written','badges_earned','streak_days') NOT NULL,
  `criteria_value` int(11) NOT NULL COMMENT 'Target number to earn badge',
  `tier` enum('bronze','silver','gold','platinum') DEFAULT 'bronze',
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: reading_challenges (Annual/monthly reading challenges)
-- ============================================================
DROP TABLE IF EXISTS `reading_challenges`;
CREATE TABLE `reading_challenges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `challenge_type` enum('annual','monthly','custom') DEFAULT 'annual',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `target_books` int(11) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: reading_challenge_participants (User participation in challenges)
-- ============================================================
DROP TABLE IF EXISTS `reading_challenge_participants`;
CREATE TABLE `reading_challenge_participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `challenge_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `books_completed` int(11) DEFAULT 0,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_challenge_participant` (`challenge_id`, `user_id`),
  KEY `challenge_id` (`challenge_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `reading_challenge_participants_ibfk_1` FOREIGN KEY (`challenge_id`) REFERENCES `reading_challenges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reading_challenge_participants_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: book_tags (User-generated tags - like keywords)
-- ============================================================
DROP TABLE IF EXISTS `book_tags`;
CREATE TABLE `book_tags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `tag` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_book_user_tag` (`book_id`, `user_id`, `tag`),
  KEY `book_id` (`book_id`),
  KEY `user_id` (`user_id`),
  KEY `tag` (`tag`),
  CONSTRAINT `book_tags_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `book_tags_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: reading_lists (Curated reading lists)
-- ============================================================
DROP TABLE IF EXISTS `reading_lists`;
CREATE TABLE `reading_lists` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 0,
  `share_code` varchar(32) DEFAULT NULL UNIQUE,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `share_code` (`share_code`),
  CONSTRAINT `reading_lists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: reading_list_items (Books in reading lists)
-- ============================================================
DROP TABLE IF EXISTS `reading_list_items`;
CREATE TABLE `reading_list_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `list_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_list_book` (`list_id`, `book_id`),
  KEY `list_id` (`list_id`),
  KEY `book_id` (`book_id`),
  CONSTRAINT `reading_list_items_ibfk_1` FOREIGN KEY (`list_id`) REFERENCES `reading_lists` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reading_list_items_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: reservation_notifications (Enhanced reservation tracking)
-- ============================================================
DROP TABLE IF EXISTS `reservation_notifications`;
CREATE TABLE `reservation_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reservation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `notification_type` enum('available','expiry_reminder','pickup_reminder') NOT NULL,
  `channel` enum('email','sms','in_app','all') DEFAULT 'all',
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('sent','failed','pending') DEFAULT 'sent',
  PRIMARY KEY (`id`),
  KEY `reservation_id` (`reservation_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `reservation_notifications_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `book_reservations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reservation_notifications_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: notification_preferences (User notification settings)
-- ============================================================
DROP TABLE IF EXISTS `notification_preferences`;
CREATE TABLE `notification_preferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `email_due_reminder` tinyint(1) DEFAULT 1,
  `email_overdue_alert` tinyint(1) DEFAULT 1,
  `email_reservation_available` tinyint(1) DEFAULT 1,
  `email_newsletter` tinyint(1) DEFAULT 1,
  `sms_due_reminder` tinyint(1) DEFAULT 1,
  `sms_overdue_alert` tinyint(1) DEFAULT 1,
  `sms_reservation_available` tinyint(1) DEFAULT 1,
  `in_app_all` tinyint(1) DEFAULT 1,
  `reminder_days_before` int(11) DEFAULT 3 COMMENT 'Days before due to send reminder',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_preferences` (`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notification_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: user_profiles (Extended user profile data)
-- ============================================================
DROP TABLE IF EXISTS `user_profiles`;
CREATE TABLE `user_profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `bio` text DEFAULT NULL,
  `favorite_genres` varchar(500) DEFAULT NULL COMMENT 'JSON array of genre IDs',
  `reading_goal` int(11) DEFAULT NULL COMMENT 'Books per year goal',
  `enable_reading_history` tinyint(1) DEFAULT 1 COMMENT 'Allow history tracking',
  `enable_public_profile` tinyint(1) DEFAULT 0 COMMENT 'Show profile publicly',
  `profile_views` int(11) DEFAULT 0,
  `public_token` varchar(64) DEFAULT NULL UNIQUE,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_profile` (`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `user_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- INSERT Default Badge Definitions
-- ============================================================
INSERT INTO `badge_definitions` (`name`, `slug`, `description`, `icon`, `color`, `criteria_type`, `criteria_value`, `tier`, `sort_order`) VALUES
('First Book', 'first-book', 'Borrowed your first book from the library', 'fa-book', '#10b981', 'books_borrowed', 1, 'bronze', 1),
('Bookworm', 'bookworm', 'Borrowed 5 books from the library', 'fa-book-open', '#10b981', 'books_borrowed', 5, 'bronze', 2),
('Avid Reader', 'avid-reader', 'Borrowed 10 books from the library', 'fa-bookmark', '#3b82f6', 'books_borrowed', 10, 'silver', 3),
('Super Reader', 'super-reader', 'Borrowed 25 books from the library', 'fa-trophy', '#f59e0b', 'books_borrowed', 25, 'silver', 4),
('Reading Champion', 'reading-champion', 'Borrowed 50 books from the library', 'fa-crown', '#f59e0b', 'books_borrowed', 50, 'gold', 5),
('Reading Legend', 'reading-legend', 'Borrowed 100 books from the library', 'fa-gem', '#8b5cf6', 'books_borrowed', 100, 'platinum', 6),
('Reviewer', 'reviewer', 'Wrote your first book review', 'fa-pen', '#06b6d4', 'reviews_written', 1, 'bronze', 10),
('Critic', 'critic', 'Wrote 5 book reviews', 'fa-comment', '#06b6d4', 'reviews_written', 5, 'silver', 11),
('Serial Reviewer', 'serial-reviewer', 'Wrote 10 book reviews', 'fa-comments', '#6366f1', 'reviews_written', 10, 'gold', 12),
('Early Bird', 'early-bird', 'Returned a book before the due date', 'fa-clock', '#10b981', 'books_returned', 1, 'bronze', 20);

-- ============================================================
-- INSERT Default Reading Challenges
-- ============================================================
INSERT INTO `reading_challenges` (`title`, `description`, `challenge_type`, `start_date`, `end_date`, `target_books`, `is_active`) VALUES
('2026 Reading Challenge', 'Challenge yourself to read 12 books in 2026!', 'annual', '2026-01-01', '2026-12-31', 12, 1),
('March Reading Sprint', 'Read 3 books this month!', 'monthly', '2026-03-01', '2026-03-31', 3, 1),
('April Reading Sprint', 'Read 3 books this month!', 'monthly', '2026-04-01', '2026-04-30', 3, 1);

-- ============================================================
-- Add columns to existing tables (non-breaking additions)
-- ============================================================

-- Add reading_history_enabled to users table
-- (Check if column exists first, then add)
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'reading_history_enabled');
SET @sql = IF(@column_exists = 0, 
  'ALTER TABLE users ADD COLUMN reading_history_enabled TINYINT(1) DEFAULT 1 AFTER id_card_path',
  'SELECT "Column reading_history_enabled already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add email_verified to users table
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'email_verified');
SET @sql = IF(@column_exists = 0, 
  'ALTER TABLE users ADD COLUMN email_verified TINYINT(1) DEFAULT 0 AFTER reading_history_enabled',
  'SELECT "Column email_verified already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add verification_token to users table
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'verification_token');
SET @sql = IF(@column_exists = 0, 
  'ALTER TABLE users ADD COLUMN verification_token VARCHAR(64) DEFAULT NULL AFTER email_verified',
  'SELECT "Column verification_token already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add cover_image_url to books table (for API-sourced covers)
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'books' AND COLUMN_NAME = 'cover_image_url');
SET @sql = IF(@column_exists = 0, 
  'ALTER TABLE books ADD COLUMN cover_image_url VARCHAR(500) DEFAULT NULL AFTER cover_image',
  'SELECT "Column cover_image_url already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add average_rating and review_count to books table (denormalized for performance)
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'books' AND COLUMN_NAME = 'average_rating');
SET @sql = IF(@column_exists = 0, 
  'ALTER TABLE books ADD COLUMN average_rating DECIMAL(3,2) DEFAULT NULL AFTER cover_image_url',
  'SELECT "Column average_rating already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'books' AND COLUMN_NAME = 'review_count');
SET @sql = IF(@column_exists = 0, 
  'ALTER TABLE books ADD COLUMN review_count INT(11) DEFAULT 0 AFTER average_rating',
  'SELECT "Column review_count already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================
-- Add Settings for new features
-- ============================================================
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('enable_isbn_autofill', '1'),
('enable_google_books_api', '1'),
('enable_openlibrary_covers', '1'),
('enable_review_moderation', '0'),
('enable_reading_challenges', '1'),
('enable_reading_badges', '1'),
('enable_did_you_mean', '1'),
('enable_related_books', '1'),
('enable_self_registration', '1'),
('require_email_verification', '0'),
('reservation_pickup_days', '7'),
('max_reviews_per_book', '100'),
('min_rating_scale', '1'),
('max_rating_scale', '5');

-- ============================================================
-- Done
-- ============================================================
SELECT 'OSTSC Tier 1 Database Migration Complete!' AS Status;
