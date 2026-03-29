<?php
/**
 * OSTSC Library - Predictive Analytics Engine
 */

class AnalyticsEngine {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get library statistics overview
     */
    public function getStats() {
        $stats = [];
        
        // Total books
        $stats['total_books'] = $this->db->fetchOne("SELECT COUNT(*) as c FROM books WHERE opac_visible = 1")['c'];
        
        // Total members
        $stats['total_members'] = $this->db->fetchOne("SELECT COUNT(*) as c FROM users WHERE role = 'member'")['c'];
        
        // Active loans
        $stats['active_loans'] = $this->db->fetchOne("SELECT COUNT(*) as c FROM loans WHERE status = 'active'")['c'];
        
        // Overdue count
        $stats['overdue_loans'] = $this->db->fetchOne("SELECT COUNT(*) as c FROM loans WHERE status = 'overdue'")['c'];
        
        // Available books
        $stats['available_items'] = $this->db->fetchOne("SELECT COUNT(*) as c FROM items WHERE status = 'available'")['c'];
        
        // Total items
        $stats['total_items'] = $this->db->fetchOne("SELECT COUNT(*) as c FROM items")['c'];
        
        return $stats;
    }
    
    /**
     * Predict next month's circulation
     */
    public function predictCirculation($months_ahead = 1) {
        // Get historical data for last 6 months
        $monthly_data = $this->db->fetchAll("
            SELECT 
                DATE_FORMAT(loan_date, '%Y-%m') as month,
                COUNT(*) as loans
            FROM loans
            WHERE loan_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(loan_date, '%Y-%m')
            ORDER BY month
        ");
        
        if (count($monthly_data) < 3) {
            return [
                'predicted_loans' => 0,
                'predicted_returns' => 0,
                'confidence' => 'low',
                'trend' => 'insufficient_data'
            ];
        }
        
        $values = array_column($monthly_data, 'loans');
        $avg = array_sum($values) / count($values);
        
        // Simple linear regression for trend
        $n = count($values);
        $x_sum = 0;
        $xy_sum = 0;
        $x2_sum = 0;
        
        foreach ($values as $i => $val) {
            $x_sum += $i;
            $xy_sum += $i * $val;
            $x2_sum += $i * $i;
        }
        
        $slope = ($n * $xy_sum - $x_sum * array_sum($values)) / ($n * $x2_sum - $x_sum * $x_sum);
        $intercept = (array_sum($values) - $slope * $x_sum) / $n;
        
        // Predict next month
        $predicted = $intercept + $slope * $n;
        $predicted = max(0, round($predicted));
        
        // Calculate confidence based on variance
        $variance = 0;
        foreach ($values as $val) {
            $variance += pow($val - $avg, 2);
        }
        $std_dev = sqrt($variance / $n);
        $cv = $std_dev / $avg; // Coefficient of variation
        
        $confidence = 'high';
        if ($cv > 0.3) $confidence = 'medium';
        if ($cv > 0.5) $confidence = 'low';
        
        $trend = 'stable';
        if ($slope > 5) $trend = 'growing';
        if ($slope < -5) $trend = 'declining';
        
        return [
            'predicted_loans' => $predicted,
            'predicted_returns' => round($predicted * 0.95),
            'confidence' => $confidence,
            'trend' => $trend,
            'monthly_avg' => round($avg),
            'growth_rate' => round($slope > 0 ? ($slope / $avg) * 100 : 0, 1)
        ];
    }
    
    /**
     * Predict which books will be overdue soon
     */
    public function predictOverdue($days_ahead = 7) {
        return $this->db->fetchAll("
            SELECT l.*, b.title, b.author, u.name as member_name, u.email,
                DATEDIFF(l.due_date, CURDATE()) as days_until_due
            FROM loans l
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            JOIN users u ON l.user_id = u.id
            WHERE l.status = 'active'
            AND l.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            ORDER BY l.due_date ASC
        ", [$days_ahead]);
    }
    
    /**
     * Identify books at risk of being lost (overdue > 30 days)
     */
    public function identifyAtRiskBooks() {
        return $this->db->fetchAll("
            SELECT l.*, b.title, b.author, b.isbn, u.name as member_name,
                DATEDIFF(NOW(), l.due_date) as days_overdue,
                b.average_price as replacement_cost
            FROM loans l
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            JOIN users u ON l.user_id = u.id
            WHERE l.status = 'overdue'
            AND DATEDIFF(NOW(), l.due_date) > 14
            ORDER BY days_overdue DESC
            LIMIT 20
        ");
    }
    
    /**
     * Predict popular categories for next month
     */
    public function predictPopularCategories() {
        $categories = $this->db->fetchAll("
            SELECT c.name, c.id,
                COUNT(CASE WHEN l.loan_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as recent_borrows,
                COUNT(CASE WHEN l.loan_date >= DATE_SUB(NOW(), INTERVAL 60 DAY) 
                    AND l.loan_date < DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as prev_borrows
            FROM categories c
            LEFT JOIN books b ON c.id = b.category_id
            LEFT JOIN items i ON b.id = i.book_id
            LEFT JOIN loans l ON i.id = l.item_id
            WHERE c.active = 1
            GROUP BY c.id
            HAVING recent_borrows > 0
            ORDER BY recent_borrows DESC
        ");
        
        $predictions = [];
        foreach ($categories as $cat) {
            $trend = 'stable';
            if ($cat['recent_borrows'] > $cat['prev_borrows'] * 1.2) {
                $trend = 'rising';
            } elseif ($cat['recent_borrows'] < $cat['prev_borrows'] * 0.8) {
                $trend = 'declining';
            }
            
            $predictions[] = [
                'category' => $cat['name'],
                'recent_borrows' => $cat['recent_borrows'],
                'trend' => $trend,
                'demand_level' => $cat['recent_borrows'] > 50 ? 'high' : ($cat['recent_borrows'] > 20 ? 'medium' : 'low')
            ];
        }
        
        return $predictions;
    }
    
    /**
     * Member engagement score
     */
    public function getMemberEngagement($user_id = null) {
        $sql = "
            SELECT u.id, u.name, u.email,
                COUNT(l.id) as total_borrows,
                SUM(CASE WHEN l.status = 'returned' THEN 1 ELSE 0 END) as returns,
                SUM(CASE WHEN l.status = 'overdue' THEN 1 ELSE 0 END) as overdue_count,
                MAX(l.loan_date) as last_activity,
                (SELECT COUNT(*) FROM book_reviews WHERE user_id = u.id) as reviews_written
            FROM users u
            LEFT JOIN loans l ON u.id = l.user_id
            WHERE u.role = 'member'
        ";
        
        $params = [];
        if ($user_id) {
            $sql .= " AND u.id = ?";
            $params[] = $user_id;
        }
        
        $sql .= " GROUP BY u.id ORDER BY total_borrows DESC";
        
        $members = $user_id 
            ? [$this->db->fetchOne($sql, $params)]
            : $this->db->fetchAll($sql);
        
        $scores = [];
        foreach ($members as $member) {
            if (!$member || $member['total_borrows'] == 0) continue;
            
            // Calculate engagement score (0-100)
            $score = 0;
            
            // Activity level (40 points max)
            $score += min(40, $member['total_borrows'] * 2);
            
            // Return rate (30 points max)
            $return_rate = $member['returns'] / $member['total_borrows'];
            $score += $return_rate * 30;
            
            // Engagement bonus (20 points)
            $score += min(20, $member['reviews_written'] * 5);
            
            // Overdue penalty (-10 per overdue)
            $score -= min(30, $member['overdue_count'] * 10);
            $score = max(0, $score);
            
            $tier = 'bronze';
            if ($score >= 80) $tier = 'gold';
            elseif ($score >= 60) $tier = 'silver';
            
            $scores[] = [
                'user_id' => $member['id'],
                'name' => $member['name'],
                'email' => $member['email'],
                'engagement_score' => round($score),
                'tier' => $tier,
                'total_borrows' => $member['total_borrows'],
                'reviews_written' => $member['reviews_written'],
                'last_activity' => $member['last_activity']
            ];
        }
        
        return $user_id ? ($scores[0] ?? null) : $scores;
    }
    
    /**
     * Collection analysis - gaps and recommendations
     */
    public function getCollectionGaps() {
        $gaps = [];
        
        // Categories with low inventory
        $low_categories = $this->db->fetchAll("
            SELECT c.name, COUNT(b.id) as book_count,
                (SELECT COUNT(*) FROM loans l 
                 JOIN items i ON l.item_id = i.id 
                 WHERE i.book_id IN (SELECT id FROM books WHERE category_id = c.id)
                 AND l.loan_date >= DATE_SUB(NOW(), INTERVAL 90 DAY)) as recent_demand
            FROM categories c
            LEFT JOIN books b ON c.id = b.category_id AND b.opac_visible = 1
            GROUP BY c.id
            HAVING book_count < 20 OR (recent_demand > 50 AND book_count < 30)
            ORDER BY recent_demand DESC
        ");
        
        foreach ($low_categories as $cat) {
            $gaps[] = [
                'type' => 'low_inventory',
                'category' => $cat['name'],
                'current_books' => $cat['book_count'],
                'demand' => $cat['recent_demand'],
                'recommendation' => "Consider adding more books to '{$cat['name']}' collection"
            ];
        }
        
        // Books never borrowed
        $unused = $this->db->fetchAll("
            SELECT b.id, b.title, b.author, c.name as category, b.created_at
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            LEFT JOIN items i ON b.id = i.book_id
            LEFT JOIN loans l ON i.id = l.item_id
            WHERE b.opac_visible = 1 AND b.withdrawn = 0
            GROUP BY b.id
            HAVING COUNT(l.id) = 0
            ORDER BY b.created_at ASC
            LIMIT 10
        ");
        
        foreach ($unused as $book) {
            $gaps[] = [
                'type' => 'never_borrowed',
                'book_id' => $book['id'],
                'title' => $book['title'],
                'author' => $book['author'],
                'category' => $book['category'],
                'age_months' => round((time() - strtotime($book['created_at'])) / (30 * 24 * 3600)),
                'recommendation' => "Consider promoting '{$book['title']}' or reviewing if it meets user needs"
            ];
        }
        
        return $gaps;
    }
    
    /**
     * Monthly circulation report
     */
    public function getMonthlyReport($year = null, $month = null) {
        $year = $year ?? date('Y');
        $month = $month ?? date('m');
        
        $start = "{$year}-{$month}-01";
        $end = date('Y-m-t', strtotime($start));
        
        $report = [];
        
        // Checkouts
        $report['checkouts'] = $this->db->fetchOne("
            SELECT COUNT(*) as c FROM loans WHERE loan_date BETWEEN ? AND ?
        ", [$start, $end])['c'];
        
        // Returns
        $report['returns'] = $this->db->fetchOne("
            SELECT COUNT(*) as c FROM loans WHERE return_date BETWEEN ? AND ?
        ", [$start, $end])['c'];
        
        // New members
        $report['new_members'] = $this->db->fetchOne("
            SELECT COUNT(*) as c FROM users WHERE created_at BETWEEN ? AND ? AND role = 'member'
        ", [$start, $end])['c'];
        
        // New books
        $report['new_books'] = $this->db->fetchOne("
            SELECT COUNT(*) as c FROM books WHERE created_at BETWEEN ? AND ?
        ", [$start, $end])['c'];
        
        // Top categories
        $report['top_categories'] = $this->db->fetchAll("
            SELECT c.name, COUNT(*) as borrows
            FROM loans l
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            JOIN categories c ON b.category_id = c.id
            WHERE l.loan_date BETWEEN ? AND ?
            GROUP BY c.id
            ORDER BY borrows DESC
            LIMIT 5
        ", [$start, $end]);
        
        // Top members
        $report['top_members'] = $this->db->fetchAll("
            SELECT u.name, u.email, COUNT(*) as borrows
            FROM loans l
            JOIN users u ON l.user_id = u.id
            WHERE l.loan_date BETWEEN ? AND ?
            GROUP BY u.id
            ORDER BY borrows DESC
            LIMIT 5
        ", [$start, $end]);
        
        // Top books
        $report['top_books'] = $this->db->fetchAll("
            SELECT b.title, b.author, COUNT(*) as borrows
            FROM loans l
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            WHERE l.loan_date BETWEEN ? AND ?
            GROUP BY b.id
            ORDER BY borrows DESC
            LIMIT 5
        ", [$start, $end]);
        
        return $report;
    }
    
    /**
     * Generate forecast for inventory needs
     */
    public function forecastInventory() {
        // Calculate average monthly checkout rate per category
        $rates = $this->db->fetchAll("
            SELECT c.name, c.id,
                COUNT(*) as total_borrows,
                COUNT(*) / 6 as monthly_avg
            FROM loans l
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            JOIN categories c ON b.category_id = c.id
            WHERE l.loan_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY c.id
        ");
        
        $forecast = [];
        foreach ($rates as $rate) {
            $current_copies = $this->db->fetchOne("
                SELECT COUNT(*) as c FROM items i
                JOIN books b ON i.book_id = b.id
                WHERE b.category_id = ?
            ", [$rate['id']])['c'];
            
            // Calculate how many copies needed for next 3 months
            $needed_3mo = $rate['monthly_avg'] * 3;
            $shortfall = max(0, $needed_3mo - $current_copies);
            
            $forecast[] = [
                'category' => $rate['name'],
                'current_copies' => $current_copies,
                'monthly_demand' => round($rate['monthly_avg'], 1),
                'projected_3mo_demand' => round($needed_3mo),
                'recommended_additions' => ceil($shortfall / 3),
                'priority' => $shortfall > $current_copies * 0.5 ? 'high' : 'normal'
            ];
        }
        
        return $forecast;
    }
}
