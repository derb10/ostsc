<?php
/**
 * OSTSC Library - ISBN Lookup API
 * Endpoint: /api/isbn-lookup.php?isbn=9780664236501
 * Returns: JSON book data from Google Books / OpenLibrary
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/LibraryEnhancer.php';

$response = ['success' => false, 'data' => null, 'error' => null];

try {
    $isbn = $_GET['isbn'] ?? $_GET['q'] ?? '';
    
    if (empty($isbn)) {
        $response['error'] = 'ISBN is required';
        echo json_encode($response);
        exit;
    }
    
    // Clean the ISBN
    $isbn = preg_replace('/[^0-9X]/', '', trim($isbn));
    
    if (strlen($isbn) < 10 || strlen($isbn) > 13) {
        $response['error'] = 'Invalid ISBN length';
        echo json_encode($response);
        exit;
    }
    
    $enhancer = new LibraryEnhancer();
    
    // Try Google Books first
    $data = $enhancer->fetchFromGoogleBooks($isbn);
    
    if ($data) {
        $response['success'] = true;
        $response['data'] = $data;
        $response['source'] = 'google_books';
    } else {
        // Fallback to OpenLibrary
        $data = $enhancer->fetchFromOpenLibrary($isbn);
        if ($data) {
            $response['success'] = true;
            $response['data'] = $data;
            $response['source'] = 'openlibrary';
        } else {
            $response['error'] = 'Book not found in external databases';
        }
    }
    
} catch (Exception $e) {
    $response['error'] = 'Server error: ' . $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
