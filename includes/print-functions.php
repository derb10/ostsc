<?php
/**
 * Print and Receipt Functions for OSTSC Library
 * Handles printing receipts, overdue slips, and labels
 */

require_once __DIR__ . '/../config/database.php';

class PrintFunctions {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get library settings
     */
    private function getSettings() {
        $settings = $this->db->fetchAll("SELECT setting_key, setting_value FROM settings");
        $result = [];
        foreach ($settings as $s) {
            $result[$s['setting_key']] = $s['setting_value'];
        }
        return $result;
    }
    
    /**
     * Generate loan receipt HTML
     */
    public function generateLoanReceipt($loan_id) {
        $settings = $this->getSettings();
        
        $loan = $this->db->fetchOne("
            SELECT l.*, u.name, u.email, u.card_number, u.phone,
                   i.barcode, i.call_number,
                   b.title, b.author, b.isbn,
                   s.name as staff_name
            FROM loans l
            JOIN users u ON l.user_id = u.id
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            LEFT JOIN users s ON l.staff_id = s.id
            WHERE l.id = ?
        ", [$loan_id]);
        
        if (!$loan) return null;
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Loan Receipt - <?= $loan['id'] ?></title>
            <style>
                @media print {
                    body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
                    .receipt { max-width: 300px; margin: 0 auto; }
                    .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px; }
                    .logo { font-size: 18px; font-weight: bold; }
                    .receipt-title { font-size: 14px; margin: 5px 0; }
                    .info-table { width: 100%; border-collapse: collapse; margin: 10px 0; }
                    .info-table td { padding: 5px 0; vertical-align: top; }
                    .info-table td:first-child { width: 40%; }
                    .divider { border-top: 1px dashed #000; margin: 10px 0; }
                    .footer { text-align: center; font-size: 11px; margin-top: 20px; }
                    .barcode { text-align: center; margin: 15px 0; font-family: 'Libre Barcode 128', monospace; font-size: 36px; }
                    @page { margin: 10mm; }
                }
                body { font-family: Arial, sans-serif; }
            </style>
        </head>
        <body>
            <div class="receipt">
                <div class="header">
                    <div class="logo"><?= htmlspecialchars($settings['library_name'] ?? 'OSTSC Library') ?></div>
                    <div class="receipt-title"><strong>LOAN RECEIPT</strong></div>
                    <div>Receipt #: <?= str_pad($loan['id'], 6, '0', STR_PAD_LEFT) ?></div>
                    <div>Date: <?= date('M d, Y h:i A', strtotime($loan['loan_date'])) ?></div>
                </div>
                
                <table class="info-table">
                    <tr>
                        <td><strong>Member:</strong></td>
                        <td><?= htmlspecialchars($loan['name']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Card #:</strong></td>
                        <td><?= htmlspecialchars($loan['card_number'] ?? 'N/A') ?></td>
                    </tr>
                </table>
                
                <div class="divider"></div>
                
                <table class="info-table">
                    <tr>
                        <td><strong>Book:</strong></td>
                        <td><?= htmlspecialchars($loan['title']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Author:</strong></td>
                        <td><?= htmlspecialchars($loan['author'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td><strong>ISBN:</strong></td>
                        <td><?= htmlspecialchars($loan['isbn'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Barcode:</strong></td>
                        <td><?= htmlspecialchars($loan['barcode']) ?></td>
                    </tr>
                    <?php if (!empty($loan['call_number'])): ?>
                    <tr>
                        <td><strong>Call #:</strong></td>
                        <td><?= htmlspecialchars($loan['call_number']) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
                
                <div class="divider"></div>
                
                <table class="info-table">
                    <tr>
                        <td><strong>Due Date:</strong></td>
                        <td><strong><?= date('M d, Y', strtotime($loan['due_date'])) ?></strong></td>
                    </tr>
                    <tr>
                        <td><strong>Renewals:</strong></td>
                        <td><?= $loan['renewal_count'] ?> / <?= $settings['max_renewal_count'] ?? 2 ?></td>
                    </tr>
                </table>
                
                <div class="divider"></div>
                
                <table class="info-table">
                    <tr>
                        <td><strong>Issued By:</strong></td>
                        <td><?= htmlspecialchars($loan['staff_name'] ?? 'System') ?></td>
                    </tr>
                </table>
                
                <div class="barcode"><?= htmlspecialchars($loan['barcode']) ?></div>
                
                <div class="footer">
                    <p>Please return by due date to avoid fines.</p>
                    <p>Fine: <?= $settings['overdue_fine_per_day'] ?? 5 ?> ETB per day</p>
                    <p><?= htmlspecialchars($settings['library_address'] ?? '') ?></p>
                    <p>Phone: <?= htmlspecialchars($settings['library_phone'] ?? '') ?></p>
                </div>
            </div>
            <script>window.print();</script>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Generate return receipt
     */
    public function generateReturnReceipt($loan_id) {
        $settings = $this->getSettings();
        
        $loan = $this->db->fetchOne("
            SELECT l.*, u.name, u.email, u.card_number,
                   i.barcode,
                   b.title, b.author,
                   s.name as staff_name
            FROM loans l
            JOIN users u ON l.user_id = u.id
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            LEFT JOIN users s ON l.staff_id = s.id
            WHERE l.id = ?
        ", [$loan_id]);
        
        if (!$loan) return null;
        
        // Calculate fine if any
        $fine = 0;
        $is_overdue = false;
        if ($loan['status'] === 'active' && $loan['due_date'] < date('Y-m-d')) {
            $days_overdue = floor((time() - strtotime($loan['due_date'])) / (60 * 60 * 24));
            $fine = $days_overdue * ($settings['overdue_fine_per_day'] ?? 5);
            $is_overdue = true;
        }
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Return Receipt - <?= $loan['id'] ?></title>
            <style>
                @media print {
                    body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
                    .receipt { max-width: 300px; margin: 0 auto; }
                    .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px; }
                    .receipt-title { font-size: 14px; margin: 5px 0; }
                    .info-table { width: 100%; border-collapse: collapse; margin: 10px 0; }
                    .info-table td { padding: 5px 0; }
                    .divider { border-top: 1px dashed #000; margin: 10px 0; }
                    .footer { text-align: center; font-size: 11px; margin-top: 20px; }
                    .overdue-box { background: #ffe6e6; border: 1px solid #c41e3a; padding: 10px; margin: 10px 0; text-align: center; }
                    @page { margin: 10mm; }
                }
            </style>
        </head>
        <body>
            <div class="receipt">
                <div class="header">
                    <div style="font-size: 18px; font-weight: bold;"><?= htmlspecialchars($settings['library_name'] ?? 'OSTSC Library') ?></div>
                    <div class="receipt-title"><strong>RETURN RECEIPT</strong></div>
                    <div>Receipt #: <?= str_pad($loan['id'], 6, '0', STR_PAD_LEFT) ?></div>
                    <div>Date: <?= date('M d, Y h:i A') ?></div>
                </div>
                
                <table class="info-table">
                    <tr>
                        <td><strong>Member:</strong></td>
                        <td><?= htmlspecialchars($loan['name']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Card #:</strong></td>
                        <td><?= htmlspecialchars($loan['card_number'] ?? 'N/A') ?></td>
                    </tr>
                </table>
                
                <div class="divider"></div>
                
                <table class="info-table">
                    <tr>
                        <td><strong>Book:</strong></td>
                        <td><?= htmlspecialchars($loan['title']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Barcode:</strong></td>
                        <td><?= htmlspecialchars($loan['barcode']) ?></td>
                    </tr>
                </table>
                
                <div class="divider"></div>
                
                <table class="info-table">
                    <tr>
                        <td><strong>Due Date:</strong></td>
                        <td><?= date('M d, Y', strtotime($loan['due_date'])) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Returned:</strong></td>
                        <td><?= date('M d, Y') ?></td>
                    </tr>
                </table>
                
                <?php if ($is_overdue): ?>
                <div class="overdue-box">
                    <strong style="color: #c41e3a;">OVERDUE BOOK</strong><br>
                    Days Overdue: <?= floor((time() - strtotime($loan['due_date'])) / (60 * 60 * 24)) ?><br>
                    Fine Due: <strong><?= number_format($fine, 2) ?> ETB</strong>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 15px 0; color: #28a745; font-size: 18px;">
                    <strong>&#10004; BOOK RETURNED ON TIME</strong>
                </div>
                <?php endif; ?>
                
                <table class="info-table">
                    <tr>
                        <td><strong>Processed By:</strong></td>
                        <td><?= htmlspecialchars($loan['staff_name'] ?? 'System') ?></td>
                    </tr>
                </table>
                
                <div class="footer">
                    <p><?= htmlspecialchars($settings['library_name'] ?? 'OSTSC Library') ?></p>
                    <p><?= htmlspecialchars($settings['library_address'] ?? '') ?></p>
                </div>
            </div>
            <script>window.print();</script>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Generate overdue slip for printing
     */
    public function generateOverdueSlip($loan_id) {
        $settings = $this->getSettings();
        
        $loan = $this->db->fetchOne("
            SELECT l.*, u.name, u.email, u.card_number, u.address,
                   i.barcode, i.call_number,
                   b.title, b.author, b.isbn,
                   s.name as staff_name
            FROM loans l
            JOIN users u ON l.user_id = u.id
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            LEFT JOIN users s ON l.staff_id = s.id
            WHERE l.id = ?
        ", [$loan_id]);
        
        if (!$loan) return null;
        
        $days_overdue = floor((time() - strtotime($loan['due_date'])) / (60 * 60 * 24));
        $fine = $days_overdue * ($settings['overdue_fine_per_day'] ?? 5);
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Overdue Notice - <?= $loan['id'] ?></title>
            <style>
                @media print {
                    body { font-family: Arial, sans-serif; margin: 0; padding: 15px; }
                    .notice { max-width: 600px; margin: 0 auto; border: 2px solid #c41e3a; padding: 20px; }
                    .header { text-align: center; border-bottom: 2px solid #c41e3a; padding-bottom: 15px; margin-bottom: 20px; }
                    .urgent { background: #c41e3a; color: white; text-align: center; padding: 10px; font-size: 18px; font-weight: bold; margin-bottom: 15px; }
                    .info-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
                    .info-table td { padding: 8px; border: 1px solid #ddd; }
                    .info-table td:first-child { background: #f5f5f5; font-weight: bold; width: 30%; }
                    .fine-box { background: #fff3cd; border: 2px solid #ffc107; padding: 15px; text-align: center; margin: 20px 0; }
                    .fine-amount { font-size: 24px; font-weight: bold; color: #c41e3a; }
                    .signatures { margin-top: 40px; }
                    .signatures td { border: none; padding-top: 30px; }
                    .footer { margin-top: 30px; font-size: 11px; text-align: center; border-top: 1px solid #ccc; padding-top: 15px; }
                    @page { margin: 10mm; size: A4; }
                }
            </style>
        </head>
        <body>
            <div class="notice">
                <div class="header">
                    <div style="font-size: 20px; font-weight: bold;"><?= htmlspecialchars($settings['library_name'] ?? 'OSTSC Library') ?></div>
                    <div style="font-size: 14px; margin-top: 5px;"><?= htmlspecialchars($settings['library_address'] ?? '') ?></div>
                    <div style="font-size: 14px;">Phone: <?= htmlspecialchars($settings['library_phone'] ?? '') ?></div>
                    <div style="font-size: 18px; margin-top: 15px;"><strong>OFFICIAL OVERDUE NOTICE</strong></div>
                    <div>Notice #: <?= str_pad($loan['id'], 6, '0', STR_PAD_LEFT) ?> | Date: <?= date('M d, Y') ?></div>
                </div>
                
                <div class="urgent">
                    &#9888; THIS BOOK IS OVERDUE BY <?= $days_overdue ?> DAYS
                </div>
                
                <h3 style="margin-bottom: 10px;">Member Information</h3>
                <table class="info-table">
                    <tr>
                        <td>Name:</td>
                        <td><?= htmlspecialchars($loan['name']) ?></td>
                    </tr>
                    <tr>
                        <td>Library Card #:</td>
                        <td><?= htmlspecialchars($loan['card_number'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td>Email:</td>
                        <td><?= htmlspecialchars($loan['email'] ?? 'N/A') ?></td>
                    </tr>
                    <?php if (!empty($loan['address'])): ?>
                    <tr>
                        <td>Address:</td>
                        <td><?= htmlspecialchars($loan['address']) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
                
                <h3 style="margin-bottom: 10px;">Book Details</h3>
                <table class="info-table">
                    <tr>
                        <td>Title:</td>
                        <td><?= htmlspecialchars($loan['title']) ?></td>
                    </tr>
                    <tr>
                        <td>Author:</td>
                        <td><?= htmlspecialchars($loan['author'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td>ISBN:</td>
                        <td><?= htmlspecialchars($loan['isbn'] ?? 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td>Barcode:</td>
                        <td><?= htmlspecialchars($loan['barcode']) ?></td>
                    </tr>
                    <?php if (!empty($loan['call_number'])): ?>
                    <tr>
                        <td>Call Number:</td>
                        <td><?= htmlspecialchars($loan['call_number']) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
                
                <h3 style="margin-bottom: 10px;">Loan Information</h3>
                <table class="info-table">
                    <tr>
                        <td>Borrowed Date:</td>
                        <td><?= date('M d, Y', strtotime($loan['loan_date'])) ?></td>
                    </tr>
                    <tr>
                        <td>Due Date:</td>
                        <td><?= date('M d, Y', strtotime($loan['due_date'])) ?></td>
                    </tr>
                    <tr>
                        <td>Days Overdue:</td>
                        <td><?= $days_overdue ?> days</td>
                    </tr>
                </table>
                
                <div class="fine-box">
                    <div style="font-size: 14px;">Accumulated Fine (<?= $settings['overdue_fine_per_day'] ?? 5 ?> ETB/day)</div>
                    <div class="fine-amount"><?= number_format($fine, 2) ?> ETB</div>
                    <div style="font-size: 12px; margin-top: 5px;">This fine will increase daily until the book is returned.</div>
                </div>
                
                <p style="margin: 20px 0;"><strong>Please return this book immediately</strong> to avoid additional fines. If you have already returned this book, please contact the library immediately.</p>
                
                <p style="margin: 20px 0;">According to the library's circulation rules, members are responsible for returning borrowed materials on time. Failure to return materials may result in:</p>
                <ul style="margin: 10px 0; padding-left: 20px;">
                    <li>Accumulation of daily fines</li>
                    <li>Suspension of borrowing privileges</li>
                    <li>Replacement cost charges for lost materials</li>
                </ul>
                
                <table class="signatures">
                    <tr>
                        <td style="width: 50%;">
                            <div style="border-bottom: 1px solid #000; width: 200px;"></div>
                            <p>Borrower's Signature</p>
                            <p>Date: _______________</p>
                        </td>
                        <td style="width: 50%;">
                            <div style="border-bottom: 1px solid #000; width: 200px;"></div>
                            <p>Library Staff</p>
                            <p>Date: <?= date('M d, Y') ?></p>
                        </td>
                    </tr>
                </table>
                
                <div class="footer">
                    <p>This is an official notice generated by <?= htmlspecialchars($settings['library_name'] ?? 'OSTSC Library') ?> system.</p>
                    <p>Please retain this slip for your records.</p>
                </div>
            </div>
            <script>window.print();</script>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Generate book label for printing
     */
    public function generateBookLabels($item_ids = []) {
        $settings = $this->getSettings();
        
        if (empty($item_ids)) {
            return '<p>No items selected for label printing.</p>';
        }
        
        $items = $this->db->fetchAll("
            SELECT i.*, b.title, b.author, b.classification, b.isbn
            FROM items i
            JOIN books b ON i.book_id = b.id
            WHERE i.id IN (" . implode(',', array_map('intval', $item_ids)) . ")
        ");
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Book Labels</title>
            <style>
                @media print {
                    body { font-family: Arial, sans-serif; margin: 0; padding: 10px; }
                    .labels-container { display: flex; flex-wrap: wrap; gap: 10px; }
                    .label {
                        width: 70mm;
                        height: 35mm;
                        border: 1px solid #000;
                        padding: 5px;
                        font-size: 10px;
                        overflow: hidden;
                        page-break-inside: avoid;
                        display: flex;
                        flex-direction: column;
                        justify-content: space-between;
                    }
                    .label-title { font-weight: bold; font-size: 11px; line-height: 1.2; max-height: 36px; overflow: hidden; }
                    .label-author { font-size: 9px; color: #666; margin-top: 2px; }
                    .label-barcode { font-family: 'Libre Barcode 128', monospace; font-size: 20px; text-align: center; }
                    .label-class { font-size: 8px; text-align: right; margin-top: 2px; }
                    @page { size: A4; margin: 10mm; }
                }
            </style>
        </head>
        <body>
            <div class="labels-container">
                <?php foreach ($items as $item): ?>
                <div class="label">
                    <div>
                        <div class="label-title"><?= htmlspecialchars($item['title']) ?></div>
                        <div class="label-author"><?= htmlspecialchars($item['author'] ?? '') ?></div>
                    </div>
                    <div class="label-barcode"><?= htmlspecialchars($item['barcode']) ?></div>
                    <?php if (!empty($item['call_number'])): ?>
                    <div class="label-class"><?= htmlspecialchars($item['call_number']) ?></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <script>window.print();</script>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Generate member card
     */
    public function generateMemberCard($user_id) {
        $settings = $this->getSettings();
        
        $user = $this->db->fetchOne("SELECT * FROM users WHERE id = ?", [$user_id]);
        if (!$user) return null;
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Library Card - <?= htmlspecialchars($user['card_number'] ?? $user['id']) ?></title>
            <style>
                @media print {
                    body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
                    .card { width: 85.6mm; height: 53.98mm; border: 2px solid #1a1a1a; border-radius: 8px; overflow: hidden; }
                    .card-header { background: #1a1a1a; color: white; padding: 8px 10px; display: flex; justify-content: space-between; align-items: center; }
                    .card-header-left { font-size: 10px; font-weight: bold; }
                    .card-body { padding: 10px; background: #fff; }
                    .card-body-row { display: flex; margin-bottom: 5px; }
                    .card-body-label { width: 35%; font-size: 8px; color: #666; }
                    .card-body-value { width: 65%; font-size: 9px; font-weight: bold; }
                    .card-footer { background: #c41e3a; color: white; padding: 5px 10px; font-size: 8px; text-align: center; }
                    .card-barcode { text-align: center; margin-top: 5px; }
                    @page { size: 85.6mm 53.98mm; margin: 0; }
                }
            </style>
        </head>
        <body>
            <div class="card">
                <div class="card-header">
                    <span class="card-header-left"><?= htmlspecialchars($settings['library_name'] ?? 'OSTSC Library') ?></span>
                    <span style="font-size: 8px;">LIBRARY CARD</span>
                </div>
                <div class="card-body">
                    <div class="card-body-row">
                        <span class="card-body-label">Name:</span>
                        <span class="card-body-value"><?= htmlspecialchars($user['name']) ?></span>
                    </div>
                    <div class="card-body-row">
                        <span class="card-body-label">Card #:</span>
                        <span class="card-body-value"><?= htmlspecialchars($user['card_number'] ?? 'N/A') ?></span>
                    </div>
                    <div class="card-body-row">
                        <span class="card-body-label">Category:</span>
                        <span class="card-body-value"><?= htmlspecialchars(ucfirst($user['membership_category'] ?? 'Standard')) ?></span>
                    </div>
                    <div class="card-body-row">
                        <span class="card-body-label">Valid Until:</span>
                        <span class="card-body-value"><?= $user['membership_expiry'] ? date('M Y', strtotime($user['membership_expiry'])) : 'Open'; ?></span>
                    </div>
                    <div class="card-barcode">
                        <span style="font-family: monospace; font-size: 12px;"><?= htmlspecialchars($user['card_number'] ?? $user['id']) ?></span>
                    </div>
                </div>
                <div class="card-footer">
                    <?= htmlspecialchars($settings['library_address'] ?? '') ?> | <?= htmlspecialchars($settings['library_phone'] ?? '') ?>
                </div>
            </div>
            <script>window.print();</script>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
}

// API endpoint handler
if (php_sapi_name() !== 'cli') {
    require_once __DIR__ . '/../config/session.php';
    
    $action = $_GET['action'] ?? '';
    $id = intval($_GET['id'] ?? 0);
    
    $print = new PrintFunctions();
    
    header('Content-Type: text/html; charset=UTF-8');
    
    switch ($action) {
        case 'loan-receipt':
            $html = $print->generateLoanReceipt($id);
            break;
        case 'return-receipt':
            $html = $print->generateReturnReceipt($id);
            break;
        case 'overdue-slip':
            $html = $print->generateOverdueSlip($id);
            break;
        case 'labels':
            $ids = isset($_GET['ids']) ? explode(',', $_GET['ids']) : [];
            $html = $print->generateBookLabels($ids);
            break;
        case 'member-card':
            $html = $print->generateMemberCard($id);
            break;
        default:
            $html = '<p>Invalid print action.</p>';
    }
    
    echo $html;
}
