<?php
require_once 'config/config.php';
require_once 'config/database.php';

try {
    $db = Database::getInstance();
    $result = $db->fetchOne("SELECT COUNT(*) as count FROM books");
    echo "Database Connected! Books count: " . $result['count'];
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
