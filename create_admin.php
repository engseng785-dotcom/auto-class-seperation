<?php
require_once 'config.php';

$pdo = getDBConnection();
$username = "admin";
$plainPassword = "admin123";
$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

// 删除旧的 admin
$pdo->prepare("DELETE FROM users WHERE username=?")->execute([$username]);

// 插入新的 admin
$stmt = $pdo->prepare("INSERT INTO users (username, password, email) VALUES (?, ?, ?)");
$stmt->execute([$username, $hashedPassword, "admin@system.com"]);

echo "✅ Admin created: admin / admin123";
