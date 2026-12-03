<?php
require 'config.php';
if (me()) go('index.php');

$err = '';
$v = ['nama'=>'','nim'=>'','username'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v['nama'] = trim($_POST['nama'] ?? '');
    $v['nim'] = trim($_POST['nim'] ?? '');
    $v['username'] = trim($_POST['username'] ?? '');
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';

    if (in_array('', $v, true) || $pw === '') $err = 'Semua kolom wajib diisi.';
    elseif (strlen($pw) < 6) $err = 'Password minimal 6 karakter.';
    elseif ($pw !== $pw2) $err = 'Konfirmasi password tidak sama.';
    else {
        try {
            $pdo->prepare("INSERT INTO users (nama,nim,username,password,role) VALUES (?,?,?,?, 'user')")
                ->execute([$v['nama'],$v['nim'],$v['username'],password_hash($pw, PASSWORD_DEFAULT)]);
            flash('Pendaftaran berhasil, silakan masuk.');
            go('login.php');
        } catch (PDOException $ex) { $err = 'Username sudah dipakai.'; }
    }
}
$title = 'Daftar';
require 'auth_top.php';
?>
<h2>Daftar akun</h2>
<p class="lead">Buat akun pengguna untuk meminjam alat.</p>
<?php if ($err) echo alert('err', e($err)); ?>
<form method="post" id="form-register">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <label>Nama Lengkap <input type="text" name="nama" value="<?= e($v['nama']) ?>" required></label>
  <label>NIM <input type="text" name="nim" value="<?= e($v['nim']) ?>" required></label>
  <label>Username <input type="text" name="username" value="<?= e($v['username']) ?>" required></label>
  <label>Password <input type="password" name="password" required></label>
  <label>Ulangi Password <input type="password" name="password2" required></label>
  <p id="pesan" class="hint"></p>
  <button class="btn block">Daftar</button>
</form>
<p class="alt">Sudah punya akun? <a href="login.php">Masuk</a></p>
<?php require 'auth_bottom.php'; ?>
