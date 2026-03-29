<?php
require_once '../config/config.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$db = Database::getInstance();

$query = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'all';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
$offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

try {
    $results = [];
    $total = 0;
    
    if (!empty($query)) {
        $searchTerm = "%{$query}%";
        $params = [$searchTerm, $searchTerm, $searchTerm];
        
        $whereClause = "WHERE (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
        $whereClause .= " AND b.opac_visible = 1 AND b.withdrawn = 0";
        
        $countSql = "SELECT COUNT(*) as total FROM books b {$whereClause}";
        $total = $db->fetchOne($countSql, $params)['total'] ?? 0;
        
        $sql = "SELECT b.*, c.name as category_name,
            (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as available_items,
            (SELECT COUNT(*) FROM items WHERE book_id = b.id) as total_items
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            {$whereClause}
            ORDER BY b.title ASC
            LIMIT {$limit} OFFSET {$offset}";
        
        $books = $db->fetchAll($sql, $params);
        
        $results = array_map(function($book) {
            return [
                'id' => intval($book['id']),
                'title' => $book['title'],
                'author' => $book['author'] ?? 'Unknown',
                'isbn' => $book['isbn'] ?? '',
                'publisher' => $book['publisher'] ?? '',
                'year' => $book['publish_year'] ?? '',
                'language' => $book['language'] ?? 'English',
                'category' => $book['category_name'] ?? '',
                'available' => intval($book['available_items']),
                'total' => intval($book['total_items']),
                'shelf_number' => $book['shelf_number'] ?? ''
            ];
        }, $books);
    }
    
    echo json_encode([
        'success' => true,
        'query' => $query,
        'total' => $total,
        'limit' => $limit,
        'offset' => $offset,
        'results' => $results
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
