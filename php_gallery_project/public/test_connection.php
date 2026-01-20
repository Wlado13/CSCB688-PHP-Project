<?php
require_once __DIR__ . '/../app/core/bootstrap.php';
require_once __DIR__ . '/../app/core/db.php';

header('Content-Type: text/plain; charset=utf-8');
try {
    $v = db()->query("SELECT VERSION() AS v")->fetch();
    echo "OK ✅ Connected to MySQL. Version: " . ($v['v'] ?? 'unknown') . "\n";
    echo "DB: " . DB_NAME . "\n";
} catch (Throwable $e) {
    echo "FAIL ❌ " . $e->getMessage() . "\n";
}
