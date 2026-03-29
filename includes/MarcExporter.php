<?php
/**
 * OSTSC Library - MARC Export Utility
 * Exports books to MARC21 format for interoperability with other library systems
 */

require_once __DIR__ . '/../config/database.php';

class MarcExporter {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Export single book to MARC21 format
     */
    public function exportBook($book_id) {
        $book = $this->db->fetchOne("
            SELECT b.*, c.name as category_name
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.id = ?
        ", [$book_id]);
        
        if (!$book) return null;
        
        return $this->bookToMarc($book);
    }
    
    /**
     * Export multiple books to MARC21
     */
    public function exportBooks($book_ids = []) {
        if (empty($book_ids)) {
            $books = $this->db->fetchAll("
                SELECT b.*, c.name as category_name
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.id
                WHERE b.opac_visible = 1
                ORDER BY b.id
            ");
        } else {
            $placeholders = implode(',', array_fill(0, count($book_ids), '?'));
            $books = $this->db->fetchAll("
                SELECT b.*, c.name as category_name
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.id
                WHERE b.id IN ({$placeholders})
            ", $book_ids);
        }
        
        $records = '';
        foreach ($books as $book) {
            $records .= $this->bookToMarc($book);
        }
        
        return $this->wrapInMarcExchange($records);
    }
    
    /**
     * Export all books
     */
    public function exportAll() {
        return $this->exportBooks([]);
    }
    
    /**
     * Convert book to MARC21 record
     */
    private function bookToMarc($book) {
        $leader = str_pad('', 24, ' ');
        $leader[5] = 'n'; // Type of record: non-book material (adjust as needed)
        $leader[6] = 'a'; // Bibliographic level: monograph
        $leader[7] = 'm'; // Type of control: # (no specific type)
        
        $directory = '';
        $fields = '';
        $offset = 0;
        
        // 001 - Control Number (local)
        $fields .= $this->controlField('001', str_pad($book['id'], 9, '0', STR_PAD_LEFT));
        
        // 005 - Date/time of transaction
        $fields .= $this->controlField('005', date('YmdHis').'.0');
        
        // 008 - Fixed-length data elements
        $pub_year = str_pad(substr($book['publish_year'] ?? '????', 0, 4), 4, '?');
        $lang = $this->mapLanguage($book['language'] ?? 'English');
        $control_008 = $pub_year . '                                ' . $lang . '  ';
        $fields .= $this->controlField('008', $control_008);
        
        // 020 - ISBN
        if (!empty($book['isbn'])) {
            $fields .= $this->dataField('020', ' ', ' ', [['a', $book['isbn']]]);
        }
        
        // 082 - Dewey Classification (if available)
        if (!empty($book['classification'])) {
            $fields .= $this->dataField('082', '0', ' ', [['a', $book['classification']]]);
        }
        
        // 100 - Main Entry - Personal Name
        if (!empty($book['author'])) {
            $fields .= $this->dataField('100', '1', ' ', [['a', $book['author']]]);
        }
        
        // 245 - Title Statement
        $title = $book['title'];
        if (!empty($book['subtitle'])) {
            $title .= ' : ' . $book['subtitle'];
        }
        $title_data = [['a', $title]];
        if (!empty($book['author'])) {
            $title_data[] = ['c', $book['author']];
        }
        $fields .= $this->dataField('245', '1', '0', $title_data);
        
        // 250 - Edition
        if (!empty($book['edition'])) {
            $fields .= $this->dataField('250', ' ', ' ', [['a', $book['edition']]]);
        }
        
        // 260 - Publication
        $pub_data = [];
        if (!empty($book['publisher'])) {
            $pub_data[] = ['b', $book['publisher']];
        }
        if (!empty($book['publish_year'])) {
            $pub_data[] = ['c', $book['publish_year']];
        }
        if (!empty($pub_data)) {
            $fields .= $this->dataField('260', ' ', ' ', $pub_data);
        }
        
        // 300 - Physical Description
        $phys_data = [];
        if (!empty($book['pages'])) {
            $phys_data[] = ['a', $book['pages'] . ' p.'];
        }
        if (!empty($book['item_type'])) {
            $phys_data[] = ['e', $book['item_type']];
        }
        if (!empty($phys_data)) {
            $fields .= $this->dataField('300', ' ', ' ', $phys_data);
        }
        
        // 650 - Subject Added Entry - Topical Term
        if (!empty($book['category_name'])) {
            $fields .= $this->dataField('650', ' ', '0', [['a', $book['category_name']]]);
        }
        
        // 852 - Location
        if (!empty($book['shelf_number'])) {
            $fields .= $this->dataField('852', ' ', ' ', [
                ['h', $book['shelf_number']],
                ['i', $book['shelf_number']]
            ]);
        }
        
        // 923 - Local field: Item count
        $item_count = $this->db->fetchOne("SELECT COUNT(*) as c FROM items WHERE book_id = ?", [$book['id']])['c'];
        $fields .= $this->dataField('923', ' ', ' ', [['a', "Items: {$item_count}"]]);
        
        // Build directory
        $fields_arr = explode('þ', str_replace([' ', 'þ'], [' ', 'þ'], $fields . ' '));
        $actual_fields = [];
        foreach ($fields_arr as $f) {
            if (strlen($f) > 0 && $f !== ' ') {
                $actual_fields[] = $f;
            }
        }
        $fields = '';
        foreach ($actual_fields as $f) {
            if (substr($f, -1) !== ' ') {
                $fields .= $f . ' ';
            } else {
                $fields .= $f;
            }
        }
        
        // Rebuild directory
        $directory = '';
        $fields_content = '';
        $field_pos = 0;
        
        $tags_to_export = ['001', '005', '008', '020', '082', '100', '245', '250', '260', '300', '650', '852', '923'];
        
        foreach ($tags_to_export as $tag) {
            if (preg_match("/({$tag}.*?)(?=(" . implode('|', $tags_to_export) . "){3})|(?<={$tag}.*)$/s", $fields, $matches, PREG_OFFSET_CAPTURE)) {
                // Simpler approach - just find all fields
            }
        }
        
        // Re-parse fields from the original fields string
        $field_list = $this->parseFields($fields);
        
        foreach ($field_list as $field) {
            $tag = $field['tag'];
            $data = $field['data'];
            $len = strlen($data);
            
            $directory .= $tag . str_pad($len, 5, '0', STR_PAD_LEFT) . str_pad($field_pos, 5, '0', STR_PAD_LEFT);
            $fields_content .= $data;
            $field_pos += $len;
        }
        
        $directory .= "\x1E";
        $leader = str_pad(substr($leader . $field_pos, 0, 24), 24, ' ');
        $leader_len = 24 + strlen($directory) + strlen($fields_content);
        $leader = str_pad($leader_len, 5, '0', STR_PAD_LEFT) . substr($leader, 5);
        
        return $leader . $directory . $fields_content;
    }
    
    /**
     * Parse fields from MARC string
     */
    private function parseFields($fields) {
        $result = [];
        $pattern = '/(\d{3})(.)(.)([^\x1E]*)/';
        
        if (preg_match_all($pattern, $fields, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $tag = $m[1];
                $ind1 = $m[2];
                $ind2 = $m[3];
                $data = $m[0];
                
                if (in_array($tag, ['001', '005', '008'])) {
                    $result[] = ['tag' => $tag, 'data' => $data . "\x1E"];
                } else {
                    $result[] = ['tag' => $tag, 'data' => $data . "\x1E"];
                }
            }
        }
        
        return $result;
    }
    
    /**
     * Create control field (tags 001-009)
     */
    private function controlField($tag, $data) {
        return $tag . ' ' . ' ' . $data . "\x1E";
    }
    
    /**
     * Create data field
     */
    private function dataField($tag, $ind1, $ind2, $subfields) {
        $field = $tag . $ind1 . $ind2;
        foreach ($subfields as $subfield) {
            $field .= "\x1F" . $subfield[0] . $subfield[1];
        }
        return $field . "\x1E";
    }
    
    /**
     * Map language to MARC language code
     */
    private function mapLanguage($lang) {
        $map = [
            'english' => 'eng',
            'amharic' => 'amh',
            'oromiffa' => 'orm',
            'oromic' => 'orm',
            'afaan oromo' => 'orm',
            'arabic' => 'ara',
            'french' => 'fre',
            'german' => 'ger',
            'spanish' => 'spa',
            'chinese' => 'chi',
            'japanese' => 'jpn',
            'russian' => 'rus',
        ];
        
        return $map[strtolower($lang)] ?? 'eng';
    }
    
    /**
     * Wrap records in MARC Exchange Format (MARC21)
     */
    private function wrapInMarcExchange($records) {
        return $records;
    }
    
    /**
     * Export to JSON (alternative format)
     */
    public function exportToJson($book_ids = []) {
        if (empty($book_ids)) {
            $books = $this->db->fetchAll("SELECT * FROM books WHERE opac_visible = 1");
        } else {
            $placeholders = implode(',', array_fill(0, count($book_ids), '?'));
            $books = $this->db->fetchAll("SELECT * FROM books WHERE id IN ({$placeholders})", $book_ids);
        }
        
        $records = [];
        foreach ($books as $book) {
            $records[] = [
                'leader' => str_pad('', 24, ' '),
                'control_number' => str_pad($book['id'], 9, '0', STR_PAD_LEFT),
                'isbn' => $book['isbn'] ?? '',
                'title' => $book['title'],
                'author' => $book['author'] ?? '',
                'publisher' => $book['publisher'] ?? '',
                'pub_year' => $book['publish_year'] ?? '',
                'language' => $book['language'] ?? 'English',
                'classification' => $book['classification'] ?? '',
                'category' => $book['category_name'] ?? ''
            ];
        }
        
        return json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * Generate export file and return path
     */
    public function generateExport($format = 'marc', $book_ids = []) {
        $filename = 'ostsc_export_' . date('Ymd_His');
        
        switch ($format) {
            case 'marc':
                $content = $this->exportBooks($book_ids);
                $filename .= '.mrc';
                break;
                
            case 'json':
                $content = $this->exportToJson($book_ids);
                $filename .= '.json';
                break;
                
            case 'csv':
                $content = $this->exportToCsv($book_ids);
                $filename .= '.csv';
                break;
                
            default:
                return null;
        }
        
        $filepath = __DIR__ . '/../temp/' . $filename;
        file_put_contents($filepath, $content);
        
        return $filepath;
    }
    
    /**
     * Export to CSV
     */
    private function exportToCsv($book_ids = []) {
        if (empty($book_ids)) {
            $books = $this->db->fetchAll("
                SELECT b.*, c.name as category_name
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.id
                WHERE b.opac_visible = 1
            ");
        } else {
            $placeholders = implode(',', array_fill(0, count($book_ids), '?'));
            $books = $this->db->fetchAll("
                SELECT b.*, c.name as category_name
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.id
                WHERE b.id IN ({$placeholders})
            ", $book_ids);
        }
        
        $headers = ['ID', 'Title', 'Author', 'ISBN', 'Publisher', 'Year', 'Language', 'Category', 'Classification'];
        $csv = implode(',', $headers) . "\n";
        
        foreach ($books as $book) {
            $row = [
                $book['id'],
                '"' . str_replace('"', '""', $book['title']) . '"',
                '"' . str_replace('"', '""', $book['author'] ?? '') . '"',
                $book['isbn'] ?? '',
                '"' . str_replace('"', '""', $book['publisher'] ?? '') . '"',
                $book['publish_year'] ?? '',
                $book['language'] ?? 'English',
                '"' . str_replace('"', '""', $book['category_name'] ?? '') . '"',
                $book['classification'] ?? ''
            ];
            $csv .= implode(',', $row) . "\n";
        }
        
        return $csv;
    }
}
