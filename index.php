<?php
require '../config.php';
require_role('user');
$judul = 'Halo, ' . me()['nama'];
$sub = 'Pantau batas waktu pinjamanmu, lalu pilih alat yang ingin dipakai.';
require '../header.php';
$uid = me()['id'];

$s = $pdo->prepare("SELECT
    COALESCE(SUM(status='dipinjam'),0) AS aktif,
    COALESCE(SUM(status='diajukan'),0) AS menunggu,
    COALESCE(SUM(status='dipinjam' AND batas_kembali < NOW()),0) AS telat,
    COALESCE(SUM(status='dipinjam' AND batas_kembali BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)),0) AS segera
    FROM peminjaman WHERE user_id=?");
$s->execute([$uid]);
$st = $s->fetch();

$tempat = (int)($_GET['tempat'] ?? 0);
$sqlKat = "SELECT a.*, l.nama AS lokasi FROM alat a LEFT JOIN lokasi l ON l.id=a.lokasi_id" . ($tempat ? " WHERE a.lokasi_id=?" : "") . " ORDER BY a.nama";
$k = $pdo->prepare($sqlKat); $k->execute($tempat ? [$tempat] : []);
$katalog = $k->fetchAll();
$daftarTempat = $pdo->query("SELECT l.id, l.nama FROM lokasi l WHERE EXISTS (SELECT 1 FROM alat a WHERE a.lokasi_id=l.id) ORDER BY l.nama")->fetchAll();

$s = $pdo->prepare("SELECT p.*, a.nama AS alat, a.kode, a.foto AS foto_alat, lp.nama AS tempat_pakai
        FROM peminjaman p JOIN alat a ON a.id=p.alat_id
        LEFT JOIN lokasi lp ON lp.id=p.lokasi_id
        WHERE p.user_id=? ORDER BY p.batas_kembali ASC, p.id DESC");
$s->execute([$uid]);
$aktif = []; $hist = [];
foreach ($s->fetchAll() as $r) { if ($r['status'] === 'dipinjam') $aktif[] = $r; else $hist[] = $r; }
?>
<section class="readout">
  <?= cell('Sedang kupinjam', $st['aktif'], 'info') ?>
  <?= cell('Jatuh tempo ≤ 24 jam', $st['segera'], 'warn') ?>
  <?= cell('Terlambat', $st['telat'], 'bad') ?>
  <?= cell('Menunggu verifikasi', $st['menunggu'], 'violet') ?>
</section>

<?php
if ($st['telat'] > 0)  echo alert('err',  '<b>' . (int)$st['telat'] . ' peminjaman</b> sudah melewati batas. Segera kembalikan dan kirim foto bukti.');
if ($st['segera'] > 0) echo alert('warn', '<b>' . (int)$st['segera'] . ' peminjaman</b> jatuh tempo dalam 24 jam ke depan.');
?>

<h2 class="sect">Pinjaman aktif</h2>
<?php if ($aktif): ?>
<div class="loans">
  <?php foreach ($aktif as $r):
    $sisa = strtotime($r['batas_kembali']) - time();
    $tone = $sisa < 0 ? 'bad' : ($sisa < 86400 ? 'warn' : '');
  ?>
  <article class="loan <?= $tone ?>">
    <?= img($r['foto_alat'], $r['alat']) ?>
    <div>
      <h3><?= e($r['alat']) ?> <small>× <?= (int)$r['jumlah'] ?></small></h3>
      <?php if ($r['tempat_pakai']): ?><small>Tempat: <?= e($r['tempat_pakai']) ?></small><?php endif; ?>
      <div class="left <?= $tone ?>"><?= $sisa < 0 ? 'Terlambat ' : 'Sisa ' ?><?= durasi($sisa) ?></div>
      <?= timebar($r) ?>
    </div>
    <div class="foot">
      <span class="when">Batas <?= waktu($r['batas_kembali']) ?></span>
      <a class="btn small" href="kembali.php?id=<?= (int)$r['id'] ?>"><?= ico('camera') ?>Kembalikan + foto</a>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php else: ?>
  <div class="emptybox">Kamu belum meminjam alat. Pilih alat di bawah untuk mulai.</div>
<?php endif; ?>

<section class="panel" id="katalog">
  <h2>Pilih alat</h2>
  <p class="sub">Klik foto untuk memperbesar.</p>
  <?php if ($daftarTempat): ?>
    <div class="seg" style="margin-bottom:14px">
      <a href="index.php#katalog" class="<?= !$tempat ? 'on' : '' ?>">Semua tempat</a>
      <?php foreach ($daftarTempat as $t): ?>
        <a href="index.php?tempat=<?= (int)$t['id'] ?>#katalog" class="<?= $tempat == $t['id'] ? 'on' : '' ?>"><?= e($t['nama']) ?></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <div class="alat-grid">
    <?php foreach ($katalog as $a): $ada = $a['stok_tersedia'] > 0; ?>
      <div class="alat-card <?= $ada ? '' : 'habis' ?>">
        <div class="alat-media">
          <?= img($a['foto'], $a['nama'], 'thumb big') ?>
          <span class="chip <?= $ada ? 'ok' : 'bad' ?>"><?= $ada ? 'Tersedia ' . $a['stok_tersedia'] . ' dari ' . $a['stok_total'] : 'Stok habis' ?></span>
        </div>
        <div class="alat-nama"><?= e($a['nama']) ?><?php if ($a['brand']): ?> <small><?= e($a['brand']) ?></small><?php endif; ?></div>
        <small><?= e($a['kode']) ?><?= $a['lokasi'] ? ' · ' . e($a['lokasi']) : '' ?></small>
        <?php if ($ada): ?>
          <a class="btn small" href="pinjam.php?alat=<?= (int)$a['id'] ?>">Pinjam</a>
        <?php else: ?>
          <span class="btn small disabled">Habis</span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (!$katalog): ?><div class="emptybox">Belum ada alat di tempat ini.</div><?php endif; ?>
  </div>
</section>

<section class="panel">
  <h2>Riwayat</h2>
  <p class="sub">Pengembalian yang sudah dikirim dan selesai.</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Alat</th><th>Jml</th><th>Waktu pinjam</th><th>Batas kembali</th><th>Status</th><th>Pengembalian</th></tr></thead>
    <tbody>
    <?php foreach ($hist as $r): ?>
      <tr>
        <td><div class="cellalat"><?= img($r['foto_alat'], $r['alat']) ?><div><?= e($r['alat']) ?><br><small><?= e($r['kode']) ?><?= $r['tempat_pakai'] ? ' · ' . e($r['tempat_pakai']) : '' ?></small></div></div></td>
        <td><?= (int)$r['jumlah'] ?></td>
        <td><?= waktu($r['tgl_pinjam']) ?></td>
        <td><?= waktu($r['batas_kembali']) ?></td>
        <td><?= status_badge($r) ?></td>
        <td><?= info_kembali($r) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$hist): ?><tr><td colspan="6" class="empty">Belum ada riwayat pengembalian.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php require '../footer.php'; ?>
