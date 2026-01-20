<?php
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/flash.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/csrf.php';

$me = current_user();
$flash = flash_get();
?>
<!doctype html>
<html lang="bg">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($page_title) ? h($page_title) . " — " : "" ?>PHP Gallery</title>
  <link rel="stylesheet" href="<?= h((BASE_URL ?: '') . '/assets/css/style.css') ?>">
</head>
<body>
<div class="container">
  <div class="card">
    <div class="nav">
      <div class="left">
        <a class="brand" href="<?= h((BASE_URL ?: '') . '/index.php') ?>">📷 PHP Gallery</a>
        <span class="badge">PHP + MySQL</span>
      </div>
      <div class="right">
        <a href="<?= h((BASE_URL ?: '') . '/index.php') ?>">Галерия</a>
        <?php if ($me): ?>
          <a href="<?= h((BASE_URL ?: '') . '/upload.php') ?>">Качи</a>
          <a href="<?= h((BASE_URL ?: '') . '/profile.php') ?>">Профил</a>
          <a href="<?= h((BASE_URL ?: '') . '/logout.php') ?>">Изход</a>
        <?php else: ?>
          <a href="<?= h((BASE_URL ?: '') . '/login.php') ?>">Вход</a>
          <a href="<?= h((BASE_URL ?: '') . '/register.php') ?>">Регистрация</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash <?= $flash['type']==='ok' ? 'ok' : 'err' ?>">
      <?= h($flash['msg']) ?>
    </div>
  <?php endif; ?>
