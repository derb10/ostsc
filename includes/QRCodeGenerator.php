<?php
/**
 * OSTSC Library - QR Code Generator
 * Generates QR codes for book labels, shelf locations, and borrowing
 */

require_once __DIR__ . '/../config/database.php';

class QRCodeGenerator {
    private $db;
    private $base_url;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->base_url = defined('SITE_URL') ? rtrim(SITE_URL, '/') : 'http://localhost/ostsc';
    }
    
    /**
     * Generate QR code data for a book
     */
    public function getBookQRData($book_id) {
        $book = $this->db->fetchOne("
            SELECT b.*, i.barcode, i.call_number
            FROM books b
            LEFT JOIN items i ON b.id = i.book_id
            WHERE b.id = ?
            LIMIT 1
        ", [$book_id]);
        
        if (!$book) return null;
        
        return json_encode([
            'type' => 'ostsc_book',
            'id' => $book['id'],
            'isbn' => $book['isbn'] ?? '',
            'title' => $book['title'],
            'author' => $book['author'] ?? '',
            'barcode' => $book['barcode'] ?? '',
            'call_number' => $book['call_number'] ?? $book['shelf_number'] ?? '',
            'url' => $this->base_url . '/opac-detail.php?id=' . $book['id']
        ]);
    }
    
    /**
     * Generate QR code for item (specific copy)
     */
    public function getItemQRData($item_id) {
        $item = $this->db->fetchOne("
            SELECT i.*, b.title, b.author, b.isbn
            FROM items i
            JOIN books b ON i.book_id = b.id
            WHERE i.id = ?
        ", [$item_id]);
        
        if (!$item) return null;
        
        return json_encode([
            'type' => 'ostsc_item',
            'item_id' => $item['id'],
            'book_id' => $item['book_id'],
            'barcode' => $item['barcode'],
            'call_number' => $item['call_number'] ?? '',
            'status' => $item['status'],
            'title' => $item['title'],
            'author' => $item['author'] ?? '',
            'url' => $this->base_url . '/opac-detail.php?id=' . $item['book_id']
        ]);
    }
    
    /**
     * Generate QR code image using Google Charts API (free, no key required)
     */
    public function generateQRImage($data, $size = 200) {
        $encoded = urlencode($data);
        return "https://chart.googleapis.com/chart?cht=qr&chs={$size}x{$size}&choe=UTF-8&chld=L|0&chl={$encoded}";
    }
    
    /**
     * Generate QR code image using local QR library (if available)
     */
    public function generateLocalQR($data, $size = 200) {
        // Check if phpqrcode library exists
        if (class_exists('QRcode')) {
            ob_start();
            QRcode::png($data, null, QR_ECLEVEL_M, 3, 4);
            $image = ob_get_contents();
            ob_end_clean();
            return 'data:image/png;base64,' . base64_encode($image);
        }
        
        // Fallback to Google Charts
        return $this->generateQRImage($data, $size);
    }
    
    /**
     * Generate batch QR codes for printing labels
     */
    public function generateBatchQRLabels($book_ids = [], $items_per_page = 20) {
        if (empty($book_ids)) {
            $books = $this->db->fetchAll("
                SELECT b.id, b.title, b.author, b.shelf_number, i.barcode, i.call_number
                FROM books b
                LEFT JOIN items i ON b.id = i.book_id
                WHERE b.opac_visible = 1
                LIMIT 100
            ");
        } else {
            $placeholders = implode(',', array_fill(0, count($book_ids), '?'));
            $books = $this->db->fetchAll("
                SELECT b.id, b.title, b.author, b.shelf_number, i.barcode, i.call_number
                FROM books b
                LEFT JOIN items i ON b.id = i.book_id
                WHERE b.id IN ({$placeholders})
            ", $book_ids);
        }
        
        $labels = [];
        foreach ($books as $book) {
            $data = $this->getBookQRData($book['id']);
            if ($data) {
                $labels[] = [
                    'book_id' => $book['id'],
                    'title' => $book['title'],
                    'author' => $book['author'] ?? '',
                    'call_number' => $book['call_number'] ?? $book['shelf_number'] ?? '',
                    'qr_url' => $this->generateQRImage($data, 150),
                    'data' => $data
                ];
            }
        }
        
        return $labels;
    }
    
    /**
     * Generate printable label HTML
     */
    public function generateLabelHTML($labels, $columns = 3) {
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>QR Code Labels</title>
    <style>
        @page { size: A4; margin: 10mm; }
        body { font-family: Arial, sans-serif; margin: 0; padding: 10px; }
        .label-grid {
            display: grid;
            grid-template-columns: repeat(' . $columns . ', 1fr);
            gap: 10px;
        }
        .label {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
            page-break-inside: avoid;
        }
        .label img {
            width: 120px;
            height: 120px;
        }
        .label .title {
            font-size: 11px;
            font-weight: bold;
            margin-top: 5px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .label .author {
            font-size: 9px;
            color: #666;
        }
        .label .call-number {
            font-size: 10px;
            font-weight: bold;
            color: #dc2626;
            margin-top: 3px;
        }
        .print-btn {
            position: fixed;
            top: 10px;
            right: 10px;
            padding: 10px 20px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">Print Labels</button>
    <div class="label-grid">';
        
        foreach ($labels as $label) {
            $title = htmlspecialchars($label['title']);
            $author = htmlspecialchars($label['author'] ?? '');
            $call_number = htmlspecialchars($label['call_number'] ?? '');
            
            $html .= '
        <div class="label">
            <img src="' . $label['qr_url'] . '" alt="QR Code">
            <div class="title" title="' . $title . '">' . $title . '</div>
            <div class="author">' . $author . '</div>
            ' . ($call_number ? '<div class="call-number">' . $call_number . '</div>' : '') . '
        </div>';
        }
        
        $html .= '
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Get borrowing QR data (for self-checkout)
     */
    public function getBorrowQRData($user_id, $item_id) {
        return json_encode([
            'type' => 'ostsc_borrow',
            'user_id' => $user_id,
            'item_id' => $item_id,
            'timestamp' => time()
        ]);
    }
    
    /**
     * Generate shareable link with QR
     */
    public function getShareableBookLink($book_id) {
        return $this->base_url . '/opac-detail.php?id=' . $book_id;
    }
}
