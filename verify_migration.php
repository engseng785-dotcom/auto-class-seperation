<?php
/**
 * 数据库迁移验证脚本
 * 用于检查 mark_change_requests 表是否创建成功
 */

require_once __DIR__ . '/config.php';

echo "<h2>Database Migration Verification</h2>";
echo "<hr>";

try {
    $pdo = getDBConnection();
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    
    // Check if mark_change_requests table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'mark_change_requests'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Table 'mark_change_requests' exists!</p>";
        
        // Show table structure
        echo "<h3>Table Structure:</h3>";
        $struct = $pdo->query("DESCRIBE mark_change_requests");
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        foreach ($struct as $row) {
            echo "<tr>";
            echo "<td>{$row['Field']}</td>";
            echo "<td>{$row['Type']}</td>";
            echo "<td>{$row['Null']}</td>";
            echo "<td>{$row['Key']}</td>";
            echo "<td>{$row['Default']}</td>";
            echo "<td>{$row['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>✗ Table 'mark_change_requests' does NOT exist!</p>";
        echo "<p>Please run the migration script: <code>migration_add_change_requests.sql</code></p>";
    }
    
    // Check if class_change_requests has change_type column
    $stmt = $pdo->query("SHOW COLUMNS FROM class_change_requests LIKE 'change_type'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Column 'change_type' exists in 'class_change_requests'!</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Column 'change_type' does NOT exist in'class_change_requests'!</p>";
    }
    
    // Count pending requests
    echo "<h3>Pending Requests Summary:</h3>";
    
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM class_change_requests WHERE status='pending'")->fetchColumn();
        echo "<p>• Pending class change requests: <strong>$count</strong></p>";
    } catch(Exception $e) {
        echo "<p>• Pending class change requests: <em>Table may not exist yet</em></p>";
    }
    
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM mark_change_requests WHERE status='pending'")->fetchColumn();
        echo "<p>• Pending mark change requests: <strong>$count</strong></p>";
    } catch(Exception $e) {
        echo "<p>• Pending mark change requests: <em>Table may not exist yet</em></p>";
    }
    
    echo "<hr>";
    echo "<h3>Next Steps:</h3>";
    echo "<ol>";
    echo "<li>If tables don't exist, run: <code>mysql -u root -p auto_class_separation &lt; migration_add_change_requests.sql</code></li>";
    echo "<li>Test staff functionality: Login as staff and visit <code>staff_students.php</code></li>";
    echo "<li>Test admin functionality: Login as admin and visit <code>dashboard.php</code></li>";
    echo "</ol>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ Database connection failed!</p>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check your database configuration in <code>config.php</code></p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Migration Verification</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
        table { border-collapse: collapse; margin-top: 10px; }
        th { background: #f0f0f0; }
    </style>
</head>
<body>
</body>
</html>
