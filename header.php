<?php
require_once __DIR__ . '/config.php';
$u = me();
$role = $u['role'] ?? 'user';
$page = $navAktif ?? basename($_SERVER['PHP_SELF']);
$f = flash();
$judul = $judul ?? 'Peminjaman';
$sub = $sub ?? '';

$menu = $role === 'admin'
  ? [['admin/index.php', 'Rekap peminjaman', 'list'], ['admin/alat.php', 'Data alat', 'box'], ['admin/tempat.php', 'Tempat', 'pin']]
  : [['user/index.php', 'Beranda', 'home'], ['user/pinjam.php', 'Pinjam alat', 'plus']];
$inisial = mb_strtoupper(mb_substr($u['nama'] ?? '?', 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> - Peminjaman</title>
  <link rel="icon" type="image/png" href="<?= BASE ?>assets/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE ?>assets/style.css?v=<?= filemtime(__DIR__ . "/assets/style.css") ?>">
</head>
<body class="role-<?= e($role) ?>">
<div class="shell">
  <aside class="side">
    <a class="brand" href="<?= BASE ?>index.php"><?= logo_img() ?><?= brand_text() ?></a>
    <span class="rolepill"><?= $role === 'admin' ? 'Admin laboratorium' : 'Pengguna' ?></span>
    <nav>
      <?php foreach ($menu as [$path, $label, $icon]): ?>
        <a href="<?= BASE . $path ?>" class="<?= basename($path) == $page ? 'on' : '' ?>"><?= ico($icon) ?><span><?= $label ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="me">
      <span class="avatar"><?= e($inisial) ?></span>
      <div><b><?= e($u['nama'] ?? '') ?></b><small><?= $role === 'admin' ? 'Administrator' : e($u['nim'] ?: 'Pengguna') ?></small></div>
      <a class="out" href="<?= BASE ?>logout.php" title="Keluar" aria-label="Keluar"><?= ico('out') ?></a>
    </div>
  </aside>

  <main>
    <div class="pagehead">
      <div>
        <h1><?= e($judul) ?></h1>
        <?php if ($sub): ?><p><?= e($sub) ?></p><?php endif; ?>
      </div>
      <div class="live" data-live data-ts="<?= time() * 1000 ?>"><?= date('d/m/Y H:i') ?> WIB</div>
    </div>
    <?php if ($f) echo alert($f[1], e($f[0])); ?>
