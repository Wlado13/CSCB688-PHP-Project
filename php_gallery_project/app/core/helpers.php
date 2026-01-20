<?php
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function redirect(string $path): void {
    $base = defined('BASE_URL') ? BASE_URL : '';
    header("Location: " . $base . $path);
    exit;
}

function current_url_path(): string {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $base = defined('BASE_URL') ? BASE_URL : '';
    if ($base && str_starts_with($uri, $base)) $uri = substr($uri, strlen($base));
    return $uri ?: '/';
}

function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function now_sql(): string { return (new DateTime('now'))->format('Y-m-d H:i:s'); }

function ensure_upload_dir(): string {
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    return realpath($dir) ?: $dir;
}
