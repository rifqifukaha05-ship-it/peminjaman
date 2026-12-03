<?php
require 'config.php';
if (me()) go('index.php');

// Buat akun admin default jika belum ada
if (!$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()) {
    $pdo->prepare("INSERT INTO users (nama,username,password,role) VALUES ('Administrator','admin',?,'admin')")
        ->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $s->execute([trim($_POST['username'] ?? '')]);
    $row = $s->fetch();
    if ($row && password_verify($_POST['password'] ?? '', $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>$row['id'],'nama'=>$row['nama'],'nim'=>$row['nim'],'role'=>$row['role']];
        go('index.php');
    }
    $err = 'Username atau password salah.';
}
$title = 'Masuk';
require 'auth_top.php';
?>
<h2>Masuk</h2>
<p class="lead">Gunakan akun admin atau akun pengguna kamu.</p>
<?php if ($err) echo alert('err', e($err)); ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <label>Username <input type="text" name="username" required autofocus></label>
  <label>Password <input type="password" name="password" required></label>
  <button class="btn block">Masuk</button>
</form>
<p class="alt">Belum punya akun? <a href="register.php">Daftar sebagai pengguna</a></p>
<?php require 'auth_bottom.php'; ?>
