<?php
require_once __DIR__ . '/../app/core/bootstrap.php';
require_once __DIR__ . '/../app/core/db.php';

try {
    $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
    db()->exec($sql);

    // create demo user if missing
    $st = db()->prepare("SELECT id FROM users WHERE username='demo_user'");
    $st->execute();
    if (!$st->fetchColumn()) {
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        $ins = db()->prepare("INSERT INTO users (username,email,pass_hash,display_name,bio,created_at) VALUES (?,?,?,?,?,?)");
        $ins->execute(['demo_user', 'demo@example.com', $hash, 'Demo User', 'Демо профил за тестове.', now_sql()]);
    }

    echo "<p>✅ DB е подготвена успешно.</p>";
    echo "<p>Демо акаунт: <b>demo_user</b> / <b>password123</b></p>";
    echo "<p><a href='index.php'>Към приложението</a></p>";
} catch (Throwable $e) {
    http_response_code(500);
    echo "<h3>❌ Грешка</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<p>Провери <code>config/database.php</code> (host/user/pass/port).</p>";
}
