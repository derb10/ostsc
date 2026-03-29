<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/pdf.php';

$type = $_GET['type'] ?? 'report';
$db = Database::getInstance();

header('Content-Type: application/json');

try {
    switch ($type) {
        case 'book-label':
            $bookId = intval($_GET['book_id'] ?? 0);
            $book = $db->fetchOne("SELECT b.*, i.barcode FROM books b LEFT JOIN items i ON b.id = i.book_id WHERE b.id = ?", [$bookId]);
            if ($book) {
                $pdf = PDF::generateBookLabel($book);
                $pdf->preview();
            } else {
                echo json_encode(['success' => false, 'error' => 'Book not found']);
            }
            break;
            
        case 'member-card':
            $memberId = intval($_GET['member_id'] ?? 0);
            $member = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$memberId]);
            if ($member) {
                $pdf = PDF::generateMemberCard($member);
                $pdf->preview();
            } else {
                echo json_encode(['success' => false, 'error' => 'Member not found']);
            }
            break;
            
        case 'inventory-report':
            $books = $db->fetchAll("SELECT b.*, c.name as category_name,
                (SELECT COUNT(*) FROM items WHERE book_id = b.id) as total_items,
                (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as available_items
                FROM books b 
                LEFT JOIN categories c ON b.category_id = c.id 
                WHERE b.withdrawn = 0 
                ORDER BY b.title");
            
            $data = [
                'summary' => [
                    'Total Books' => count($books),
                    'Total Items' => array_sum(array_column($books, 'total_items')),
                    'Available Items' => array_sum(array_column($books, 'available_items')),
                    'Report Date' => date('F d, Y H:i:s')
                ],
                'table' => [
                    'headers' => ['Title', 'Author', 'Category', 'Total', 'Available', 'Shelf #'],
                    'rows' => array_map(function($b) {
                        return [
                            substr($b['title'], 0, 40),
                            substr($b['author'] ?? 'N/A', 0, 25),
                            substr($b['category_name'] ?? 'N/A', 0, 20),
                            $b['total_items'],
                            $b['available_items'],
                            $b['shelf_number'] ?? 'N/A'
                        ];
                    }, $books)
                ]
            ];
            
            $pdf = PDF::generateReport('Book Inventory Report', $data);
            $pdf->output('inventory-report-' . date('Y-m-d') . '.pdf');
            break;
            
        case 'circulation-report':
            $startDate = $_GET['start_date'] ?? date('Y-m-01');
            $endDate = $_GET['end_date'] ?? date('Y-m-d');
            
            $loans = $db->fetchAll("SELECT l.*, b.title, u.name as member_name
                FROM loans l 
                JOIN items i ON l.item_id = i.id 
                JOIN books b ON i.book_id = b.id 
                JOIN users u ON l.user_id = u.id 
                WHERE DATE(l.loan_date) BETWEEN ? AND ?
                ORDER BY l.loan_date DESC", [$startDate, $endDate]);
            
            $activeLoans = array_filter($loans, fn($l) => $l['status'] === 'active');
            $returnedLoans = array_filter($loans, fn($l) => $l['status'] === 'returned');
            $overdueLoans = array_filter($loans, fn($l) => $l['status'] === 'overdue' || ($l['status'] === 'active' && strtotime($l['due_date']) < time()));
            
            $data = [
                'summary' => [
                    'Report Period' => date('M d, Y', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate)),
                    'Total Loans' => count($loans),
                    'Active Loans' => count($activeLoans),
                    'Returned' => count($returnedLoans),
                    'Overdue' => count($overdueLoans)
                ],
                'table' => [
                    'headers' => ['Date', 'Book', 'Member', 'Due Date', 'Status'],
                    'rows' => array_map(function($l) {
                        $status = $l['status'];
                        if ($l['status'] === 'active' && strtotime($l['due_date']) < time()) {
                            $status = 'Overdue';
                        }
                        return [
                            date('M d', strtotime($l['loan_date'])),
                            substr($l['title'], 0, 30),
                            substr($l['member_name'], 0, 20),
                            date('M d', strtotime($l['due_date'])),
                            $status
                        ];
                    }, $loans)
                ]
            ];
            
            $pdf = PDF::generateReport('Circulation Report', $data);
            $pdf->output('circulation-report-' . date('Y-m-d') . '.pdf');
            break;
            
        case 'members-report':
            $members = $db->fetchAll("SELECT u.*, 
                (SELECT COUNT(*) FROM loans WHERE user_id = u.id) as total_loans,
                (SELECT COUNT(*) FROM loans WHERE user_id = u.id AND status = 'active') as active_loans
                FROM users u 
                WHERE u.role = 'member'
                ORDER BY u.created_at DESC");
            
            $data = [
                'summary' => [
                    'Total Members' => count($members),
                    'Active Members' => count(array_filter($members, fn($m) => $m['status'] === 'active')),
                    'Suspended' => count(array_filter($members, fn($m) => $m['status'] === 'suspended')),
                    'Report Date' => date('F d, Y H:i:s')
                ],
                'table' => [
                    'headers' => ['Name', 'Email', 'Card #', 'Status', 'Loans', 'Active'],
                    'rows' => array_map(function($m) {
                        return [
                            substr($m['name'], 0, 25),
                            substr($m['email'], 0, 30),
                            $m['card_number'] ?? 'N/A',
                            ucfirst($m['status']),
                            $m['total_loans'],
                            $m['active_loans']
                        ];
                    }, $members)
                ]
            ];
            
            $pdf = PDF::generateReport('Members Report', $data);
            $pdf->output('members-report-' . date('Y-m-d') . '.pdf');
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid report type']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
