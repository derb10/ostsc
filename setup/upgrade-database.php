<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';

require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

$messages = [];

try {
    // 1. Add missing columns to books table
    $alterations = [
        "ALTER TABLE books ADD COLUMN IF NOT EXISTS pages INT AFTER description",
        "ALTER TABLE books ADD COLUMN IF NOT EXISTS edition VARCHAR(100) AFTER publisher",
        "ALTER TABLE books ADD COLUMN IF NOT EXISTS series VARCHAR(255) AFTER edition",
        "ALTER TABLE books ADD COLUMN IF NOT EXISTS notes TEXT AFTER classification",
        "ALTER TABLE books ADD COLUMN IF NOT EXISTS age_min INT DEFAULT 0 AFTER children_section",
        "ALTER TABLE books ADD COLUMN IF NOT EXISTS age_max INT DEFAULT 100 AFTER age_min",
    ];
    
    foreach ($alterations as $sql) {
        try {
            $pdo->exec($sql);
            $messages[] = "Added columns to books table";
        } catch (Exception $e) {
            // Column might already exist
        }
    }
    
    // 2. Add missing columns to items table
    $itemAlterations = [
        "ALTER TABLE items ADD COLUMN IF NOT EXISTS call_number VARCHAR(50) AFTER barcode",
        "ALTER TABLE items ADD COLUMN IF NOT EXISTS copy_number INT DEFAULT 1 AFTER call_number",
        "ALTER TABLE items ADD COLUMN IF NOT EXISTS volume VARCHAR(50) AFTER copy_number",
        "ALTER TABLE items ADD COLUMN IF NOT EXISTS location VARCHAR(100) AFTER volume",
        "ALTER TABLE items ADD COLUMN IF NOT EXISTS acquisition_date DATE AFTER status",
    ];
    
    foreach ($itemAlterations as $sql) {
        try {
            $pdo->exec($sql);
            $messages[] = "Added columns to items table";
        } catch (Exception $e) {
            // Column might already exist
        }
    }
    
    // 3. Add columns to users table
    $userAlterations = [
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS department VARCHAR(255) AFTER phone",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS employee_id VARCHAR(50) AFTER department",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS address TEXT AFTER employee_id",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS date_of_birth DATE AFTER address",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS membership_category ENUM('standard', 'researcher', 'student', 'special') DEFAULT 'standard' AFTER status",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS membership_expiry DATE AFTER membership_category",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) AFTER membership_expiry",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_expires DATETIME AFTER reset_token",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS photo_path VARCHAR(255) AFTER reset_expires",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS id_card_path VARCHAR(255) AFTER photo_path",
    ];
    
    foreach ($userAlterations as $sql) {
        try {
            $pdo->exec($sql);
            $messages[] = "Added columns to users table";
        } catch (Exception $e) {
            // Column might already exist
        }
    }
    
    // 4. Create book_reservations table for holds
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS book_reservations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            book_id INT NOT NULL,
            user_id INT NOT NULL,
            item_id INT,
            reservation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            expiry_date DATE,
            status ENUM('pending', 'available', 'fulfilled', 'cancelled', 'expired') DEFAULT 'pending',
            notified TINYINT(1) DEFAULT 0,
            FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL,
            UNIQUE KEY unique_reservation (user_id, book_id, status)
        )
    ");
    $messages[] = "Created book_reservations table";
    
    // 5. Create membership_categories table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS membership_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            code VARCHAR(20) UNIQUE NOT NULL,
            description TEXT,
            max_books INT DEFAULT 5,
            loan_duration_days INT DEFAULT 14,
            max_renewals INT DEFAULT 2,
            overdue_fine_rate DECIMAL(5,2) DEFAULT 5.00,
            is_active TINYINT(1) DEFAULT 1
        )
    ");
    $messages[] = "Created membership_categories table";
    
    // Insert default membership categories
    $categories = [
        ['Standard Member', 'standard', 'Regular library members', 5, 14, 2, 5.00],
        ['Student', 'student', 'Students with valid ID', 10, 21, 3, 2.00],
        ['Researcher', 'researcher', 'Academic researchers', 20, 30, 5, 5.00],
        ['Special', 'special', 'Special arrangements', 30, 60, 10, 0.00]
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO membership_categories (name, code, description, max_books, loan_duration_days, max_renewals, overdue_fine_rate) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($categories as $cat) {
        $stmt->execute($cat);
    }
    $messages[] = "Added default membership categories";
    
    // 6. Create print_templates table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS print_templates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            template_name VARCHAR(100) NOT NULL,
            template_type ENUM('receipt', 'overdue', 'label', 'card', 'certificate') NOT NULL,
            template_content TEXT NOT NULL,
            is_default TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $messages[] = "Created print_templates table";
    
    // 7. Create overdue_slips table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS overdue_slips (
            id INT AUTO_INCREMENT PRIMARY KEY,
            loan_id INT NOT NULL,
            slip_content TEXT NOT NULL,
            printed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            printed_by INT,
            FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE
        )
    ");
    $messages[] = "Created overdue_slips table";
    
    // 8. Add columns to loans table
    $loanAlterations = [
        "ALTER TABLE loans ADD COLUMN IF NOT EXISTS staff_id INT AFTER user_id",
        "ALTER TABLE loans ADD COLUMN IF NOT EXISTS checkout_notes TEXT AFTER renewal_count",
    ];
    
    foreach ($loanAlterations as $sql) {
        try {
            $pdo->exec($sql);
            $messages[] = "Added columns to loans table";
        } catch (Exception $e) {}
    }
    
    // 9. Create SMS_logs table for tracking
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sms_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            phone VARCHAR(20),
            message TEXT NOT NULL,
            status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
            sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
    $messages[] = "Created sms_logs table";
    
    // 10. Create email_logs table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS email_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            email VARCHAR(255),
            subject VARCHAR(255),
            body TEXT,
            status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
            sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
    $messages[] = "Created email_logs table";
    
    // 11. Add barcode scanner support column
    try {
        $pdo->exec("ALTER TABLE items ADD COLUMN IF NOT EXISTS rfid_tag VARCHAR(100) AFTER barcode");
        $messages[] = "Added RFID tag column";
    } catch (Exception $e) {}
    
    // 12. Add print history
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS print_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            print_type ENUM('receipt', 'label', 'card', 'overdue', 'report') NOT NULL,
            record_id INT,
            printed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
    $messages[] = "Created print_history table";
    
    // 13. Add overdue notifications tracking
    try {
        $pdo->exec("ALTER TABLE loans ADD COLUMN IF NOT EXISTS overdue_notice_count INT DEFAULT 0");
        $pdo->exec("ALTER TABLE loans ADD COLUMN IF NOT EXISTS last_notice_date DATE");
        $messages[] = "Added overdue notification tracking to loans";
    } catch (Exception $e) {}
    
    // 14. Add settings for notifications
    $notificationSettings = [
        ['email_enabled', '1'],
        ['sms_enabled', '0'],
        ['overdue_reminder_days', '1,3,7'],
        ['auto_renewal_enabled', '1'],
        ['max_holds_per_user', '3'],
        ['hold_expiry_days', '7'],
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($notificationSettings as $setting) {
        $stmt->execute($setting);
    }
    $messages[] = "Added notification settings";
    
    // 15. Add link column to notifications table
    try {
        $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS link VARCHAR(500) AFTER is_read");
        $messages[] = "Added link column to notifications table";
    } catch (Exception $e) {}
    
    // 15b. Add new notification types
    try {
        $pdo->exec("ALTER TABLE notifications MODIFY COLUMN type ENUM('info', 'overdue', 'reservation', 'fine', 'announcement', 'system') DEFAULT 'info'");
        $messages[] = "Updated notification types";
    } catch (Exception $e) {}
    
    // 16. Create interlibrary_loans table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS interlibrary_loans (
            id INT AUTO_INCREMENT PRIMARY KEY,
            borrowing_library VARCHAR(255),
            lending_library VARCHAR(255),
            book_title VARCHAR(500),
            isbn VARCHAR(20),
            borrower_name VARCHAR(255),
            request_date DATE NOT NULL,
            due_date DATE,
            return_date DATE,
            status ENUM('pending', 'approved', 'lent', 'returned', 'overdue', 'cancelled') DEFAULT 'pending',
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $messages[] = "Created interlibrary_loans table";
    
    $success = true;
    
    // 17. DMS Enhancements - Add columns to digital_collections table
    $dmsAlterations = [
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS folder_id INT AFTER collection_type",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS file_path VARCHAR(500) AFTER access_type",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS file_name VARCHAR(255) AFTER file_path",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS file_size BIGINT AFTER file_name",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS file_type VARCHAR(50) AFTER file_size",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS version INT DEFAULT 1 AFTER file_type",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS keywords VARCHAR(500) AFTER version",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS subject VARCHAR(255) AFTER keywords",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS language VARCHAR(50) DEFAULT 'English' AFTER subject",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS doi VARCHAR(255) AFTER language",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS download_count INT DEFAULT 0 AFTER doi",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS created_by INT AFTER download_count",
        "ALTER TABLE digital_collections ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_by",
        "ALTER TABLE digital_collections MODIFY COLUMN collection_type ENUM('thesis', 'journal', 'ebook', 'report', 'multimedia', 'archive', 'policy', 'form') DEFAULT 'thesis'",
        "ALTER TABLE digital_collections MODIFY COLUMN status ENUM('draft', 'pending_review', 'published', 'archived') DEFAULT 'draft'",
        "ALTER TABLE digital_collections MODIFY COLUMN access_type ENUM('open', 'restricted', 'embargo', 'licensed') DEFAULT 'open'",
    ];
    
    foreach ($dmsAlterations as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Exception $e) {}
    }
    $messages[] = "Added DMS columns to digital_collections table";
    
    // 18. Create document_folders table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS document_folders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            parent_id INT,
            description TEXT,
            color VARCHAR(20) DEFAULT '#dc2626',
            icon VARCHAR(50) DEFAULT 'fa-folder',
            sort_order INT DEFAULT 0,
            created_by INT,
            is_public TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (parent_id) REFERENCES document_folders(id) ON DELETE SET NULL
        )
    ");
    $messages[] = "Created document_folders table";
    
    // Insert default folders
    $defaultFolders = [
        ['Theses & Dissertations', 'Academic research papers', '#3b82f6', 'fa-graduation-cap', 1],
        ['Journal Articles', 'Published journal articles', '#10b981', 'fa-newspaper', 2],
        ['E-Books', 'Electronic books and documents', '#f59e0b', 'fa-book', 3],
        ['Reports', 'Annual reports and special reports', '#8b5cf6', 'fa-chart-bar', 4],
        ['Policies & Procedures', 'Library policies and procedures', '#ef4444', 'fa-gavel', 5],
        ['Forms', 'Downloadable forms and templates', '#06b6d4', 'fa-file-alt', 6],
        ['Archives', 'Historical documents and archives', '#6b7280', 'fa-archive', 7],
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO document_folders (name, description, color, icon, sort_order) VALUES (?, ?, ?, ?, ?)");
    foreach ($defaultFolders as $folder) {
        $stmt->execute($folder);
    }
    $messages[] = "Created default document folders";
    
    // 19. Create document_versions table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS document_versions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            document_id INT NOT NULL,
            version_number INT NOT NULL,
            file_path VARCHAR(500),
            file_name VARCHAR(255),
            file_size BIGINT,
            changes TEXT,
            uploaded_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (document_id) REFERENCES digital_collections(id) ON DELETE CASCADE,
            FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
    $messages[] = "Created document_versions table";
    
    // 20. Create document_downloads table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS document_downloads (
            id INT AUTO_INCREMENT PRIMARY KEY,
            document_id INT NOT NULL,
            user_id INT,
            downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ip_address VARCHAR(45),
            FOREIGN KEY (document_id) REFERENCES digital_collections(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
    $messages[] = "Created document_downloads table";
    
    // 21. Create document_access table for permissions
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS document_access (
            id INT AUTO_INCREMENT PRIMARY KEY,
            document_id INT NOT NULL,
            user_id INT,
            role VARCHAR(50),
            can_view TINYINT(1) DEFAULT 1,
            can_download TINYINT(1) DEFAULT 1,
            can_edit TINYINT(1) DEFAULT 0,
            expires_at DATE,
            FOREIGN KEY (document_id) REFERENCES digital_collections(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    $messages[] = "Created document_access table";
    
    // 22. Add DMS index for faster searches
    try {
        $pdo->exec("ALTER TABLE digital_collections ADD FULLTEXT INDEX ft_search (title, description, author_name, keywords, subject)");
        $messages[] = "Added full-text search index";
    } catch (Exception $e) {}
    
    $messages[] = "DMS (Document Management System) enhancements complete!";
    
} catch (Exception $e) {
    $error = $e->getMessage();
    $success = false;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Upgrade - OSTSC Library</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { 
            background: #f5f5f5; 
            font-family: 'Segoe UI', sans-serif;
            padding: 40px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        h1 { 
            color: #1a1a1a; 
            margin-bottom: 30px;
            border-bottom: 3px solid #c41e3a;
            padding-bottom: 15px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .message {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin: 10px 0;
            border-radius: 0 5px 5px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #c41e3a;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-top: 20px;
        }
        .btn:hover { background: #a01830; }
        ul { padding-left: 20px; }
        li { padding: 8px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-database"></i> Database Upgrade Complete</h1>
        
        <?php if ($success): ?>
        <div class="success">
            <strong><i class="fas fa-check-circle"></i> All upgrades completed successfully!</strong>
        </div>
        
        <h3>Upgrades Applied:</h3>
        <ul>
            <?php foreach ($messages as $msg): ?>
            <li class="message">
                <i class="fas fa-check" style="color: #28a745;"></i> <?= htmlspecialchars($msg) ?>
            </li>
            <?php endforeach; ?>
        </ul>
        
        <h3 style="margin-top: 30px;">New Features Added:</h3>
        <ul>
            <li><strong>Book Reservations (Holds)</strong> - Users can reserve unavailable books</li>
            <li><strong>Membership Categories</strong> - Different loan limits for different member types</li>
            <li><strong>Print Templates</strong> - Customizable receipts and slips</li>
            <li><strong>RFID Support</strong> - Ready for barcode/RFID scanner integration</li>
            <li><strong>Email/SMS Logging</strong> - Track all communications</li>
            <li><strong>Overdue Notifications</strong> - Track notification history</li>
            <li><strong>Interlibrary Loans</strong> - Manage ILL requests</li>
            <li><strong>Enhanced User Profiles</strong> - Department, employee ID, membership category</li>
            <li><strong>Enhanced Book Records</strong> - Pages, edition, series, age range</li>
            <li><strong>Enhanced Item Records</strong> - Call number, copy number, volume, location</li>
            <li><strong>DMS Enhancements</strong> - Document folders, versioning, download tracking, access permissions</li>
        </ul>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="../admin/dashboard.php" class="btn">
                <i class="fas fa-cog"></i> Go to Admin Dashboard
            </a>
        </div>
        
        <?php else: ?>
        <div class="error">
            <strong><i class="fas fa-times-circle"></i> Error!</strong><br>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
