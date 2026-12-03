<?php
require '../config.php';
require_role('user');
$uid = me()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $alat_id = (int)($_POST['alat_id'] ?? 0);
    $jumlah  = (int)($_POST['jumlah'] ?? 0);
    $pinjam  = $_POST['tgl_pinjam'] ?? '';
    $batas   = $_POST['batas_kembali'] ?? '';
    $lokasi_id = (int)($_POST['lokasi_id'] ?? 0);

    try {
        if (!$alat_id || $jumlah < 1 || !$pinjam || !$batas) throw new Exception('Semua kolom wajib diisi.');
        $dp = DateTime::createFromFormat('Y-m-d\TH:i', $pinjam);
        $db = DateTime::createFromFormat('Y-m-d\TH:i', $batas);
        if (!$dp || !$db) throw new Exception('Format tanggal dan jam tidak valid.');
        if ($db <= $dp) throw new Exception('Batas kembali harus setelah waktu pinjam.');
        if ($db <= new DateTime()) throw new Exception('Batas kembali harus di masa depan.');
        $pinjam = $dp->format('Y-m-d H:i:00'); $batas = $db->format('Y-m-d H:i:00');

        if ((int)$pdo->query("SELECT COUNT(*) FROM lokasi")->fetchColumn() > 0) {
            $c = $pdo->prepare("SELECT id FROM lokasi WHERE id=?"); $c->execute([$lokasi_id]);
            if (!$c->fetchColumn()) throw new Exception('Pilih tempat pemakaian alat.');
        } else { $lokasi_id = null; }

        $pdo->beginTransaction();
        $s = $pdo->prepare("SELECT stok_tersedia FROM alat WHERE id=? FOR UPDATE");
        $s->execute([$alat_id]);
        $stok = $s->fetchColumn();
        if ($stok === false) throw new Exception('Alat tidak ditemukan.');
        if ($jumlah > $stok) throw new Exception("Stok tidak cukup (tersedia: $stok).");

        $pdo->prepare("INSERT INTO peminjaman (user_id,alat_id,lokasi_id,jumlah,tgl_pinjam,batas_kembali) VALUES (?,?,?,?,?,?)")
            ->execute([$uid,$alat_id,$lokasi_id,$jumlah,$pinjam,$batas]);
        $pdo->prepare("UPDATE alat SET stok_tersedia = stok_tersedia - ? WHERE id=?")->execute([$jumlah,$alat_id]);
        $pdo->commit();
        flash('Peminjaman berhasil. Ambil alat di laboratorium dan kembalikan sebelum batas waktu.');
        go('user/index.php');
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($ex->getMessage(), 'err');
        go('user/pinjam.php');
    }
}

$judul = 'Pinjam alat';
$sub = 'Pilih alat, jumlah, dan batas waktu. Waktu pinjam dicatat sampai jam dan menit.';
require '../header.php';
$alat = $pdo->query("SELECT a.*, l.nama AS lokasi FROM alat a LEFT JOIN lokasi l ON l.id=a.lokasi_id WHERE a.stok_tersedia > 0 ORDER BY a.nama")->fetchAll();
$pilih = (int)($_GET['alat'] ?? 0);
$daftarLokasi = $pdo->query("SELECT id, nama FROM lokasi ORDER BY nama")->fetchAll();
?>
<div class="split">
  <section class="panel">
    <h2>Formulir peminjaman</h2>
    <p class="sub">Peminjam: <b><?= e(me()['nama']) ?></b><?= me()['nim'] ? ' (' . e(me()['nim']) . ')' : '' ?></p>
    <form method="post" id="form-pinjam" novalidate data-ts="<?= time() * 1000 ?>">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

      <label>Alat
        <select name="alat_id" id="alat_id" required>
          <option value="">Pilih alat</option>
          <?php foreach ($alat as $a): ?>
            <option value="<?= $a['id'] ?>" data-stok="<?= $a['stok_tersedia'] ?>"
                    data-nama="<?= e($a['nama']) ?>" data-foto="<?= $a['foto'] ? e(BASE . $a['foto']) : '' ?>"
                    <?= $pilih==$a['id']?'selected':'' ?>>
              <?= e($a['nama']) ?><?= $a['brand'] ? ' - ' . e($a['brand']) : '' ?><?= $a['lokasi'] ? ' @ ' . e($a['lokasi']) : '' ?> (tersedia <?= $a['stok_tersedia'] ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <?php if ($daftarLokasi): ?>
      <label>Tempat pemakaian
        <select name="lokasi_id" id="lokasi_id" required>
          <option value="">Pilih tempat (mis. GKT, Lab Basis Data)</option>
          <?php foreach ($daftarLokasi as $l): ?>
            <option value="<?= (int)$l['id'] ?>"><?= e($l['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php endif; ?>

      <label>Jumlah <input type="number" name="jumlah" id="jumlah" min="1" value="1" required></label>

      <div class="grid2">
        <label>Waktu pinjam <input type="datetime-local" step="60" name="tgl_pinjam" id="tgl_pinjam" required></label>
        <label>Batas kembali <input type="datetime-local" step="60" name="batas_kembali" id="batas_kembali" required></label>
      </div>
      <div class="chips">
        <span>Atur cepat dari waktu pinjam:</span>
        <button type="button" class="chip-btn" data-add-hours="3">3 jam</button>
        <button type="button" class="chip-btn" data-add-hours="24">1 hari</button>
        <button type="button" class="chip-btn" data-add-hours="72">3 hari</button>
        <button type="button" class="chip-btn" data-add-hours="168">7 hari</button>
        <button type="button" class="chip-btn" id="auto-reset">Ikuti jam sekarang</button>
      </div>
      <p class="hint" id="auto-info"></p>

      <p id="pesan" class="hint"></p>
      <button class="btn">Ajukan peminjaman</button>
    </form>
  </section>

  <aside class="panel" id="alat-preview">
    <div class="pv-media"><div class="thumb big noimg"><?= ico('box') ?></div></div>
    <div class="pv-nama">Belum ada alat dipilih</div>
    <p class="sub pv-stok"></p>
  </aside>
</div>
<template id="pv-empty"><div class="thumb big noimg"><?= ico('box') ?></div></template>
<?php require '../footer.php'; ?>
