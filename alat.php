<?php
require '../config.php';
require_role('admin');

// Mengembalikan id tempat jika valid, selain itu null (alat tanpa tempat).
function lokasi_valid($pdo, $v) {
    $v = (int)$v;
    if (!$v) return null;
    $s = $pdo->prepare("SELECT id FROM lokasi WHERE id=?"); $s->execute([$v]);
    return $s->fetchColumn() ? $v : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? 'tambah';
    try {
        if ($aksi === 'tambah') {
            $kode = trim($_POST['kode'] ?? ''); $nama = trim($_POST['nama'] ?? ''); $brand = trim($_POST['brand'] ?? ''); $stok = (int)($_POST['stok'] ?? 0);
            $lokasi = lokasi_valid($pdo, $_POST['lokasi_id'] ?? 0);
            if ($kode === '' || $nama === '' || $stok < 1) throw new Exception('Lengkapi kode, nama, dan stok (min 1).');
            $foto = save_upload('foto', 'alat');
            try {
                $pdo->prepare("INSERT INTO alat (kode,nama,brand,lokasi_id,stok_total,stok_tersedia,foto) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$kode,$nama,$brand !== '' ? $brand : null,$lokasi,$stok,$stok,$foto]);
            } catch (PDOException $ex) { delete_upload($foto); throw new Exception('Kode alat sudah dipakai.'); }
            flash('Alat ditambahkan.');
        } elseif ($aksi === 'foto') {
            $id = (int)($_POST['id'] ?? 0);
            $foto = save_upload('foto', 'alat');
            if (!$foto) throw new Exception('Pilih file foto terlebih dahulu.');
            $old = $pdo->prepare("SELECT foto FROM alat WHERE id=?"); $old->execute([$id]);
            $pdo->prepare("UPDATE alat SET foto=? WHERE id=?")->execute([$foto, $id]);
            delete_upload($old->fetchColumn());
            flash('Foto alat diperbarui.');
        } elseif ($aksi === 'edit') {
            $id = (int)($_POST['id'] ?? 0);
            $kode = trim($_POST['kode'] ?? ''); $nama = trim($_POST['nama'] ?? ''); $brand = trim($_POST['brand'] ?? ''); $stok = (int)($_POST['stok'] ?? 0);
            $lokasi = lokasi_valid($pdo, $_POST['lokasi_id'] ?? 0);
            if ($kode === '' || $nama === '' || $stok < 1) throw new Exception('Lengkapi kode, nama, dan stok (min 1).');
            $foto = save_upload('foto', 'alat');
            try {
                $pdo->beginTransaction();
                $s = $pdo->prepare("SELECT stok_total, stok_tersedia, foto FROM alat WHERE id=? FOR UPDATE");
                $s->execute([$id]);
                $a = $s->fetch();
                if (!$a) throw new Exception('Alat tidak ditemukan.');
                $dipakai = $a['stok_total'] - $a['stok_tersedia']; // unit yang sedang dipinjam
                if ($stok < $dipakai) throw new Exception("Stok tidak boleh kurang dari jumlah yang sedang dipinjam ($dipakai).");
                $pdo->prepare("UPDATE alat SET kode=?, nama=?, brand=?, lokasi_id=?, stok_total=?, stok_tersedia=?, foto=COALESCE(?, foto) WHERE id=?")
                    ->execute([$kode, $nama, $brand !== '' ? $brand : null, $lokasi, $stok, $stok - $dipakai, $foto, $id]);
                $pdo->commit();
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                delete_upload($foto);
                throw new Exception('Kode alat sudah dipakai.');
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                delete_upload($foto);
                throw $ex;
            }
            if ($foto) delete_upload($a['foto']);
            flash('Data alat diperbarui.');
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            $c = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE alat_id=?"); $c->execute([$id]);
            if ($c->fetchColumn() > 0) throw new Exception('Alat tidak bisa dihapus karena sudah punya riwayat peminjaman. Hapus dulu data peminjamannya di halaman Rekap.');
            $f = $pdo->prepare("SELECT foto FROM alat WHERE id=?"); $f->execute([$id]);
            $foto = $f->fetchColumn();
            $pdo->prepare("DELETE FROM alat WHERE id=?")->execute([$id]);
            delete_upload($foto);
            flash('Alat dihapus.');

        }
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($ex->getMessage(), 'err');
    }
    go('admin/alat.php');
}
$judul = 'Data alat';
$sub = 'Tambah, ubah, atau hapus alat, pilih tempat penyimpanannya (daftar tempat dikelola di menu Tempat), dan atur foto katalog.';
require '../header.php';
$alat = $pdo->query("SELECT a.*, l.nama AS lokasi FROM alat a LEFT JOIN lokasi l ON l.id=a.lokasi_id ORDER BY a.kode")->fetchAll();
$lokasi = $pdo->query("SELECT l.*, (SELECT COUNT(*) FROM alat a WHERE a.lokasi_id=l.id) AS jml FROM lokasi l ORDER BY l.nama")->fetchAll();
$opsi = '<option value="">- Tanpa tempat -</option>';
foreach ($lokasi as $l) $opsi .= '<option value="' . (int)$l['id'] . '">' . e($l['nama']) . '</option>';
?>
<div class="grid-main">
  <section class="panel">
    <h2>Daftar alat</h2>
    <p class="sub"><?= count($alat) ?> jenis alat terdaftar.</p>
    <div class="table-wrap"><table>
      <thead><tr><th>Foto</th><th>Kode</th><th>Nama</th><th>Brand</th><th>Tempat</th><th>Total</th><th>Tersedia</th><th>Ganti foto</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($alat as $a): ?>
        <tr>
          <td><?= img($a['foto'], $a['nama'], 'thumb') ?></td>
          <td><?= e($a['kode']) ?></td><td><b><?= e($a['nama']) ?></b></td>
          <td><?= e($a['brand'] ?: '-') ?></td>
          <td><?= e($a['lokasi'] ?: '-') ?></td>
          <td><?= $a['stok_total'] ?></td>
          <td><span class="badge <?= $a['stok_tersedia']>0?'ok':'bad' ?>"><?= $a['stok_tersedia'] ?></span></td>
          <td>
            <form method="post" enctype="multipart/form-data" class="inline-form">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="aksi" value="foto">
              <input type="hidden" name="id" value="<?= $a['id'] ?>">
              <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required data-maxmb="3">
              <button class="btn small ghost">Unggah</button>
            </form>
          </td>
          <td>
            <div class="actions">
              <button type="button" class="btn small ghost" data-open="dlg-edit-alat"
                data-title="Edit alat"
                data-values="<?= e(json_encode(['id'=>$a['id'],'kode'=>$a['kode'],'nama'=>$a['nama'],'brand'=>$a['brand'],'lokasi_id'=>(string)($a['lokasi_id'] ?? ''),'stok'=>$a['stok_total']])) ?>">Edit</button>
              <form method="post" data-confirm="Hapus alat '<?= e($a['nama']) ?>'? Tindakan ini tidak bisa dibatalkan.">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                <button class="btn small danger">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

  <section class="panel">
    <h2>Tambah alat</h2>
    <p class="sub">Stok awal dihitung tersedia semua.</p>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="aksi" value="tambah">
      <label>Kode <input type="text" name="kode" placeholder="ALT-006" required></label>
      <label>Nama alat <input type="text" name="nama" required></label>
      <label>Brand (opsional) <input type="text" name="brand" placeholder="Mis. Fluke, Tektronix"></label>
      <label>Tempat penyimpanan <select name="lokasi_id"><?= $opsi ?></select></label>
      <label>Jumlah stok <input type="number" name="stok" min="1" value="1" required></label>
      <label>Foto alat (opsional)
        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-preview="#prev-alat" data-maxmb="3">
      </label>
      <div id="prev-alat" class="preview"></div>
      <button class="btn">Tambah alat</button>
    </form>
  </section>
</div>

<dialog id="dlg-edit-alat" class="modal">
  <form method="post" enctype="multipart/form-data">
    <h2>Edit alat</h2>
    <p class="sub">Stok tersedia menyesuaikan otomatis. Stok total tidak boleh kurang dari jumlah yang sedang dipinjam.</p>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="aksi" value="edit">
    <input type="hidden" name="id">
    <label>Kode <input type="text" name="kode" required></label>
    <label>Nama alat <input type="text" name="nama" required></label>
    <label>Brand <input type="text" name="brand"></label>
    <label>Tempat penyimpanan <select name="lokasi_id"><?= $opsi ?></select></label>
    <label>Jumlah stok total <input type="number" name="stok" min="1" required></label>
    <label>Ganti foto (opsional)
      <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-maxmb="3">
    </label>
    <div class="modal-actions">
      <button type="button" class="btn ghost" data-close>Batal</button>
      <button class="btn">Simpan perubahan</button>
    </div>
  </form>
</dialog>
<?php require '../footer.php'; ?>
