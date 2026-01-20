<?php
require_once __DIR__ . '/../app/core/bootstrap.php';
require_once __DIR__ . '/../app/core/db.php';

$page_title = "Регистрация";
$errors = [];
$username = $email = '';

if (is_post()) {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');

    if (strlen($username) < 3) $errors[] = "Потребителското име трябва да е поне 3 символа.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Невалиден email.";
    if (strlen($pass) < 6) $errors[] = "Паролата трябва да е поне 6 символа.";
    if ($pass !== $pass2) $errors[] = "Паролите не съвпадат.";

    if (!$errors) {
        try {
            $st = db()->prepare("INSERT INTO users (username,email,pass_hash,display_name,created_at) VALUES (?,?,?,?,?)");
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $st->execute([$username, $email, $hash, $username, now_sql()]);
            flash_set('ok', 'Регистрацията е успешна. Влез в профила си.');
            redirect('/login.php');
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if (str_contains($msg, 'Duplicate')) $errors[] = "Потребител или email вече съществува.";
            else $errors[] = "Грешка: " . $msg;
        }
    }
}

require_once __DIR__ . '/../app/views/header.php';
?>

<div class="card" style="margin-top:12px;">
  <div class="panel">
    <h2>Регистрация</h2>
    <?php if ($errors): ?><div class="flash err"><?= h(implode(" ", $errors)) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <div style="display:grid; gap:10px; max-width:520px;">
        <input type="text" name="username" placeholder="Потребителско име" value="<?= h($username) ?>" required>
        <input type="email" name="email" placeholder="Email" value="<?= h($email) ?>" required>
        <input type="password" name="password" placeholder="Парола (мин. 6)" required>
        <input type="password" name="password2" placeholder="Повтори парола" required>
        <button class="btn primary" type="submit">Създай акаунт</button>
      </div>
    </form>
    <p class="muted">Имаш акаунт? <a href="login.php">Вход</a></p>
  </div>
</div>

<?php require_once __DIR__ . '/../app/views/footer.php'; ?>
