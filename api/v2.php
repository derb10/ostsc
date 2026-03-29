<?php
/**
 * OSTSC Library - REST API v2
 * Complete CRUD API for all library operations
 * 
 * Authentication: Pass API key in header: Authorization: Bearer <api_key>
 * Or pass user token in session
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/LibraryEnhancer.php';
require_once __DIR__ . '/../includes/ReadingTracker.php';
require_once __DIR__ . '/../includes/RecommendationEngine.php';
require_once __DIR__ . '/../includes/JWTAuth.php';

$db = Database::getInstance();
$enhancer = new LibraryEnhancer();
$tracker = new ReadingTracker();
$recommender = new RecommendationEngine();
$jwt = new JWTAuth();

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/ostsc/api/v2.php', '', $path);
$path = trim($path, '/');
$parts = $path ? explode('/', $path) : [];
$resource = $parts[0] ?? '';
$id = intval($parts[1] ?? 0);

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// Get query params
$query = $_GET;

$response = ['success' => false, 'data' => null, 'error' => null, 'meta' => []];

try {
    switch ($resource) {
        // ============================================
        // AUTHENTICATION
        // ============================================
        case 'auth':
            if ($method === 'POST') {
                $action = $parts[1] ?? $input['action'] ?? 'login';
                
                if ($action === 'login') {
                    $email = trim($input['email'] ?? '');
                    $password = $input['password'] ?? '';
                    
                    if (empty($email) || empty($password)) {
                        $response['error'] = 'Email and password required';
                        break;
                    }
                    
                    $user = $db->fetchOne("SELECT * FROM users WHERE email = ? AND status = 'active'", [$email]);
                    
                    if ($user && password_verify($password, $user['password_hash'] ?? '')) {
                        $token = $jwt->generateToken($user['id'], $user['role'] ?? 'member');
                        $response['success'] = true;
                        $response['data'] = [
                            'token' => $token,
                            'user' => [
                                'id' => $user['id'],
                                'name' => $user['name'],
                                'email' => $user['email'],
                                'role' => $user['role'] ?? 'member'
                            ]
                        ];
                    } else {
                        $response['error'] = 'Invalid credentials';
                    }
                } elseif ($action === 'refresh') {
                    $token = $jwt->getBearerToken();
                    $new_token = $jwt->refreshToken($token);
                    if ($new_token) {
                        $response['success'] = true;
                        $response['data'] = ['token' => $new_token];
                    } else {
                        $response['error'] = 'Invalid token';
                    }
                } elseif ($action === 'logout') {
                    $token = $jwt->getBearerToken();
                    $jwt->revokeToken($token);
                    $response['success'] = true;
                    $response['data'] = ['message' => 'Logged out'];
                } elseif ($action === 'me') {
                    $auth = $jwt->authenticate();
                    if ($auth['authenticated']) {
                        $response['success'] = true;
                        $response['data'] = $auth;
                    } else {
                        $response['error'] = $auth['error'];
                    }
                }
            }
            break;
            
        // ============================================
        // BOOKS
        // ============================================
        case 'books':
            if ($method === 'GET') {
                if ($id > 0) {
                    // Get single book
                    $book = $db->fetchOne("
                        SELECT b.*, c.name as category_name,
                            (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as available_count,
                            (SELECT COUNT(*) FROM items WHERE book_id = b.id) as total_copies
                        FROM books b 
                        LEFT JOIN categories c ON b.category_id = c.id 
                        WHERE b.id = ? AND b.opac_visible = 1 AND b.withdrawn = 0
                    ", [$id]);
                    
                    if ($book) {
                        $book['cover_image_url'] = !empty($book['cover_image']) ? $book['cover_image'] : ($enhancer->getCoverImage($book) ?? '');
                        $book['related_books'] = $enhancer->getRelatedBooks($id, 5);
                        $response['success'] = true;
                        $response['data'] = $book;
                    } else {
                        $response['error'] = 'Book not found';
                    }
                } else {
                    // List books
                    $page = max(1, intval($query['page'] ?? 1));
                    $perPage = min(50, intval($query['per_page'] ?? 20));
                    $offset = ($page - 1) * $perPage;
                    
                    $where = "WHERE b.opac_visible = 1 AND b.withdrawn = 0";
                    $params = [];
                    
                    if (!empty($query['search'])) {
                        $where .= " AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
                        $params = ["%{$query['search']}%", "%{$query['search']}%", "%{$query['search']}%"];
                    }
                    
                    if (!empty($query['category'])) {
                        $where .= " AND b.category_id = ?";
                        $params[] = intval($query['category']);
                    }
                    
                    if (!empty($query['language'])) {
                        $where .= " AND b.language = ?";
                        $params[] = $query['language'];
                    }
                    
                    $total = $db->fetchOne("SELECT COUNT(*) as count FROM books b {$where}", $params)['count'];
                    
                    $books = $db->fetchAll("
                        SELECT b.*, c.name as category_name,
                            (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as available_count
                        FROM books b 
                        LEFT JOIN categories c ON b.category_id = c.id 
                        {$where}
                        ORDER BY b.created_at DESC
                        LIMIT {$perPage} OFFSET {$offset}
                    ", $params);
                    
                    foreach ($books as &$book) {
                        $book['cover_image_url'] = !empty($book['cover_image']) ? $book['cover_image'] : ($enhancer->getCoverImage($book) ?? '');
                    }
                    unset($book);
                    
                    $response['success'] = true;
                    $response['data'] = $books;
                    $response['meta'] = [
                        'total' => $total,
                        'page' => $page,
                        'per_page' => $perPage,
                        'total_pages' => ceil($total / $perPage)
                    ];
                }
            }
            break;
            
        // ============================================
        // SEARCH
        // ============================================
        case 'search':
            if ($method === 'GET') {
                $q = trim($query['q'] ?? '');
                if (empty($q)) {
                    $response['error'] = 'Search query required';
                    break;
                }
                
                $page = max(1, intval($query['page'] ?? 1));
                $perPage = min(50, intval($query['per_page'] ?? 20));
                $offset = ($page - 1) * $perPage;
                
                $where = "WHERE b.opac_visible = 1 AND b.withdrawn = 0 AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.classification LIKE ?)";
                $params = ["%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%"];
                
                $total = $db->fetchOne("SELECT COUNT(*) as count FROM books b {$where}", $params)['count'];
                
                $books = $db->fetchAll("
                    SELECT b.*, c.name as category_name,
                        (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as available_count
                    FROM books b 
                    LEFT JOIN categories c ON b.category_id = c.id 
                    {$where}
                    ORDER BY b.created_at DESC
                    LIMIT {$perPage} OFFSET {$offset}
                ", $params);
                
                // Get suggestion if no results
                $suggestion = null;
                if ($total == 0) {
                    $suggestion = $enhancer->getSearchSuggestion($q);
                }
                
                // Track search
                $enhancer->trackSearch($q, $total, null, 'api');
                
                $response['success'] = true;
                $response['data'] = [
                    'query' => $q,
                    'books' => $books,
                    'suggestion' => $suggestion
                ];
                $response['meta'] = [
                    'total' => $total,
                    'page' => $page,
                    'per_page' => $perPage
                ];
            }
            break;
            
        // ============================================
        // CATEGORIES
        // ============================================
        case 'categories':
            if ($method === 'GET') {
                $categories = $db->fetchAll("
                    SELECT c.*, COUNT(b.id) as book_count
                    FROM categories c
                    LEFT JOIN books b ON c.id = b.category_id AND b.opac_visible = 1 AND b.withdrawn = 0
                    GROUP BY c.id
                    ORDER BY c.name
                ");
                $response['success'] = true;
                $response['data'] = $categories;
            }
            break;
            
        // ============================================
        // POPULAR / RECOMMENDED
        // ============================================
        case 'popular':
            if ($method === 'GET') {
                $limit = min(50, intval($query['limit'] ?? 10));
                $books = $enhancer->getPopularBooks($limit);
                $response['success'] = true;
                $response['data'] = $books;
            }
            break;
            
        case 'recommended':
            if ($method === 'GET') {
                $userId = intval($query['user_id'] ?? 0);
                $limit = min(50, intval($query['limit'] ?? 10));
                $books = $userId > 0 ? $enhancer->getRecommendedForYou($userId, $limit) : [];
                $response['success'] = true;
                $response['data'] = $books;
            }
            break;
            
        // ============================================
        // BROWSE
        // ============================================
        case 'browse':
            if ($method === 'GET') {
                $type = $query['type'] ?? 'title';
                $letter = strtoupper(substr($query['letter'] ?? 'A', 0, 1));
                
                if ($type === 'author') {
                    $data = $enhancer->browseByAuthor($letter, 50, 0);
                } else {
                    $data = $enhancer->browseByTitle($letter, 50, 0);
                }
                
                $response['success'] = true;
                $response['data'] = [
                    'type' => $type,
                    'letter' => $letter,
                    'items' => $data
                ];
            }
            break;
            
        // ============================================
        // STATS
        // ============================================
        case 'stats':
            if ($method === 'GET') {
                $stats = [
                    'total_books' => $db->fetchOne("SELECT COUNT(*) as c FROM books WHERE withdrawn = 0")['c'] ?? 0,
                    'total_members' => $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE role = 'member'")['c'] ?? 0,
                    'active_loans' => $db->fetchOne("SELECT COUNT(*) as c FROM loans WHERE status = 'active'")['c'] ?? 0,
                    'total_categories' => $db->fetchOne("SELECT COUNT(*) as c FROM categories")['c'] ?? 0,
                    'popular_categories' => $db->fetchAll("
                        SELECT c.name, COUNT(l.id) as loans
                        FROM categories c
                        JOIN books b ON c.id = b.category_id
                        JOIN items i ON b.id = i.book_id
                        JOIN loans l ON i.id = l.item_id
                        WHERE l.loan_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                        GROUP BY c.id
                        ORDER BY loans DESC
                        LIMIT 5
                    ")
                ];
                $response['success'] = true;
                $response['data'] = $stats;
            }
            break;
            
        // ============================================
        // USER READING (authenticated)
        // ============================================
        case 'my-reading':
            if ($method === 'GET') {
                $userId = intval($query['user_id'] ?? 0);
                if (!$userId) {
                    $response['error'] = 'User ID required';
                    break;
                }
                
                $response['success'] = true;
                $response['data'] = [
                    'stats' => $tracker->getUserStats($userId),
                    'badges' => $tracker->getUserBadges($userId),
                    'challenges' => $tracker->getActiveChallenges($userId),
                    'history' => $tracker->getHistory($userId, 10, 0),
                    'streak' => $tracker->getReadingStreak($userId)
                ];
            }
            break;
            
        // ============================================
        // COVERS (proxy for OpenLibrary)
        // ============================================
        case 'cover':
            if ($method === 'GET') {
                $isbn = preg_replace('/[^0-9X]/', '', $query['isbn'] ?? '');
                if (strlen($isbn) < 10) {
                    $response['error'] = 'Valid ISBN required';
                    break;
                }
                
                $cover = $enhancer->fetchOpenLibraryCover($isbn);
                $response['success'] = true;
                $response['data'] = [
                    'isbn' => $isbn,
                    'cover_url' => $cover
                ];
            }
            break;
            
        // ============================================
        // ISBN LOOKUP
        // ============================================
        case 'isbn':
            if ($method === 'GET') {
                $isbn = preg_replace('/[^0-9X]/', '', $query['isbn'] ?? '');
                if (strlen($isbn) < 10) {
                    $response['error'] = 'Valid ISBN required';
                    break;
                }
                
                $data = $enhancer->autofillByISBN($isbn);
                $response['success'] = true;
                $response['data'] = $data;
            }
            break;
            
        // ============================================
        // RECOMMENDATIONS (AI-powered)
        // ============================================
        case 'recommended':
            if ($method === 'GET') {
                $user_id = intval($query['user_id'] ?? 0);
                $limit = min(20, intval($query['limit'] ?? 10));
                
                if ($user_id <= 0) {
                    $response['error'] = 'user_id required';
                    break;
                }
                
                $recs = $recommender->getRecommendationsForUser($user_id, $limit);
                $response['success'] = true;
                $response['data'] = $recommender->addScoresToBooks($recs, $user_id);
            }
            break;
            
        case 'recommendations-for-book':
            if ($method === 'GET') {
                $book_id = intval($parts[1] ?? $query['book_id'] ?? 0);
                $limit = min(20, intval($query['limit'] ?? 6));
                
                if ($book_id <= 0) {
                    $response['error'] = 'book_id required';
                    break;
                }
                
                $recs = $recommender->getRecommendationsForBook($book_id, $limit);
                $response['success'] = true;
                $response['data'] = $recs;
            }
            break;
            
        case 'new-arrivals':
            if ($method === 'GET') {
                $user_id = intval($query['user_id'] ?? 0);
                $limit = min(20, intval($query['limit'] ?? 10));
                
                if ($user_id > 0) {
                    $books = $recommender->getNewArrivalsForUser($user_id, $limit);
                } else {
                    $books = $db->fetchAll("
                        SELECT b.*, c.name as category_name
                        FROM books b
                        LEFT JOIN categories c ON b.category_id = c.id
                        WHERE b.is_new_arrival = 1 AND b.opac_visible = 1
                        ORDER BY b.created_at DESC LIMIT ?
                    ", [$limit]);
                }
                
                $response['success'] = true;
                $response['data'] = $books;
            }
            break;
            
        default:
            $response['error'] = 'Endpoint not found';
            $response['available_endpoints'] = [
                'GET /api/v2.php/books - List all books',
                'GET /api/v2.php/books/{id} - Get single book',
                'GET /api/v2.php/search?q=... - Search books',
                'GET /api/v2.php/categories - List categories',
                'GET /api/v2.php/popular - Popular books',
                'GET /api/v2.php/recommended?user_id=... - Recommended for user',
                'GET /api/v2.php/browse?type=title&letter=A - Browse A-Z',
                'GET /api/v2.php/stats - Library statistics',
                'GET /api/v2.php/cover?isbn=... - Get cover URL',
                'GET /api/v2.php/isbn?isbn=... - ISBN lookup',
            ];
    }
    
} catch (Exception $e) {
    $response['error'] = 'Server error: ' . $e->getMessage();
}

http_response_code($response['success'] ? 200 : 400);
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
