<?php
require '../config.php';
require_role('user');
$uid = me()['id'];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$s = $pdo->prepare("SELECT p.*, a.nama AS alat, a.kode, a.foto AS foto_alat
                    FROM peminjaman p JOIN alat a ON a.id=p.alat_id
                    WHERE p.id=? AND p.user_id=? AND p.status='dipinjam'");
$s->execute([$id, $uid]);
$p = $s->fetch();
if (!$p) { flash('Peminjaman tidak ditemukan atau sudah diproses.', 'err'); go('user/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $foto = null;
    try {
        $foto = save_upload('foto', 'kembali');
        if (!$foto) throw new Exception('Foto bukti pengembalian wajib diunggah.');
        $cat = mb_substr(trim($_POST['catatan'] ?? ''), 0, 250);

        $u = $pdo->prepare("UPDATE peminjaman SET status='diajukan', tgl_kembali=NOW(), foto_kembali=?, catatan_kembali=?
                            WHERE id=? AND user_id=? AND status='dipinjam'");
        $u->execute([$foto, $cat !== '' ? $cat : null, $id, $uid]);
        if (!$u->rowCount()) throw new Exception('Peminjaman sudah diproses.');
        flash('Foto bukti terkirim. Menunggu verifikasi admin laboratorium.');
        go('user/index.php');
    } catch (Exception $ex) {
        if ($foto) delete_upload($foto);
        flash($ex->getMessage(), 'err');
        go('user/kembali.php?id=' . $id);
    }
}
$judul = 'Kembalikan alat';
$sub = 'Kirim foto bukti. Stok bertambah setelah admin memverifikasi.';
$navAktif = 'index.php';
require '../header.php';
?>
<section class="panel narrow">
  <div class="cellalat boxed">
    <?= img($p['foto_alat'], $p['alat']) ?>
    <div><b><?= e($p['alat']) ?></b> × <?= (int)$p['jumlah'] ?><br>
      <small>Dipinjam <?= waktu($p['tgl_pinjam']) ?><br>Batas kembali <b><?= waktu($p['batas_kembali']) ?></b></small></div>
  </div>

  <p class="notice">Waktu pengembalian dicatat otomatis saat dikirim. Sekarang
    <b id="jam-sekarang" data-ts="<?= time() * 1000 ?>"><?= date('d/m/Y H:i:s') ?></b> WIB.
    <?php if (strtotime($p['batas_kembali']) < time()): ?>
      <br><span class="late">Terlambat <?= durasi(time() - strtotime($p['batas_kembali'])) ?></span>
    <?php else: ?>
      <br>Sisa waktu <?= durasi(strtotime($p['batas_kembali']) - time()) ?>.
    <?php endif; ?>
  </p>

  <form method="post" enctype="multipart/form-data" id="form-kembali-foto">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="id" value="<?= $id ?>">

    <label>Foto bukti pengembalian
      <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required data-preview="#prev-kembali" data-maxmb="3">
    </label>
    <p class="help">Foto alat yang dikembalikan, boleh bersama foto kelas atau ruang lab. JPG, PNG, atau WEBP, maksimal 3 MB.</p>
    <div id="prev-kembali" class="preview"></div>

    <label>Catatan (opsional)
      <textarea name="catatan" rows="2" maxlength="250" placeholder="Mis. kondisi alat baik, diserahkan ke petugas"></textarea>
    </label>

    <div class="actions">
      <button class="btn">Kirim pengembalian</button>
      <a class="btn ghost" href="index.php">Batal</a>
    </div>
  </form>
</section>
<?php require '../footer.php'; ?>
