<?php
// ============================================================
// OSTSC Library - Installation Script
// ============================================================
// Run this after uploading files to your server
// ============================================================

require_once 'config/config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>OSTSC Library - Installation</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        h1 { color: #c41e3a; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        code { background: #eee; padding: 2px 6px; border-radius: 3px; }
        .btn { display: inline-block; background: #c41e3a; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    </style>
</head>
<body>
    <h1>OSTSC Library Installation</h1>";

try {
    $db = Database::getInstance();
    
    // Check database connection
    echo "<div class='success'>✓ Database connection successful!</div>";
    
    // Check tables
    $tables = ['users', 'books', 'items', 'loans', 'fines', 'categories', 'rooms', 'events'];
    echo "<div class='info'>Checking tables...</div>";
    
    $allTables = true;
    foreach ($tables as $table) {
        try {
            $db->fetchOne("SELECT COUNT(*) FROM {$table}");
            echo "<div class='success'>✓ Table '{$table}' exists</div>";
        } catch (Exception $e) {
            echo "<div class='error'>✗ Table '{$table}' missing</div>";
            $allTables = false;
        }
    }
    
    if ($allTables) {
        echo "<div class='success'><h2>✓ Installation Complete!</h2></div>";
        echo "<p><strong>Admin Login:</strong></p>";
        echo "<p>Email: <code>derefilansi@gmail.com</code></p>";
        echo "<p>Password: <code>SDN@IoT2923</code></p>";
        echo "<br>";
        echo "<a href='index.php' class='btn'>Go to Library Website →</a>";
        echo "<br><br>";
        echo "<a href='admin/dashboard.php' class='btn'>Go to Admin Panel →</a>";
    } else {
        echo "<div class='error'><h2>Some tables are missing!</h2></div>";
        echo "<p>Please import the database.sql file via phpMyAdmin first.</p>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "<h2>Installation Error</h2>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
    
    echo "<div class='info'>";
    echo "<h3>Troubleshooting:</h3>";
    echo "<ol>";
    echo "<li>Make sure you've updated <code>config/config.php</code> with your database credentials</li>";
    echo "<li>Verify your MySQL hostname, database name, username, and password</li>";
    echo "<li>Check that you've imported <code>database.sql</code> into your database</li>";
    echo "</ol>";
    echo "</div>";
}

echo "</body></html>";
?>
