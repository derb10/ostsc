<?php
/**
 * OSTSC Library - Analytics API
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/AnalyticsEngine.php';

$response = ['success' => false, 'data' => null, 'error' => null];

try {
    $analytics = new AnalyticsEngine();
    $type = $_GET['type'] ?? 'stats';
    
    switch ($type) {
        case 'stats':
            $response['data'] = $analytics->getStats();
            $response['success'] = true;
            break;
            
        case 'forecast':
            $response['data'] = [
                'circulation' => $analytics->predictCirculation(),
                'inventory' => $analytics->forecastInventory()
            ];
            $response['success'] = true;
            break;
            
        case 'overdue-risk':
            $days = intval($_GET['days'] ?? 7);
            $response['data'] = [
                'upcoming_overdue' => $analytics->predictOverdue($days),
                'at_risk_books' => $analytics->identifyAtRiskBooks()
            ];
            $response['success'] = true;
            break;
            
        case 'categories':
            $response['data'] = $analytics->predictPopularCategories();
            $response['success'] = true;
            break;
            
        case 'engagement':
            $user_id = intval($_GET['user_id'] ?? 0);
            $response['data'] = $analytics->getMemberEngagement($user_id ?: null);
            $response['success'] = true;
            break;
            
        case 'collection':
            $response['data'] = $analytics->getCollectionGaps();
            $response['success'] = true;
            break;
            
        case 'monthly':
            $year = intval($_GET['year'] ?? date('Y'));
            $month = intval($_GET['month'] ?? date('m'));
            $response['data'] = $analytics->getMonthlyReport($year, $month);
            $response['success'] = true;
            break;
            
        default:
            $response['error'] = 'Unknown analytics type';
    }
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT);
