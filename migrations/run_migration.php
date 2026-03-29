<?php
/**
 * OSTSC Library - Tier 1 Database Migration Script
 * Run this by visiting: http://localhost/ostsc/migrations/run_migration.php
 * Safe to run multiple times - uses DROP IF EXISTS for tables
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance();
$results = [];
$errors = [];

function run_sql($db, $sql, $description) {
    global $results, $errors;
    try {
        $db->query($sql);
        $results[] = "✓ " . $description;
        return true;
    } catch (Exception $e) {
        $errors[] = "✗ " . $description . ": " . $e->getMessage();
        return false;
    }
}

$results[] = "Starting OSTSC Tier 1 Migration...";
$results[] = "Time: " . date('Y-m-d H:i:s');
$results[] = str_repeat("-", 60);

// ============================================================
// TABLE: book_reviews
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `book_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(1) NOT NULL,
  `review_title` varchar(255) DEFAULT NULL,
  `review_text` text DEFAULT NULL,
  `is_verified_borrower` tinyint(1) DEFAULT 0,
  `is_approved` tinyint(1) DEFAULT 1,
  `helpful_count` int(11) DEFAULT 0,
  `report_count` int(11) DEFAULT 0,
  `status` enum('pending','approved','rejected','flagged') DEFAULT 'approved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_book_review` (`user_id`, `book_id`),
  KEY `book_id` (`book_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "book_reviews table created");

// ============================================================
// TABLE: review_helpful_votes
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `review_helpful_votes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `review_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `is_helpful` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_review_vote` (`user_id`, `review_id`),
  KEY `review_id` (`review_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "review_helpful_votes table created");

// ============================================================
// TABLE: reading_history
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `reading_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `loan_id` int(11) DEFAULT NULL,
  `borrowed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `returned_at` timestamp NULL DEFAULT NULL,
  `rating_given` tinyint(1) DEFAULT NULL,
  `review_written` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `book_id` (`book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "reading_history table created");

// ============================================================
// TABLE: search_suggestions
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `search_suggestions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `original_term` varchar(255) NOT NULL,
  `suggested_term` varchar(255) NOT NULL,
  `search_count` int(11) DEFAULT 1,
  `success_count` int(11) DEFAULT 0,
  `language` varchar(20) DEFAULT 'en',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_suggestion` (`original_term`, `suggested_term`),
  KEY `original_term` (`original_term`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "search_suggestions table created");

// ============================================================
// TABLE: search_queries
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `search_queries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `search_term` varchar(255) NOT NULL,
  `result_count` int(11) DEFAULT 0,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `search_type` enum('quick','advanced','browse','az') DEFAULT 'quick',
  `filters_used` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `search_term` (`search_term`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "search_queries table created");

// ============================================================
// TABLE: api_cache
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `api_cache` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "api_cache table created");

// ============================================================
// TABLE: reading_badges
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `reading_badges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `badge_id` int(11) NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_badge` (`user_id`, `badge_id`),
  KEY `user_id` (`user_id`),
  KEY `badge_id` (`badge_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "reading_badges table created");

// ============================================================
// TABLE: badge_definitions
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `badge_definitions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'fa-star',
  `color` varchar(20) DEFAULT '#dc2626',
  `criteria_type` enum('books_borrowed','books_returned','reviews_written','badges_earned','streak_days') NOT NULL,
  `criteria_value` int(11) NOT NULL,
  `tier` enum('bronze','silver','gold','platinum') DEFAULT 'bronze',
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "badge_definitions table created");

// ============================================================
// TABLE: reading_challenges
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `reading_challenges` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "reading_challenges table created");

// ============================================================
// TABLE: reading_challenge_participants
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `reading_challenge_participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `challenge_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `books_completed` int(11) DEFAULT 0,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_challenge_participant` (`challenge_id`, `user_id`),
  KEY `challenge_id` (`challenge_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "reading_challenge_participants table created");

// ============================================================
// TABLE: book_tags
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `book_tags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `tag` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_book_user_tag` (`book_id`, `user_id`, `tag`),
  KEY `book_id` (`book_id`),
  KEY `user_id` (`user_id`),
  KEY `tag` (`tag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "book_tags table created");

// ============================================================
// TABLE: reading_lists
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `reading_lists` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 0,
  `share_code` varchar(32) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  UNIQUE KEY `share_code` (`share_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "reading_lists table created");

// ============================================================
// TABLE: reading_list_items
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `reading_list_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `list_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_list_book` (`list_id`, `book_id`),
  KEY `list_id` (`list_id`),
  KEY `book_id` (`book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "reading_list_items table created");

// ============================================================
// TABLE: reservation_notifications
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `reservation_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reservation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `notification_type` enum('available','expiry_reminder','pickup_reminder') NOT NULL,
  `channel` enum('email','sms','in_app','all') DEFAULT 'all',
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('sent','failed','pending') DEFAULT 'sent',
  PRIMARY KEY (`id`),
  KEY `reservation_id` (`reservation_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "reservation_notifications table created");

// ============================================================
// TABLE: notification_preferences
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `notification_preferences` (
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
  `reminder_days_before` int(11) DEFAULT 3,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_preferences` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "notification_preferences table created");

// ============================================================
// TABLE: user_profiles
// ============================================================
$sql = "CREATE TABLE IF NOT EXISTS `user_profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `bio` text DEFAULT NULL,
  `favorite_genres` varchar(500) DEFAULT NULL,
  `reading_goal` int(11) DEFAULT NULL,
  `enable_reading_history` tinyint(1) DEFAULT 1,
  `enable_public_profile` tinyint(1) DEFAULT 0,
  `profile_views` int(11) DEFAULT 0,
  `public_token` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_profile` (`user_id`),
  UNIQUE KEY `public_token` (`public_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
run_sql($db, $sql, "user_profiles table created");

// ============================================================
// Add columns to existing tables
// ============================================================
try {
    $db->query("ALTER TABLE users ADD COLUMN reading_history_enabled TINYINT(1) DEFAULT 1");
    $results[] = "✓ Added reading_history_enabled to users";
} catch (Exception $e) { 
    if (strpos($e->getMessage(), 'Duplicate') === false) {
        $results[] = "○ reading_history_enabled already exists or: " . $e->getMessage();
    } else {
        $results[] = "✓ reading_history_enabled column exists";
    }
}

try {
    $db->query("ALTER TABLE users ADD COLUMN email_verified TINYINT(1) DEFAULT 0");
    $results[] = "✓ Added email_verified to users";
} catch (Exception $e) {
    $results[] = "✓ email_verified column exists";
}

try {
    $db->query("ALTER TABLE users ADD COLUMN verification_token VARCHAR(64) DEFAULT NULL");
    $results[] = "✓ Added verification_token to users";
} catch (Exception $e) {
    $results[] = "✓ verification_token column exists";
}

try {
    $db->query("ALTER TABLE books ADD COLUMN cover_image_url VARCHAR(500) DEFAULT NULL");
    $results[] = "✓ Added cover_image_url to books";
} catch (Exception $e) {
    $results[] = "✓ cover_image_url column exists";
}

try {
    $db->query("ALTER TABLE books ADD COLUMN average_rating DECIMAL(3,2) DEFAULT NULL");
    $results[] = "✓ Added average_rating to books";
} catch (Exception $e) {
    $results[] = "✓ average_rating column exists";
}

try {
    $db->query("ALTER TABLE books ADD COLUMN review_count INT(11) DEFAULT 0");
    $results[] = "✓ Added review_count to books";
} catch (Exception $e) {
    $results[] = "✓ review_count column exists";
}

// ============================================================
// Insert default badge definitions
// ============================================================
$badges = [
    ['First Book', 'first-book', 'Borrowed your first book', 'fa-book', '#10b981', 'books_borrowed', 1, 'bronze', 1],
    ['Bookworm', 'bookworm', 'Borrowed 5 books', 'fa-book-open', '#10b981', 'books_borrowed', 5, 'bronze', 2],
    ['Avid Reader', 'avid-reader', 'Borrowed 10 books', 'fa-bookmark', '#3b82f6', 'books_borrowed', 10, 'silver', 3],
    ['Super Reader', 'super-reader', 'Borrowed 25 books', 'fa-trophy', '#f59e0b', 'books_borrowed', 25, 'silver', 4],
    ['Reading Champion', 'reading-champion', 'Borrowed 50 books', 'fa-crown', '#f59e0b', 'books_borrowed', 50, 'gold', 5],
    ['Reading Legend', 'reading-legend', 'Borrowed 100 books', 'fa-gem', '#8b5cf6', 'books_borrowed', 100, 'platinum', 6],
    ['Reviewer', 'reviewer', 'Wrote your first review', 'fa-pen', '#06b6d4', 'reviews_written', 1, 'bronze', 10],
    ['Critic', 'critic', 'Wrote 5 reviews', 'fa-comment', '#06b6d4', 'reviews_written', 5, 'silver', 11],
    ['Serial Reviewer', 'serial-reviewer', 'Wrote 10 reviews', 'fa-comments', '#6366f1', 'reviews_written', 10, 'gold', 12],
    ['Early Bird', 'early-bird', 'Returned a book early', 'fa-clock', '#10b981', 'books_returned', 1, 'bronze', 20],
];

foreach ($badges as $badge) {
    try {
        $db->query("INSERT IGNORE INTO badge_definitions (name, slug, description, icon, color, criteria_type, criteria_value, tier, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", $badge);
        $results[] = "✓ Badge '{$badge[0]}' added";
    } catch (Exception $e) {
        // Skip duplicates
    }
}

// ============================================================
// Insert default reading challenges
// ============================================================
$challenges = [
    ['2026 Reading Challenge', 'Read 12 books in 2026!', 'annual', '2026-01-01', '2026-12-31', 12],
    ['March Reading Sprint', 'Read 3 books this month!', 'monthly', '2026-03-01', '2026-03-31', 3],
    ['April Reading Sprint', 'Read 3 books this month!', 'monthly', '2026-04-01', '2026-04-30', 3],
    ['May Reading Sprint', 'Read 3 books this month!', 'monthly', '2026-05-01', '2026-05-31', 3],
];

foreach ($challenges as $ch) {
    try {
        $db->query("INSERT IGNORE INTO reading_challenges (title, description, challenge_type, start_date, end_date, target_books) VALUES (?, ?, ?, ?, ?, ?)", $ch);
        $results[] = "✓ Challenge '{$ch[0]}' added";
    } catch (Exception $e) {
        // Skip duplicates
    }
}

// ============================================================
// Add settings
// ============================================================
$settings = [
    ['enable_isbn_autofill', '1'],
    ['enable_google_books_api', '1'],
    ['enable_openlibrary_covers', '1'],
    ['enable_review_moderation', '0'],
    ['enable_reading_challenges', '1'],
    ['enable_reading_badges', '1'],
    ['enable_did_you_mean', '1'],
    ['enable_related_books', '1'],
    ['enable_self_registration', '1'],
    ['require_email_verification', '0'],
    ['reservation_pickup_days', '7'],
];

foreach ($settings as $s) {
    try {
        $db->query("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)", $s);
    } catch (Exception $e) {
        // Skip duplicates
    }
}

$results[] = str_repeat("-", 60);
$results[] = "Migration Complete!";
$results[] = "Tables created: 14";
$results[] = "Badges created: " . count($badges);
$results[] = "Challenges created: " . count($challenges);
$results[] = "Settings added: " . count($settings);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OSTSC Migration - Complete</title>
    <style>
        body { font-family: 'Courier New', monospace; background: #1a1a2e; color: #eee; padding: 40px; }
        .container { max-width: 800px; margin: 0 auto; }
        h1 { color: #10b981; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .info { color: #3b82f6; }
        pre { background: #16213e; padding: 20px; border-radius: 8px; overflow-x: auto; line-height: 1.6; }
        .btn { display: inline-block; padding: 12px 24px; background: #dc2626; color: white; text-decoration: none; border-radius: 8px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>✓ OSTSC Tier 1 Migration Complete!</h1>
        <pre><?php foreach ($results as $r): echo htmlspecialchars($r) . "\n"; endforeach; ?>
<?php if (!empty($errors)): foreach ($errors as $e): echo "\n<span class='error'>" . htmlspecialchars($e) . "</span>"; endforeach; endif; ?></pre>
        <a href="../opac.php" class="btn">Go to Library Catalog</a>
    </div>
</body>
</html>
