<?php
/**
 * OSTSC Library - Cover Image API
 * Endpoint: /api/cover.php?isbn=9780664236501&size=L|M|S
 * Returns: Redirect to cover image URL from OpenLibrary
 * OpenLibrary covers are free - no API key needed!
 */

$isbn = $_GET['isbn'] ?? $_GET['q'] ?? '';
$size = strtoupper($_GET['size'] ?? 'L');

if (empty($isbn)) {
    header('HTTP/1.1 400 Bad Request');
    echo 'ISBN required';
    exit;
}

// Clean ISBN
$isbn = preg_replace('/[^0-9X]/', '', trim($isbn));

// Valid sizes
$sizeMap = ['S' => '-S.jpg', 'M' => '-M.jpg', 'L' => '-L.jpg'];
$ext = $sizeMap[$size] ?? '-L.jpg';

// Try OpenLibrary (free, no API key)
$olUrl = "https://covers.openlibrary.org/b/isbn/{$isbn}{$ext}";

$headers = @get_headers($olUrl);
if ($headers && strpos($headers[0], '200') !== false) {
    header("Location: {$olUrl}", true, 302);
    exit;
}

// Fallback to Google Books
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/LibraryEnhancer.php';

try {
    $enhancer = new LibraryEnhancer();
    $cover = $enhancer->fetchOpenLibraryCover($isbn);
    
    if ($cover) {
        header("Location: {$cover}", true, 302);
        exit;
    }
} catch (Exception $e) {
    // Ignore
}

// No cover found - redirect to placeholder
$placeholder = 'data:image/svg+xml;base64,' . base64_encode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="180" viewBox="0 0 120 180">
        <rect fill="#dc2626" width="120" height="180"/>
        <text x="60" y="90" text-anchor="middle" fill="white" font-family="sans-serif" font-size="12">No Cover</text>
    </svg>'
);
header("Location: {$placeholder}", true, 302);
