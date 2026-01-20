<?php
require_once __DIR__ . '/../app/core/bootstrap.php';
require_once __DIR__ . '/../app/core/db.php';

$page_title = "Вход";
$errors = [];
$username = '';

if (is_post()) {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $pass = (string)($_POST['password'] ?? '');

    $st = db()->prepare("SELECT id, username, pass_hash FROM users WHERE username=?");
    $st->execute([$username]);
    $u = $st->fetch();

    if (!$u || !password_verify($pass, $u['pass_hash'])) {
        $errors[] = "Грешно потребителско име или парола.";
    } else {
        $_SESSION['user_id'] = (int)$u['id'];
        flash_set('ok', 'Успешен вход.');
        $to = $_SESSION['redirect_after_login'] ?? '/index.php';
        unset($_SESSION['redirect_after_login']);
        redirect($to);
    }
}

require_once __DIR__ . '/../app/views/header.php';
?>

<div class="card" style="margin-top:12px;">
  <div class="panel">
    <h2>Вход</h2>
    <?php if ($errors): ?><div class="flash err"><?= h(implode(" ", $errors)) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <div style="display:grid; gap:10px; max-width:520px;">
        <input type="text" name="username" placeholder="Потребителско име" value="<?= h($username) ?>" required>
        <input type="password" name="password" placeholder="Парола" required>
        <button class="btn primary" type="submit">Вход</button>
      </div>
    </form>
    <p class="muted">Нямаш акаунт? <a href="register.php">Регистрация</a></p>
    <p class="muted">Демо (след setup_database.php): <b>demo_user</b> / <b>password123</b></p>
  </div>
</div>

<?php require_once __DIR__ . '/../app/views/footer.php'; ?>
