<?php
define('PUBLIC_PAGE', true);
require __DIR__ . '/includes/init.php';
if (!empty($_SESSION['user'])) { redirect('index.php'); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = row('SELECT * FROM users WHERE username=?', [post('username')]);
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'nama' => $u['nama'], 'username' => $u['username']];
        redirect('index.php');
    }
    $err = 'Username atau password salah.';
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk - <?= e(APP_NAME) ?></title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="login"><div class="card">
<h1 style="font-size:22px"><?= e(APP_NAME) ?></h1>
<?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="form"><?= csrf_field() ?>
<label>Username</label><input name="username" required autofocus>
<label>Password</label><input type="password" name="password" required>
<div class="actions"><button class="btn" style="width:100%">Masuk</button></div>
</form>
<p class="muted" style="font-size:13px;margin-bottom:0">Default: admin / admin123</p>
</div></div></body></html>
