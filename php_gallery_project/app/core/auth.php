<?php
require_once __DIR__ . '/db.php';

function is_logged_in(): bool { return !empty($_SESSION['user_id']); }

function require_login(): void {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = current_url_path();
        flash_set('err', 'Трябва да влезеш в профила си.');
        redirect('/login.php');
    }
}

function user_by_id(int $id): ?array {
    $st = db()->prepare("SELECT id, username, display_name, bio, created_at FROM users WHERE id=?");
    $st->execute([$id]);
    $u = $st->fetch();
    return $u ?: null;
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    static $cache = null;
    if ($cache && (int)$cache['id'] === (int)$_SESSION['user_id']) return $cache;
    $cache = user_by_id((int)$_SESSION['user_id']);
    return $cache;
}
