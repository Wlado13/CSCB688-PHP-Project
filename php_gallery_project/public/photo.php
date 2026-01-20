<?php
require_once __DIR__ . '/../app/core/bootstrap.php';
require_once __DIR__ . '/../app/core/db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { http_response_code(404); die("Not found"); }

$me = current_user();

$st = db()->prepare("SELECT p.*, u.username, u.display_name
                     FROM photos p JOIN users u ON u.id=p.user_id
                     WHERE p.id=?");
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { http_response_code(404); die("Not found"); }

$is_owner = $me && ((int)$me['id'] === (int)$p['user_id']);
if (!(int)$p['is_public'] && !$is_owner) {
    http_response_code(403);
    die("Нямаш достъп до тази снимка.");
}

$st = db()->prepare("SELECT COUNT(*) c FROM likes WHERE photo_id=?");
$st->execute([$id]);
$like_count = (int)($st->fetch()['c'] ?? 0);

$liked = false;
if ($me) {
    $st = db()->prepare("SELECT 1 FROM likes WHERE photo_id=? AND user_id=?");
    $st->execute([$id, (int)$me['id']]);
    $liked = (bool)$st->fetchColumn();
}

$st = db()->prepare("SELECT c.*, u.username, u.display_name
                     FROM comments c JOIN users u ON u.id=c.user_id
                     WHERE c.photo_id=?
                     ORDER BY c.created_at DESC");
$st->execute([$id]);
$comments = $st->fetchAll();

$page_title = $p['title'];
require_once __DIR__ . '/../app/views/header.php';
?>

<div class="card" style="margin-top:12px;">
  <div class="photo">
    <div><img src="uploads/<?= h($p['file_name']) ?>" alt=""></div>
    <div class="panel">
      <h2 style="margin-top:0;"><?= h($p['title']) ?></h2>
      <?php if (!empty($p['description'])): ?><p><?= nl2br(h($p['description'])) ?></p><?php endif; ?>
      <p class="muted">
        от <b><?= h($p['display_name'] ?: $p['username']) ?></b>
        · <?= h(date('d.m.Y H:i', strtotime($p['created_at']))) ?>
        · <?= h((int)$p['is_public'] ? 'публична' : 'лична') ?>
      </p>

      <div class="kpi">
        <span class="badge">❤️ <?= $like_count ?></span>
        <span class="badge">💬 <?= count($comments) ?></span>
      </div>

      <?php if ($me): ?>
        <form method="post" action="like.php" style="margin-top:12px;">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="photo_id" value="<?= (int)$p['id'] ?>">
          <button class="btn <?= $liked ? '' : 'primary' ?>" type="submit">
            <?= $liked ? 'Премахни харесване' : 'Харесай' ?>
          </button>
        </form>
      <?php else: ?>
        <p class="muted" style="margin-top:12px;">Влез в профила си, за да харесваш и коментираш.</p>
      <?php endif; ?>

      <?php if ($is_owner): ?>
        <form method="post" action="delete_photo.php" onsubmit="return confirm('Сигурен ли си?');" style="margin-top:12px;">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="photo_id" value="<?= (int)$p['id'] ?>">
          <button class="btn danger" type="submit">Изтрий снимката</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel" style="border-top:1px solid #e7e8ee;">
    <h3>Коментари</h3>

    <?php if ($me): ?>
      <form method="post" action="comment_add.php" style="max-width:800px;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="photo_id" value="<?= (int)$p['id'] ?>">
        <textarea name="body" placeholder="Напиши коментар..." required></textarea>
        <button class="btn primary" type="submit" style="margin-top:8px;">Добави</button>
      </form>
    <?php endif; ?>

    <?php foreach ($comments as $c): ?>
      <div class="comment">
        <div class="h">
          <span><?= h($c['display_name'] ?: $c['username']) ?></span>
          <span><?= h(date('d.m.Y H:i', strtotime($c['created_at']))) ?></span>
        </div>
        <div style="margin-top:6px;"><?= nl2br(h($c['body'])) ?></div>
      </div>
    <?php endforeach; ?>

    <?php if (!$comments): ?><p class="muted">Няма коментари.</p><?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../app/views/footer.php'; ?>
