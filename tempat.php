<?php
require '../config.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? 'tambah';
    try {
        if ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            $u = $pdo->prepare("UPDATE alat SET lokasi_id=NULL WHERE lokasi_id=?"); $u->execute([$id]);
            $pdo->prepare("UPDATE peminjaman SET lokasi_id=NULL WHERE lokasi_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM lokasi WHERE id=?")->execute([$id]);
            $pdo->commit();
            flash('Tempat dihapus.' . ($u->rowCount() ? ' ' . $u->rowCount() . ' alat kini tanpa tempat.' : ''));
        } else {
            $nama = trim($_POST['nama'] ?? '');
            if ($nama === '' || mb_strlen($nama) > 100) throw new Exception('Nama tempat wajib diisi (maks 100 karakter).');
            try {
                if ($aksi === 'edit') {
                    $pdo->prepare("UPDATE lokasi SET nama=? WHERE id=?")->execute([$nama, (int)($_POST['id'] ?? 0)]);
                    flash('Tempat diperbarui.');
                } else {
                    $pdo->prepare("INSERT INTO lokasi (nama) VALUES (?)")->execute([$nama]);
                    flash('Tempat ditambahkan.');
                }
            } catch (PDOException $ex) { throw new Exception('Nama tempat sudah ada.'); }
        }
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($ex->getMessage(), 'err');
    }
    go('admin/tempat.php');
}

$judul = 'Tempat';
$sub = 'Kategori tempat seperti GKT atau Lab Basis Data. Pengguna memilihnya sebagai tempat pemakaian saat meminjam.';
require '../header.php';
$lokasi = $pdo->query("SELECT l.*,
    (SELECT COUNT(*) FROM alat a WHERE a.lokasi_id = l.id) AS jml_alat,
    (SELECT COUNT(*) FROM peminjaman p WHERE p.lokasi_id = l.id) AS jml_pinjam
    FROM lokasi l ORDER BY l.nama")->fetchAll();
?>
<div class="grid-main">
  <section class="panel">
    <h2>Daftar tempat</h2>
    <p class="sub"><?= count($lokasi) ?> tempat terdaftar.</p>
    <div class="table-wrap"><table>
      <thead><tr><th>Tempat</th><th>Alat disimpan di sini</th><th>Dipakai peminjaman</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($lokasi as $l): ?>
        <tr>
          <td><b><?= e($l['nama']) ?></b></td>
          <td><?= (int)$l['jml_alat'] ?></td>
          <td><?= (int)$l['jml_pinjam'] ?></td>
          <td>
            <div class="actions">
              <button type="button" class="btn small ghost" data-open="dlg-edit-tempat"
                data-values="<?= e(json_encode(['id'=>$l['id'],'nama'=>$l['nama']])) ?>">Edit</button>
              <form method="post" data-confirm="Hapus tempat '<?= e($l['nama']) ?>'? Alat dan data peminjaman tidak ikut terhapus, hanya menjadi tanpa tempat.">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                <button class="btn small danger">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$lokasi): ?><tr><td colspan="4" class="empty">Belum ada tempat. Tambahkan di sebelah kanan.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>

  <section class="panel">
    <h2>Tambah tempat</h2>
    <p class="sub">Contoh: GKT, Lab Basis Data, Lab Jaringan.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="aksi" value="tambah">
      <label>Nama tempat <input type="text" name="nama" maxlength="100" placeholder="Mis. Lab Basis Data" required></label>
      <button class="btn">Tambah tempat</button>
    </form>
  </section>
</div>

<dialog id="dlg-edit-tempat" class="modal">
  <form method="post">
    <h2>Edit tempat</h2>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="aksi" value="edit">
    <input type="hidden" name="id">
    <label>Nama tempat <input type="text" name="nama" maxlength="100" required></label>
    <div class="modal-actions">
      <button type="button" class="btn ghost" data-close>Batal</button>
      <button class="btn">Simpan perubahan</button>
    </div>
  </form>
</dialog>
<?php require '../footer.php'; ?>
