<?php
require_once __DIR__ . '/config.php';

header('Content-Type: text/plain; charset=utf-8');

function columnExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

try {
    $pdo = getDBConnection();

    $hasRole = columnExists($pdo, 'users', 'role');
    $sql = $hasRole
        ? "SELECT id, username, email, role, created_at FROM users ORDER BY id"
        : "SELECT id, username, email, created_at FROM users ORDER BY id";

    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    echo "users_count=" . count($rows) . PHP_EOL;
    foreach ($rows as $r) {
        echo $r['id'] . "\t" . $r['username'] . "\t" . ($r['email'] ?? '') . ($hasRole ? ("\t" . ($r['role'] ?? '')) : "") . "\t" . ($r['created_at'] ?? '') . PHP_EOL;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo "ERROR: " . $e->getMessage() . PHP_EOL;
}

