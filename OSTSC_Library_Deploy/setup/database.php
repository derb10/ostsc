<?php
$host = 'localhost';
$user = 'root';
$pass = '';

$success = false;
$error = '';
$tables_created = 0;

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS ostsc_library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE ostsc_library");
    
    $tables = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'member') DEFAULT 'member',
            phone VARCHAR(20),
            card_number VARCHAR(50),
            status ENUM('active', 'suspended', 'pending') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT
        )",
        "CREATE TABLE IF NOT EXISTS books (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(500) NOT NULL,
            author VARCHAR(255),
            isbn VARCHAR(20),
            publisher VARCHAR(255),
            publish_year INT,
            language VARCHAR(50) DEFAULT 'English',
            shelf_number VARCHAR(50),
            classification VARCHAR(100),
            description TEXT,
            item_type ENUM('book', 'reference', 'journal', 'thesis') DEFAULT 'book',
            category_id INT,
            withdrawn TINYINT(1) DEFAULT 0,
            opac_visible TINYINT(1) DEFAULT 1,
            is_featured TINYINT(1) DEFAULT 0,
            is_new_arrival TINYINT(1) DEFAULT 0,
            children_section TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            book_id INT NOT NULL,
            barcode VARCHAR(100) UNIQUE,
            status ENUM('available', 'borrowed', 'lost', 'damaged') DEFAULT 'available'
        )",
        "CREATE TABLE IF NOT EXISTS loans (
            id INT AUTO_INCREMENT PRIMARY KEY,
            item_id INT NOT NULL,
            user_id INT NOT NULL,
            loan_date DATE NOT NULL,
            due_date DATE NOT NULL,
            return_date DATE,
            renewal_count INT DEFAULT 0,
            status ENUM('active', 'returned', 'overdue') DEFAULT 'active'
        )",
        "CREATE TABLE IF NOT EXISTS rooms (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            room_number VARCHAR(20),
            floor VARCHAR(20),
            capacity INT DEFAULT 2,
            description TEXT,
            status ENUM('active', 'maintenance') DEFAULT 'active'
        )",
        "CREATE TABLE IF NOT EXISTS room_reservations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            room_id INT NOT NULL,
            user_id INT NOT NULL,
            reservation_date DATE NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            purpose TEXT,
            status ENUM('pending', 'approved', 'cancelled') DEFAULT 'pending'
        )",
        "CREATE TABLE IF NOT EXISTS events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            event_date DATE NOT NULL,
            start_time TIME,
            end_time TIME,
            location VARCHAR(255),
            organizer VARCHAR(255),
            max_participants INT,
            status ENUM('upcoming', 'completed', 'cancelled') DEFAULT 'upcoming'
        )",
        "CREATE TABLE IF NOT EXISTS event_registrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_id INT NOT NULL,
            user_id INT NOT NULL,
            status ENUM('registered', 'attended') DEFAULT 'registered'
        )",
        "CREATE TABLE IF NOT EXISTS feedback (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            name VARCHAR(255),
            email VARCHAR(255),
            message_type ENUM('feedback', 'complaint') DEFAULT 'feedback',
            rating INT,
            message TEXT NOT NULL,
            admin_response TEXT,
            status ENUM('pending', 'reviewed', 'responded') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            subject VARCHAR(255),
            message TEXT NOT NULL,
            status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS newsletter (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) UNIQUE NOT NULL,
            status ENUM('active', 'unsubscribed') DEFAULT 'active',
            subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS wishlists (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            book_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_wishlist (user_id, book_id)
        )",
        "CREATE TABLE IF NOT EXISTS staff_picks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            book_id INT NOT NULL,
            staff_name VARCHAR(255),
            recommendation TEXT,
            display_order INT DEFAULT 0
        )",
        "CREATE TABLE IF NOT EXISTS circulation_rules (
            id INT AUTO_INCREMENT PRIMARY KEY,
            rule_number INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            is_active TINYINT(1) DEFAULT 1
        )",
        "CREATE TABLE IF NOT EXISTS eresources (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(500) NOT NULL,
            resource_type ENUM('ebook', 'ejournal', 'database') NOT NULL,
            url VARCHAR(500),
            description TEXT,
            publisher VARCHAR(255),
            access_type ENUM('open', 'restricted', 'subscription') DEFAULT 'open'
        )",
        "CREATE TABLE IF NOT EXISTS settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT
        )",
        "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info', 'overdue', 'reservation', 'fine', 'announcement') DEFAULT 'info',
            is_read TINYINT(1) DEFAULT 0,
            link VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            type ENUM('info', 'event', 'holiday') DEFAULT 'info',
            is_published TINYINT(1) DEFAULT 0,
            start_date DATE,
            end_date DATE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS fines (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            loan_id INT,
            amount DECIMAL(10,2) NOT NULL,
            reason VARCHAR(255),
            status ENUM('pending', 'paid', 'waived') DEFAULT 'pending',
            paid_date DATE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS acquisitions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(500) NOT NULL,
            author VARCHAR(255),
            isbn VARCHAR(20),
            publisher VARCHAR(255),
            suggested_by INT,
            status ENUM('pending', 'ordered', 'received') DEFAULT 'pending',
            cost DECIMAL(10,2),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS audit_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            action VARCHAR(100) NOT NULL,
            table_name VARCHAR(100),
            record_id INT,
            details TEXT,
            ip_address VARCHAR(45),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS authorities (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type ENUM('author', 'subject') NOT NULL,
            name VARCHAR(255) NOT NULL,
            use_count INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS digital_collections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(500) NOT NULL,
            description TEXT,
            collection_type ENUM('thesis', 'journal', 'multimedia') DEFAULT 'thesis',
            author_name VARCHAR(255),
            year INT,
            access_type ENUM('open', 'restricted') DEFAULT 'open',
            status ENUM('published', 'archived') DEFAULT 'published',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS notices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            notice_type ENUM('overdue', 'news', 'system') DEFAULT 'news',
            sent_to ENUM('all', 'member') DEFAULT 'all',
            is_sent TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )"
    ];
    
    foreach ($tables as $sql) {
        $pdo->exec($sql);
        $tables_created++;
    }
    
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT IGNORE INTO users (name, email, password, role, card_number) VALUES (?, ?, ?, ?, ?)")
        ->execute(['Administrator', 'admin@ostsc.org.et', $adminPassword, 'admin', 'OSTSC-ADMIN001']);
    
    $categories = [
        ['All Books', 'Complete book collection'],
        ['Elementary and High School Text Books', 'Educational textbooks for K-12'],
        ['Computer Science', 'Computing and IT resources'],
        ['Philosophy and Psychology', 'Philosophy, ethics, and psychology'],
        ['Religion', 'Religious and spiritual texts'],
        ['Social Sciences', 'Sociology, economics, politics'],
        ['Languages', 'Language learning resources'],
        ['Natural Science', 'Biology, chemistry, physics'],
        ['Literature', 'Fiction, poetry, drama'],
        ['History and Geography', 'Historical and geographical studies'],
        ['Technology', 'Engineering and applied sciences'],
        ['Art and Creation', 'Visual arts and creative works'],
        ['Ethiopian Collection', 'Ethiopian and Eritrean heritage'],
        ['Reference', 'Dictionaries, encyclopedias, atlases']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO categories (name, description) VALUES (?, ?)");
    foreach ($categories as $cat) { $stmt->execute($cat); }
    
    $rooms = [
        ['Individual Study Room 1', 'S-01', 'Floor 2', 2, 'Quiet study room for individual use.'],
        ['Individual Study Room 2', 'S-02', 'Floor 2', 2, 'Another quiet study room.'],
        ['Group Study Room A', 'G-01', 'Floor 2', 6, 'Ideal for collaborative projects.'],
        ['Group Study Room B', 'G-02', 'Floor 2', 8, 'Larger group room.'],
        ['Multimedia Room', 'M-01', 'Floor 1', 10, 'Equipped with advanced technology.']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO rooms (name, room_number, floor, capacity, description) VALUES (?, ?, ?, ?, ?)");
    foreach ($rooms as $room) { $stmt->execute($room); }
    
    $rules = [
        [1, 'Guarantee Letter Required', 'A guarantee letter is required for book borrowing.'],
        [2, 'Timely Return', 'Members should return borrowed books timely.'],
        [3, 'Good Condition', 'Members should return books in good condition.'],
        [4, 'Renewal Notice', 'Notify library ahead of time for renewals.'],
        [5, 'No Food/Drinks', 'Avoid food and drinks while reading.'],
        [6, 'Page Care', "Don't unfold pages of books."],
        [7, 'Book Integrity', 'Do not dismantle books.'],
        [8, 'Page Count Verification', 'Library registers page count before/after.'],
        [9, 'Reading Location', 'Do not read books in inappropriate places.'],
        [10, 'No Writing on Books', "Don't write or highlight on books."],
        [11, 'No Transfer', "Don't pass books to third parties."],
        [12, 'Keep Book Jacket', 'Removing book jackets is forbidden.'],
        [13, 'Alert Reading', "Don't borrow unless you're alert enough to read."],
        [14, 'Personal Care', 'Keep borrowed books safe.'],
        [15, 'Lost/Damaged Replacement', 'Pay current market price for lost/damaged books.']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO circulation_rules (rule_number, title, description) VALUES (?, ?, ?)");
    foreach ($rules as $rule) { $stmt->execute($rule); }
    
    $sampleBooks = [
        ['Unapologetic Theology', 'Placher William C', '9780664236501', 'Westminster John Knox Press', 2010, 'Theology'],
        ['Introduction to Computer Science', 'John Smith', '9780132167001', 'Pearson', 2015, 'Computer Science'],
        ['Philosophy of Mind', 'David Hume', '9780199644967', 'Oxford University Press', 2014, 'Philosophy and Psychology'],
        ['Natural Science Fundamentals', 'Jane Doe', '9780321909107', 'Pearson', 2018, 'Natural Science'],
        ['Ethiopian History', 'Bekele Geresu', '9781512345678', 'Addis Ababa University Press', 2012, 'Ethiopian Collection'],
        ['Modern Literature', 'Tadesse Haile', '9781234567890', 'Shama Books', 2015, 'Literature'],
        ['Ethics and Morality', 'Michael Sandel', '9780312436594', 'Farrar, Straus and Giroux', 2009, 'Philosophy and Psychology'],
        ['Digital Systems', 'Morris Mano', '9780131989245', 'Pearson', 2016, 'Technology'],
        ['Ancient Ethiopian Civilization', 'Sergew Hable Selassie', '9780821412345', 'Ohio University Press', 1972, 'Ethiopian Collection'],
        ['Amharic Grammar', 'Apollinaire Taha', '9781513456789', 'Federal Democratic Republic', 2011, 'Languages'],
        ['Organic Chemistry', 'Paula Bruice', '9780134048903', 'Pearson', 2017, 'Natural Science'],
        ['Art History of Ethiopia', 'Ruth Hershler', '9780896723456', 'University of Texas Press', 2015, 'Art and Creation'],
        ['Data Structures', 'Robert Lafore', '9780672324536', 'Sams Publishing', 2002, 'Computer Science'],
        ['Introduction to Psychology', 'David Myers', '9781464108556', 'Worth Publishers', 2015, 'Philosophy and Psychology'],
        ['Molecular Biology', 'Bruce Alberts', '9780815344643', 'Garland Science', 2014, 'Natural Science']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO books (title, author, isbn, publisher, publish_year, category_id, language, opac_visible, is_new_arrival) VALUES (?, ?, ?, ?, ?, ?, 'English', 1, 1)");
    foreach ($sampleBooks as $index => $book) {
        try {
            $stmt->execute($book);
            $bookId = $pdo->lastInsertId();
            $pdo->exec("INSERT IGNORE INTO items (book_id, barcode, status) VALUES ($bookId, 'BK" . str_pad($bookId, 6, '0', STR_PAD_LEFT) . "', 'available')");
            $pdo->exec("INSERT IGNORE INTO staff_picks (book_id, staff_name, recommendation) VALUES ($bookId, 'Library Staff', 'Highly recommended reading.')");
        } catch (Exception $e) {}
    }
    
    $nextWeek = date('Y-m-d', strtotime('+7 days'));
    $nextWeek2 = date('Y-m-d', strtotime('+14 days'));
    $nextMonth = date('Y-m-d', strtotime('+30 days'));
    $nextMonth2 = date('Y-m-d', strtotime('+45 days'));
    
    $events = [
        ['Book Reading: Ethiopian Literature', 'Join us for an engaging reading from classic Ethiopian authors.', $nextWeek, '10:00', '12:00', 'Main Hall', 'OSTSC Library', 50],
        ['Research Workshop: Academic Writing', 'Learn essential skills for academic research and writing.', $nextWeek2, '14:00', '16:00', 'Conference Room A', 'University Partnership', 30],
        ['Children Story Time', 'Weekly story time for children ages 4-10.', $nextMonth, '10:00', '11:00', 'Children Section', 'OSTSC Library', 20],
        ['Digital Literacy Training', 'Free workshop on basic computer skills.', $nextMonth2, '09:00', '12:00', 'Computer Lab', 'ICT Department', 25],
        ['Book Club Meeting: African Authors', 'Monthly book club discussing African authors.', $nextMonth, '15:00', '17:00', 'Reading Lounge', 'Book Club', 15]
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO events (title, description, event_date, start_time, end_time, location, organizer, max_participants) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($events as $event) { $stmt->execute($event); }
    
    $eresources = [
        ['JSTOR', 'database', 'https://www.jstor.org', 'Complete archive of core academic journals.', 'JSTOR', 'subscription'],
        ['Google Scholar', 'database', 'https://scholar.google.com', 'Free web search engine for scholarly literature.', 'Google', 'open'],
        ['Project Gutenberg', 'ebook', 'https://www.gutenberg.org', 'Over 60,000 free e-books.', 'Project Gutenberg', 'open'],
        ['Ethiopian Digital Library', 'ejournal', 'https://www.ethiopianlibraries.gov.et', 'Ethiopian scholarly works.', 'Ethiopian Government', 'open'],
        ['PubMed Central', 'ejournal', 'https://pubmed.ncbi.nlm.nih.gov/', 'Free full-text biomedical literature.', 'NIH', 'open'],
        ['Open Library', 'ebook', 'https://openlibrary.org', 'Open source library catalog.', 'Internet Archive', 'open'],
        ['Research4Life', 'database', 'https://www.research4life.org', 'Peer-reviewed content for developing countries.', 'UN/WHO', 'subscription'],
        ['Oxford Academic', 'ejournal', 'https://academic.oup.com', 'Journals from Oxford University Press.', 'Oxford University Press', 'subscription'],
        ['Ethiopian Journal of Education', 'ejournal', '', 'Peer-reviewed journal on Ethiopian education.', 'Addis Ababa University', 'open'],
        ['African Online Journals', 'ejournal', 'http://www.ajol.info', 'African Journals OnLine - 500+ journals.', 'AJOL', 'open']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO eresources (title, resource_type, url, description, publisher, access_type) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($eresources as $resource) { $stmt->execute($resource); }
    
    $settings = [
        ['library_name', 'Oromia Science and Technology Science Cafe (OSTSC)'],
        ['library_address', 'Adama, Oromia Region, Ethiopia'],
        ['library_phone', '+251 22 123 4567'],
        ['library_email', 'admin@ostsc.org.et'],
        ['opening_hours_weekday', '8:00 AM - 8:00 PM'],
        ['opening_hours_saturday', '9:00 AM - 6:00 PM'],
        ['opening_hours_sunday', 'Closed'],
        ['loan_duration_days', '14'],
        ['max_books_per_member', '5'],
        ['max_renewal_count', '2'],
        ['overdue_fine_per_day', '5.00'],
        ['welcome_message', 'Welcome to Oromia Science Cafe Library!']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($settings as $setting) { $stmt->execute($setting); }
    
    $pdo->exec("INSERT IGNORE INTO announcements (title, content, type, is_published) VALUES ('Welcome to Oromia Science Cafe Library', 'We are excited to serve you with our comprehensive collection. Please read our circulation rules before borrowing.', 'info', 1)");
    
    $success = true;
    
} catch (PDOException $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oromia Science Cafe Library - Database Setup</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 30px;
        }
        .logo svg { width: 60px; height: 60px; }
        .logo-text { font-size: 1.8rem; font-weight: bold; color: #1a1a1a; }
        .logo-text span { color: #c41e3a; }
        h1 { text-align: center; color: #1a1a1a; margin-bottom: 30px; font-size: 1.8rem; }
        .alert {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .info-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .info-box h3 { margin-bottom: 15px; color: #1a1a1a; }
        .info-box ul { list-style: none; }
        .info-box li {
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
        }
        .info-box li:last-child { border-bottom: none; }
        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 25px;
        }
        .btn {
            padding: 15px 30px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }
        .btn-primary { background: #c41e3a; color: white; }
        .btn-primary:hover { background: #a01830; }
        .btn-dark { background: #1a1a1a; color: white; }
        .btn-dark:hover { background: #333; }
        .credentials {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .credentials h3 { color: #856404; margin-bottom: 15px; }
        .credentials ul { list-style: none; }
        .credentials li { padding: 8px 0; display: flex; justify-content: space-between; }
        .credentials strong { color: #856404; }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <svg viewBox="0 0 100 100">
                <rect x="5" y="5" width="90" height="30" fill="#1a1a1a"/>
                <rect x="5" y="35" width="90" height="30" fill="#c41e3a"/>
                <rect x="5" y="65" width="90" height="30" fill="#ffffff"/>
            </svg>
            <span class="logo-text">OSTSC <span>Library</span></span>
        </div>
        
        <h1>Database Setup</h1>
        
        <?php if ($success): ?>
        <div class="alert alert-success">
            <strong><i class="fas fa-check-circle"></i> Success!</strong><br>
            Database setup completed successfully!
        </div>
        
        <div class="info-box">
            <h3>Database Information</h3>
            <ul>
                <li><span>Database Name:</span> <strong>ostsc_library</strong></li>
                <li><span>Tables Created:</span> <strong><?= $tables_created ?></strong></li>
                <li><span>Sample Books:</span> <strong>15</strong></li>
                <li><span>Sample Events:</span> <strong>5</strong></li>
                <li><span>Circulation Rules:</span> <strong>15</strong></li>
                <li><span>E-Resources:</span> <strong>10</strong></li>
            </ul>
        </div>
        
        <div class="credentials">
            <h3><i class="fas fa-key"></i> Admin Login Credentials</h3>
            <ul>
                <li><span>Email:</span> <strong>admin@ostsc.org.et</strong></li>
                <li><span>Password:</span> <strong>admin123</strong></li>
            </ul>
        </div>
        
        <div class="btn-group">
            <a href="../index.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Go to Library Website
            </a>
            <a href="../admin/dashboard.php" class="btn btn-dark">
                <i class="fas fa-cog"></i> Admin Dashboard
            </a>
        </div>
        
        <?php elseif ($error): ?>
        <div class="alert alert-error">
            <strong><i class="fas fa-times-circle"></i> Error!</strong><br>
            <?= htmlspecialchars($error) ?>
        </div>
        <p>Please make sure:</p>
        <ul style="margin:15px 0;padding-left:20px;color:#666;">
            <li>XAMPP MySQL service is running</li>
            <li>MySQL credentials are correct in config.php</li>
        </ul>
        <?php endif; ?>
    </div>
</body>
</html>
