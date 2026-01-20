<?php
require_once __DIR__ . '/../app/core/bootstrap.php';
require_once __DIR__ . '/../app/core/db.php';

require_login();
if (!is_post()) redirect('/index.php');
csrf_check();

$photo_id = (int)($_POST['photo_id'] ?? 0);
if ($photo_id <= 0) redirect('/index.php');

$me = current_user();
$uid = (int)$me['id'];

$st = db()->prepare("SELECT user_id, is_public FROM photos WHERE id=?");
$st->execute([$photo_id]);
$p = $st->fetch();
if (!$p) { flash_set('err', 'Няма такава снимка.'); redirect('/index.php'); }

$is_owner = ((int)$p['user_id'] === $uid);
if (!(int)$p['is_public'] && !$is_owner) { flash_set('err', 'Нямаш достъп.'); redirect('/index.php'); }

$st = db()->prepare("SELECT 1 FROM likes WHERE user_id=? AND photo_id=?");
$st->execute([$uid, $photo_id]);
if ($st->fetchColumn()) {
    $st = db()->prepare("DELETE FROM likes WHERE user_id=? AND photo_id=?");
    $st->execute([$uid, $photo_id]);
} else {
    $st = db()->prepare("INSERT INTO likes (user_id, photo_id, created_at) VALUES (?,?,?)");
    $st->execute([$uid, $photo_id, now_sql()]);
}
redirect('/photo.php?id=' . $photo_id);
