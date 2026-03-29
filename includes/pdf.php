<?php
class PDF {
    private $content = [];
    private $orientation = 'P';
    private $size = 'A4';
    private $title = '';
    
    public function __construct($orientation = 'P', $size = 'A4') {
        $this->orientation = $orientation;
        $this->size = $size;
    }
    
    public function setTitle($title) {
        $this->title = $title;
        return $this;
    }
    
    public function addHeader($title, $subtitle = '', $logo = '') {
        $this->content[] = [
            'type' => 'header',
            'title' => $title,
            'subtitle' => $subtitle,
            'logo' => $logo
        ];
        return $this;
    }
    
    public function addText($text, $style = []) {
        $this->content[] = [
            'type' => 'text',
            'content' => $text,
            'style' => $style
        ];
        return $this;
    }
    
    public function addTable($headers, $rows, $style = []) {
        $this->content[] = [
            'type' => 'table',
            'headers' => $headers,
            'rows' => $rows,
            'style' => $style
        ];
        return $this;
    }
    
    public function addFooter($text = '') {
        $this->content[] = [
            'type' => 'footer',
            'text' => $text ?: 'Generated on ' . date('Y-m-d H:i:s')
        ];
        return $this;
    }
    
    public function output($filename = 'document.pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        echo $this->generate();
    }
    
    public function preview() {
        header('Content-Type: text/html');
        echo $this->renderHTML();
    }
    
    public function save($filepath) {
        file_put_contents($filepath, $this->generate());
        return $filepath;
    }
    
    private function generate() {
        $html = $this->renderHTML();
        
        $css = $this->getStyles();
        
        $pdf = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>' . htmlspecialchars($this->title) . '</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>' . $css . '</style>
</head>
<body>
    <div class="pdf-container ' . $this->orientation . '">
        ' . $html . '
    </div>
</body>
</html>';
        
        return $pdf;
    }
    
    private function renderHTML() {
        $html = '';
        
        foreach ($this->content as $item) {
            switch ($item['type']) {
                case 'header':
                    $html .= '<div class="pdf-header">
                        <div class="logo-section">
                            <svg viewBox="0 0 100 100" width="60" height="60">
                                <rect x="5" y="5" width="90" height="30" fill="#1a1a1a"/>
                                <rect x="5" y="35" width="90" height="30" fill="#c41e3a"/>
                                <rect x="5" y="65" width="90" height="30" fill="#ffffff"/>
                            </svg>
                            <div class="header-text">
                                <h1>' . htmlspecialchars($item['title']) . '</h1>
                                ' . ($item['subtitle'] ? '<p>' . htmlspecialchars($item['subtitle']) . '</p>' : '') . '
                            </div>
                        </div>
                        <div class="header-meta">
                            <span><i class="fas fa-calendar"></i> ' . date('F d, Y') . '</span>
                            <span><i class="fas fa-clock"></i> ' . date('H:i') . '</span>
                        </div>
                    </div>';
                    break;
                    
                case 'text':
                    $style = $item['style'] ?? [];
                    $fontSize = $style['font-size'] ?? '11pt';
                    $color = $style['color'] ?? '#333';
                    $fontWeight = $style['font-weight'] ?? 'normal';
                    $margin = $style['margin'] ?? '10px 0';
                    $html .= '<p style="font-size:' . $fontSize . ';color:' . $color . ';font-weight:' . $fontWeight . ';margin:' . $margin . ';">' . htmlspecialchars($item['content']) . '</p>';
                    break;
                    
                case 'table':
                    $headers = $item['headers'];
                    $rows = $item['rows'];
                    $html .= '<table class="pdf-table">
                        <thead><tr>';
                    foreach ($headers as $header) {
                        $html .= '<th>' . htmlspecialchars($header) . '</th>';
                    }
                    $html .= '</tr></thead><tbody>';
                    foreach ($rows as $row) {
                        $html .= '<tr>';
                        foreach ($row as $cell) {
                            $html .= '<td>' . htmlspecialchars($cell) . '</td>';
                        }
                        $html .= '</tr>';
                    }
                    $html .= '</tbody></table>';
                    break;
                    
                case 'footer':
                    $html .= '<div class="pdf-footer">
                        <div class="footer-left">
                            <span>OSTSC Library - Oromia Science & Technology Science Cafe</span>
                        </div>
                        <div class="footer-center">
                            <span>' . htmlspecialchars($item['text']) . '</span>
                        </div>
                        <div class="footer-right">
                            <span>Page 1</span>
                        </div>
                    </div>';
                    break;
            }
        }
        
        return $html;
    }
    
    private function getStyles() {
        return '
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; font-size: 11pt; line-height: 1.6; color: #333; }
            .pdf-container { max-width: 210mm; margin: 0 auto; padding: 20mm; background: white; }
            .pdf-container.L { max-width: 297mm; }
            .pdf-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #c41e3a; padding-bottom: 20px; margin-bottom: 30px; }
            .logo-section { display: flex; align-items: center; gap: 15px; }
            .logo-section svg { border-radius: 5px; }
            .header-text h1 { font-size: 20pt; color: #1a1a1a; margin-bottom: 5px; }
            .header-text p { font-size: 10pt; color: #666; }
            .header-meta { text-align: right; font-size: 9pt; color: #666; }
            .header-meta span { display: block; margin-bottom: 5px; }
            .pdf-table { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 10pt; }
            .pdf-table th { background: #1a1a1a; color: white; padding: 12px 10px; text-align: left; font-weight: 600; }
            .pdf-table td { padding: 10px; border-bottom: 1px solid #ddd; }
            .pdf-table tr:nth-child(even) { background: #f9f9f9; }
            .pdf-table tr:hover { background: #f0f0f0; }
            .pdf-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #ddd; padding-top: 15px; margin-top: 30px; font-size: 9pt; color: #666; }
            .footer-left { font-weight: 600; color: #1a1a1a; }
            @media print { body { print-color-adjust: exact; -webkit-print-color-adjust: exact; } }
        ';
    }
    
    public static function generateBookLabel($book) {
        $pdf = new self();
        $pdf->setTitle('Book Label - ' . ($book['title'] ?? 'Unknown'));
        
        $pdf->addHeader('OSTSC Library', 'Book Label / Barcode');
        
        $pdf->addTable(
            ['Field', 'Value'],
            [
                ['Title', $book['title'] ?? 'N/A'],
                ['Author', $book['author'] ?? 'N/A'],
                ['ISBN', $book['isbn'] ?? 'N/A'],
                ['Call Number', $book['shelf_number'] ?? 'N/A'],
                ['Classification', $book['classification'] ?? 'N/A'],
            ]
        );
        
        if (!empty($book['barcode'])) {
            $pdf->addText('Barcode: ' . $book['barcode'], ['font-size' => '14pt', 'font-weight' => 'bold', 'text-align' => 'center']);
            $pdf->addText('<div style="text-align:center;margin:20px 0;font-family:monospace;font-size:24pt;letter-spacing:3px;">' . $book['barcode'] . '</div>');
        }
        
        $pdf->addFooter();
        
        return $pdf;
    }
    
    public static function generateMemberCard($member) {
        $pdf = new self();
        $pdf->setTitle('Member Card - ' . ($member['name'] ?? 'Unknown'));
        
        $pdf->addHeader('OSTSC Library', 'Member Card');
        
        $pdf->addTable(
            ['Field', 'Value'],
            [
                ['Name', $member['name'] ?? 'N/A'],
                ['Card Number', $member['card_number'] ?? 'N/A'],
                ['Email', $member['email'] ?? 'N/A'],
                ['Phone', $member['phone'] ?? 'N/A'],
                ['Member Since', date('F d, Y', strtotime($member['created_at'] ?? 'now'))],
            ]
        );
        
        $pdf->addText('Valid until: ' . date('F d, Y', strtotime('+2 years')), ['font-size' => '12pt', 'color' => '#c41e3a', 'font-weight' => 'bold']);
        
        $pdf->addFooter();
        
        return $pdf;
    }
    
    public static function generateReport($title, $data) {
        $pdf = new self();
        $pdf->setTitle($title);
        
        $pdf->addHeader('OSTSC Library', $title);
        
        if (!empty($data['summary'])) {
            foreach ($data['summary'] as $label => $value) {
                $pdf->addText($label . ': ' . $value, ['font-weight' => 'bold', 'color' => '#1a1a1a']);
            }
            $pdf->addText('', []);
        }
        
        if (!empty($data['table'])) {
            $pdf->addTable($data['table']['headers'], $data['table']['rows']);
        }
        
        if (!empty($data['notes'])) {
            $pdf->addText('Notes:', ['font-weight' => 'bold']);
            $pdf->addText($data['notes']);
        }
        
        $pdf->addFooter('Generated by OSTSC Library Management System');
        
        return $pdf;
    }
}
