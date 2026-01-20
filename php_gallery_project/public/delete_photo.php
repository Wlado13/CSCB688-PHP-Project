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

$st = db()->prepare("SELECT * FROM photos WHERE id=?");
$st->execute([$photo_id]);
$p = $st->fetch();
if (!$p) { flash_set('err', 'Няма такава снимка.'); redirect('/index.php'); }

if ((int)$p['user_id'] !== $uid) {
    flash_set('err', 'Само собственикът може да трие снимката.');
    redirect('/photo.php?id=' . $photo_id);
}

$file = __DIR__ . '/uploads/' . $p['file_name'];
if (is_file($file)) @unlink($file);

$st = db()->prepare("DELETE FROM photos WHERE id=?");
$st->execute([$photo_id]);

flash_set('ok', 'Снимката е изтрита.');
redirect('/index.php?mine=1');
