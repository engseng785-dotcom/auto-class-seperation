<?php
require_once __DIR__ . '/config.php';

header('Content-Type: text/plain; charset=utf-8');

try {
    $pdo = getDBConnection();

    $users = $pdo->query("SELECT id, username, email FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    echo "users_count=" . count($users) . PHP_EOL;
    foreach ($users as $u) {
        echo $u['id'] . " " . $u['username'] . " " . ($u['email'] ?? '') . PHP_EOL;
    }

    $username = 'admin';
    $plain = 'admin123';
    $stmt = $pdo->prepare("SELECT password FROM users WHERE username=?");
    $stmt->execute([$username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        echo "admin_exists=NO" . PHP_EOL;
        exit;
    }
    echo "admin_exists=YES" . PHP_EOL;
    echo "admin123_matches=" . (password_verify($plain, $row['password']) ? 'YES' : 'NO') . PHP_EOL;
} catch (Throwable $e) {
    echo "error=" . $e->getMessage() . PHP_EOL;
}

