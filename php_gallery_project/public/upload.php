<?php
require_once __DIR__ . '/../app/core/bootstrap.php';
require_once __DIR__ . '/../app/core/db.php';

require_login();
$page_title = "Качи снимка";
$me = current_user();
$errors = [];

if (is_post()) {
    csrf_check();

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $is_public = (int)($_POST['is_public'] ?? 1) ? 1 : 0;

    if ($title === '' || strlen($title) < 2) $errors[] = "Заглавието трябва да е поне 2 символа.";
    if (empty($_FILES['photo']) || ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) $errors[] = "Моля избери файл за качване.";

    if (!$errors) {
        $tmp = $_FILES['photo']['tmp_name'];
        $orig = $_FILES['photo']['name'] ?? 'file';
        $size = (int)($_FILES['photo']['size'] ?? 0);

        if ($size > 8 * 1024 * 1024) $errors[] = "Файлът е твърде голям (макс 8MB).";

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp) ?: '';
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($mime, $allowed, true)) $errors[] = "Позволени са JPG/PNG/GIF/WEBP.";

        if (!$errors) {
            $ext = match($mime) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
                default => 'bin'
            };
            $name = bin2hex(random_bytes(16)) . "." . $ext;
            $upload_dir = ensure_upload_dir();
            $dest = $upload_dir . DIRECTORY_SEPARATOR . $name;

            if (!move_uploaded_file($tmp, $dest)) {
                $errors[] = "Неуспешно качване.";
            } else {
                $st = db()->prepare("INSERT INTO photos (user_id,title,description,original_name,file_name,mime_type,is_public,created_at) VALUES (?,?,?,?,?,?,?,?)");
                $st->execute([(int)$me['id'], $title, $description, $orig, $name, $mime, $is_public, now_sql()]);
                flash_set('ok', 'Снимката е качена успешно.');
                redirect('/index.php?mine=1');
            }
        }
    }
}

require_once __DIR__ . '/../app/views/header.php';
?>

<div class="card" style="margin-top:12px;">
  <div class="panel">
    <h2>Качване</h2>
    <?php if ($errors): ?><div class="flash err"><?= h(implode(" ", $errors)) ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" style="max-width:720px;">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <div style="display:grid; gap:10px;">
        <input type="text" name="title" placeholder="Заглавие" value="<?= h($_POST['title'] ?? '') ?>" required>
        <textarea name="description" placeholder="Описание (по желание)"><?= h($_POST['description'] ?? '') ?></textarea>

        <label class="muted">Видимост</label>
        <select name="is_public">
          <option value="1" <?= (($_POST['is_public'] ?? '1')==='1') ? 'selected' : '' ?>>Публична</option>
          <option value="0" <?= (($_POST['is_public'] ?? '')==='0') ? 'selected' : '' ?>>Лична (само аз)</option>
        </select>

        <input type="file" name="photo" accept="image/*" required>
        <button class="btn primary" type="submit">Качи</button>
      </div>
    </form>

    <p class="muted" style="margin-top:10px;">Ако получиш грешка за права, дай write права на папка <code>uploads/</code>.</p>
  </div>
</div>

<?php require_once __DIR__ . '/../app/views/footer.php'; ?>
