<?php
require_once __DIR__ . '/../app/core/bootstrap.php';
require_once __DIR__ . '/../app/core/db.php';

// cookie view
$view = $_COOKIE['view'] ?? 'grid';
if (isset($_GET['view']) && in_array($_GET['view'], ['grid','list'], true)) {
    $view = $_GET['view'];
    setcookie('view', $view, time() + 60*60*24*30, "/");
    $q = $_GET; unset($q['view']);
    $qs = $q ? ('?' . http_build_query($q)) : '';
    redirect('/index.php' . $qs);
}

$page_title = "Галерия";
require_once __DIR__ . '/../app/views/header.php';

$me = current_user();
$q = trim($_GET['q'] ?? '');
$mine = (int)($_GET['mine'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 12;
$off = ($page - 1) * $per;

$params = [];
$where = [];

if ($mine && $me) {
    $where[] = "p.user_id = ?";
    $params[] = (int)$me['id'];
} else {
    if ($me) {
        $where[] = "(p.is_public = 1 OR p.user_id = ?)";
        $params[] = (int)$me['id'];
    } else {
        $where[] = "p.is_public = 1";
    }
}

if ($q !== '') {
    $where[] = "(p.title LIKE ? OR p.description LIKE ? OR p.original_name LIKE ? OR u.username LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$where_sql = $where ? ("WHERE " . implode(" AND ", $where)) : "";

$st = db()->prepare("SELECT COUNT(*) c
                     FROM photos p
                     JOIN users u ON u.id=p.user_id
                     $where_sql");
$st->execute($params);
$total = (int)($st->fetch()['c'] ?? 0);
$pages = max(1, (int)ceil($total / $per));

$st = db()->prepare("SELECT p.*, u.username, u.display_name,
                        (SELECT COUNT(*) FROM likes l WHERE l.photo_id=p.id) AS like_count,
                        (SELECT COUNT(*) FROM comments c WHERE c.photo_id=p.id) AS comment_count
                     FROM photos p
                     JOIN users u ON u.id=p.user_id
                     $where_sql
                     ORDER BY p.created_at DESC
                     LIMIT $per OFFSET $off");
$st->execute($params);
$photos = $st->fetchAll();

function page_link(array $extra = []): string {
    $q = $_GET;
    $q = array_merge($q, $extra);
    return "index.php" . ($q ? ("?" . http_build_query($q)) : "");
}
?>

<div class="card" style="margin-top:12px;">
  <div class="controls">
    <form method="get" action="index.php">
      <input type="text" name="q" placeholder="Търси (заглавие, потребител...)" value="<?= h($q) ?>">
      <?php if ($me): ?>
        <label class="muted" style="display:flex; gap:6px; align-items:center;">
          <input type="checkbox" name="mine" value="1" <?= $mine ? 'checked' : '' ?>>
          само мои
        </label>
      <?php endif; ?>
      <button class="btn" type="submit">Търси</button>
    </form>

    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
      <span class="muted">Изглед:</span>
      <a class="btn" href="<?= h(page_link(['view'=>'grid'])) ?>">Grid</a>
      <a class="btn" href="<?= h(page_link(['view'=>'list'])) ?>">List</a>
      <?php if ($me): ?><a class="btn primary" href="upload.php">+ Качи</a><?php endif; ?>
    </div>
  </div>

  <?php if (!$photos): ?>
    <div class="panel"><p class="muted">Няма резултати.</p></div>
  <?php else: ?>
    <?php if ($view === 'list'): ?>
      <div class="list">
        <?php foreach ($photos as $p): ?>
          <div class="row">
            <a href="photo.php?id=<?= (int)$p['id'] ?>"><img src="uploads/<?= h($p['file_name']) ?>" alt=""></a>
            <div class="info">
              <div class="title"><a href="photo.php?id=<?= (int)$p['id'] ?>"><?= h($p['title']) ?></a></div>
              <div class="desc"><?= h($p['description'] ?? '') ?></div>
              <div class="sub">
                от <?= h($p['display_name'] ?: $p['username']) ?>
                · <?= h($p['is_public'] ? 'публична' : 'лична') ?>
                · ❤️ <?= (int)$p['like_count'] ?> · 💬 <?= (int)$p['comment_count'] ?>
              </div>
            </div>
            <div class="muted"><?= h(date('d.m.Y', strtotime($p['created_at']))) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($photos as $p): ?>
          <div class="item">
            <a href="photo.php?id=<?= (int)$p['id'] ?>">
              <img class="thumb" src="uploads/<?= h($p['file_name']) ?>" alt="">
            </a>
            <div class="meta">
              <div style="min-width:0;">
                <div class="t"><?= h($p['title']) ?></div>
                <div class="s">от <?= h($p['display_name'] ?: $p['username']) ?></div>
              </div>
              <div class="s" style="text-align:right;">
                ❤️ <?= (int)$p['like_count'] ?><br>💬 <?= (int)$p['comment_count'] ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="pagination">
      <?php $prev = max(1, $page - 1); $next = min($pages, $page + 1); ?>
      <?php if ($page > 1): ?><a href="<?= h(page_link(['page'=>$prev])) ?>">←</a><?php endif; ?>
      <?php for ($i = max(1, $page-2); $i <= min($pages, $page+2); $i++): ?>
        <?php if ($i === $page): ?><span class="cur"><?= $i ?></span>
        <?php else: ?><a href="<?= h(page_link(['page'=>$i])) ?>"><?= $i ?></a><?php endif; ?>
      <?php endfor; ?>
      <?php if ($page < $pages): ?><a href="<?= h(page_link(['page'=>$next])) ?>">→</a><?php endif; ?>
      <span class="muted">Общо: <?= $total ?></span>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../app/views/footer.php'; ?>
