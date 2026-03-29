<?php
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("USE ostsc_library");
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("TRUNCATE TABLE items");
    $pdo->exec("TRUNCATE TABLE books");
    $pdo->exec("TRUNCATE TABLE staff_picks");
    $pdo->exec("TRUNCATE TABLE authorities");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    $categoryMap = [
        'All Books' => 1,
        'Elementary and High School Text Books' => 2,
        'Computer Science' => 3,
        'Philosophy and Psychology' => 4,
        'Religion' => 5,
        'Social Sciences' => 6,
        'Natural Science' => 7,
        'Literature' => 8,
        'Children\'s Section' => 9,
        'History and Geography' => 10,
        'Technology' => 11,
        'Ethiopian Collection' => 12,
        'Reference' => 13,
        'Languages' => 14,
        'Art and Creation' => 15
    ];
    
    $books = [
        ['Unapologetic Theology', 'Placher William C', '9780664236501', 'Westminster John Knox Press', 2010, 'Religion', 1, 'English'],
        ['Introduction to Computer Science', 'John Smith', '9780132167001', 'Pearson', 2015, 'Computer Science', 1, 'English'],
        ['Philosophy of Mind', 'David Hume', '9780199644967', 'Oxford University Press', 2014, 'Philosophy and Psychology', 1, 'English'],
        ['Natural Science Fundamentals', 'Jane Doe', '9780321909107', 'Pearson', 2018, 'Natural Science', 1, 'English'],
        ['Ethiopian History', 'Bekele Geresu', '9781512345678', 'Addis Ababa University Press', 2012, 'Ethiopian Collection', 1, 'English'],
        ['Modern Literature', 'Tadesse Haile', '9781234567890', 'Shama Books', 2015, 'Literature', 1, 'Amharic'],
        ['Ethics and Morality', 'Michael Sandel', '9780312436594', 'Farrar, Straus and Giroux', 2009, 'Philosophy and Psychology', 1, 'English'],
        ['Digital Systems', 'Morris Mano', '9780131989245', 'Pearson', 2016, 'Technology', 1, 'English'],
        ['Ancient Ethiopian Civilization', 'Sergew Hable Selassie', '9780821412345', 'Ohio University Press', 1972, 'Ethiopian Collection', 1, 'English'],
        ['Amharic Grammar', 'Apollinaire Taha', '9781513456789', 'Federal Democratic Republic', 2011, 'Languages', 1, 'Amharic'],
        ['Organic Chemistry', 'Paula Bruice', '9780134048903', 'Pearson', 2017, 'Natural Science', 1, 'English'],
        ['Art History of Ethiopia', 'Ruth Hershler', '9780896723456', 'University of Texas Press', 2015, 'Art and Creation', 1, 'English'],
        ['Data Structures', 'Robert Lafore', '9780672324536', 'Sams Publishing', 2002, 'Computer Science', 1, 'English'],
        ['Introduction to Psychology', 'David Myers', '9781464108556', 'Worth Publishers', 2015, 'Philosophy and Psychology', 1, 'English'],
        ['Molecular Biology', 'Bruce Alberts', '9780815344643', 'Garland Science', 2014, 'Natural Science', 1, 'English'],
        
        ['The Oromo Nation: History and Traditions', 'Mohammed Hassen', '9789994485010', 'Addis Ababa University', 2003, 'Ethiopian Collection', 1, 'English'],
        ['Gada: The Oromo Political System', 'Asmarom Legesse', '9780852557694', 'HAAN Publishing', 2006, 'Ethiopian Collection', 1, 'English'],
        ['The Ethiopian Orthodox Church', 'Steven Kaplan', '9781593330295', 'Red Sea Press', 2005, 'Religion', 1, 'English'],
        ['Islam in Ethiopia', 'J Spencer Trimingham', '9780714614361', 'Oxford University Press', 1965, 'Religion', 1, 'English'],
        ['The Battle of Adwa', 'Bahru Zewde', '9781569020448', 'Shama Books', 2005, 'Ethiopian Collection', 1, 'English'],
        ['The Horn of Africa in History', 'Saheed Adejumobi', '9781592212042', 'University Press', 2006, 'History and Geography', 1, 'English'],
        
        ['Machine Learning Fundamentals', 'Tom Mitchell', '9780070428072', 'McGraw-Hill', 1997, 'Computer Science', 1, 'English'],
        ['Artificial Intelligence: A Modern Approach', 'Stuart Russell', '9780136042594', 'Pearson', 2020, 'Computer Science', 1, 'English'],
        ['Database System Concepts', 'Silberschatz Korth', '9780078022159', 'McGraw-Hill', 2019, 'Computer Science', 1, 'English'],
        ['Operating System Concepts', 'Abraham Silberschatz', '9781118063330', 'Wiley', 2018, 'Computer Science', 1, 'English'],
        ['Computer Networks', 'Andrew Tanenbaum', '9780132126953', 'Pearson', 2010, 'Computer Science', 1, 'English'],
        ['Software Engineering', 'Ian Sommerville', '9780133943030', 'Pearson', 2015, 'Computer Science', 1, 'English'],
        
        ['Calculus: Early Transcendentals', 'James Stewart', '9781285741550', 'Cengage', 2015, 'Natural Science', 1, 'English'],
        ['Physics for Scientists and Engineers', 'Raymond Serway', '9781133947271', 'Cengage', 2013, 'Natural Science', 1, 'English'],
        ['General Chemistry', 'Ralph Petrucci', '9780321910417', 'Pearson', 2017, 'Natural Science', 1, 'English'],
        ['Introduction to Biology', 'Neil Campbell', '9780321742358', 'Pearson', 2012, 'Natural Science', 1, 'English'],
        
        ['The Federal Democratic Republic of Ethiopia Constitution', 'Government of Ethiopia', '9789994455013', 'Federal Printers', 1995, 'Social Sciences', 1, 'English'],
        ['Development Economics', 'Michael Todaro', '9780190224058', 'Oxford University Press', 2014, 'Social Sciences', 1, 'English'],
        ['Introduction to Sociology', 'Anthony Giddens', '9780393937653', 'Norton', 2017, 'Social Sciences', 1, 'English'],
        ['Political Science', 'Andrew Heywood', '9781137605124', 'Red Globe Press', 2017, 'Social Sciences', 1, 'English'],
        
        ['Oromo-English Dictionary', 'Ciarunji Chesaina', '9780863721630', 'Routledge', 1997, 'Languages', 1, 'English'],
        ['English-Amharic Dictionary', 'Amsalu Aklilu', '9780911119400', 'Tossa Graphics', 1998, 'Languages', 1, 'Amharic'],
        ['Tigrinya Grammar', 'Sarah Hieri', '9781457507924', 'CreateSpace', 2011, 'Languages', 1, 'English'],
        
        ['Pride and Prejudice', 'Jane Austen', '9780141439518', 'Penguin Classics', 2003, 'Literature', 1, 'English'],
        ['To Kill a Mockingbird', 'Harper Lee', '9780061120084', 'Harper Perennial', 2006, 'Literature', 1, 'English'],
        ['Things Fall Apart', 'Chinua Achebe', '9780385333481', 'Heinemann', 1994, 'Literature', 1, 'English'],
        ['The Chronicles of Narnia', 'C.S. Lewis', '9780060234814', 'HarperCollins', 2005, 'Literature', 1, 'English'],
        ['Fahrenheit 451', 'Ray Bradbury', '9781451673319', 'Simon & Schuster', 2013, 'Literature', 1, 'English'],
        
        ['Yohannes IV: Emperor of Ethiopia', 'Harold Courlander', '9780513026700', 'Random House', 1977, 'Ethiopian Collection', 1, 'English'],
        ['The Lion of Judah in the Naval War', 'William Davis', '9781592210178', 'Red Sea Press', 1998, 'Ethiopian Collection', 1, 'English'],
        ['Traditional Music of Ethiopia', 'Pekka Gtu', '9789517922019', 'FENNOGE', 1990, 'Art and Creation', 1, 'English'],
        
        ['Web Development with PHP', 'Laravel Team', '9781491907272', 'O\'Reilly', 2018, 'Computer Science', 1, 'English'],
        ['JavaScript: The Good Parts', 'Douglas Crockford', '9780596517748', 'O\'Reilly', 2008, 'Computer Science', 1, 'English'],
        ['Python Programming for Beginners', 'Mark Lutz', '9781492051387', 'O\'Reilly', 2020, 'Computer Science', 1, 'English'],
        
        ['Children\'s Bible Stories in Amharic', 'Mesfin Aklilu', '9789994455020', 'Ethiopian Orthodox Church', 2015, 'Children\'s Section', 1, 'Amharic'],
        ['Afan Oromo Children\'s Tales', 'Obsa Dibaba', '9789994485027', 'Adama University', 2010, 'Children\'s Section', 1, 'Oromiffa'],
        ['Math Adventures for Kids', 'Sarah Johnson', '9781491907272', 'Children\'s Press', 2018, 'Elementary and High School Text Books', 1, 'English'],
        ['Science Experiments for Students', 'Robert Walker', '9781411470681', 'Flash Kids', 2014, 'Elementary and High School Text Books', 1, 'English'],
        ['Geography of Ethiopia', 'Tadesse Kiru', '9789994455034', 'Ministry of Education', 2012, 'Elementary and High School Text Books', 1, 'Amharic'],
        ['Amharic Reading Workbook', 'Bekele Belete', '9789994455041', 'Federal Democratic Republic', 2010, 'Elementary and High School Text Books', 1, 'Amharic'],
        
        ['Introduction to Information Systems', 'George Marakas', '9781118769423', 'Wiley', 2015, 'Technology', 1, 'English'],
        ['Renewable Energy Systems', 'Frederick Balam', '9780128040390', 'Academic Press', 2017, 'Technology', 1, 'English'],
        ['Engineering Ethics', 'Charles Harris', '9781305502533', 'Cengage', 2016, 'Technology', 1, 'English'],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO books (title, author, isbn, publisher, publish_year, category_id, language, opac_visible, is_new_arrival, shelf_number, classification) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1, ?, ?)");
    
    foreach ($books as $index => $book) {
        $shelfNum = 'SH' . str_pad(($index + 1), 4, '0', STR_PAD_LEFT);
        $class = substr($book[3], 0, 3) . str_pad($index + 1, 4, '0');
        $categoryName = $book[5];
        $categoryId = isset($categoryMap[$categoryName]) ? $categoryMap[$categoryName] : 1;
        
        $stmt->execute([$book[0], $book[1], $book[2], $book[3], $book[4], $categoryId, $book[6], $shelfNum, $class]);
        $bookId = $pdo->lastInsertId();
        
        $pdo->exec("INSERT INTO items (book_id, barcode, status) VALUES ($bookId, 'BK" . str_pad($bookId, 6, '0', STR_PAD_LEFT) . "', 'available')");
        
        $pdo->exec("INSERT INTO authorities (type, name) VALUES ('author', '" . str_replace("'", "''", $book[1]) . "')");
        $pdo->exec("INSERT INTO authorities (type, name) VALUES ('subject', '" . str_replace("'", "''", $book[5]) . "')");
        
        if (rand(0, 2) === 0) {
            $pdo->exec("INSERT INTO staff_picks (book_id, staff_name, recommendation) VALUES ($bookId, 'Library Staff', 'Highly recommended for all readers.')");
        }
    }
    
    $result = [
        'success' => true,
        'books_added' => count($books),
        'message' => 'Extended sample data added successfully!'
    ];
    
} catch (Exception $e) {
    $result = ['success' => false, 'error' => $e->getMessage()];
}

header('Content-Type: application/json');
echo json_encode($result, JSON_PRETTY_PRINT);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Sample Data - OSTSC Library</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f5f5f5; padding: 40px; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #1a1a1a; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .btn { display: inline-block; padding: 12px 24px; background: #c41e3a; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        .btn:hover { background: #a01830; }
    </style>
</head>
<body>
    <div class="container">
        <h1>OSTSC Library - Extended Sample Data</h1>
        <?php if ($result['success']): ?>
        <div class="success">
            <h2>Success!</h2>
            <p><strong>Books added:</strong> <?= $result['books_added'] ?></p>
            <p><?= $result['message'] ?></p>
        </div>
        <a href="../index.php" class="btn">Go to Library</a>
        <?php else: ?>
        <div class="error">
            <h2>Error</h2>
            <p><?= htmlspecialchars($result['error']) ?></p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
