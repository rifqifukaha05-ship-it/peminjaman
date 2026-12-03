<?php
require '../config.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('admin/index.php');
csrf_check();

$id   = (int)($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
try {
    $pdo->beginTransaction();
    $s = $pdo->prepare("SELECT alat_id, jumlah, status, foto_kembali FROM peminjaman WHERE id=? FOR UPDATE");
    $s->execute([$id]);
    $p = $s->fetch();
    if (!$p) throw new Exception('Data peminjaman tidak ditemukan.');

    if ($aksi === 'hapus') {
        // Peminjaman yang belum selesai masih memegang stok: kembalikan saat dihapus.
        if ($p['status'] !== 'kembali') {
            $pdo->prepare("UPDATE alat SET stok_tersedia = stok_tersedia + ? WHERE id=?")->execute([$p['jumlah'], $p['alat_id']]);
        }
        $pdo->prepare("DELETE FROM peminjaman WHERE id=?")->execute([$id]);
        $pdo->commit();
        delete_upload($p['foto_kembali']);
        flash('Data peminjaman dihapus.' . ($p['status'] !== 'kembali' ? ' Stok alat dikembalikan.' : ''));

    } elseif ($aksi === 'edit') {
        $jumlah = (int)($_POST['jumlah'] ?? 0);
        $lokasi = (int)($_POST['lokasi_id'] ?? 0);
        if ($lokasi) {
            $c = $pdo->prepare("SELECT id FROM lokasi WHERE id=?"); $c->execute([$lokasi]);
            if (!$c->fetchColumn()) $lokasi = 0;
        }
        $dp = DateTime::createFromFormat('Y-m-d\TH:i', $_POST['tgl_pinjam'] ?? '');
        $db = DateTime::createFromFormat('Y-m-d\TH:i', $_POST['batas_kembali'] ?? '');
        if (!$dp || !$db) throw new Exception('Format tanggal dan jam tidak valid.');
        if ($db <= $dp) throw new Exception('Batas kembali harus setelah waktu pinjam.');

        if ($p['status'] === 'kembali') {
            $jumlah = (int)$p['jumlah']; // stok sudah dikembalikan, jumlah dikunci
        } else {
            if ($jumlah < 1) throw new Exception('Jumlah minimal 1.');
            $selisih = $jumlah - (int)$p['jumlah'];
            if ($selisih !== 0) {
                $a = $pdo->prepare("SELECT stok_tersedia FROM alat WHERE id=? FOR UPDATE");
                $a->execute([$p['alat_id']]);
                $tersedia = (int)$a->fetchColumn();
                if ($selisih > $tersedia) throw new Exception("Stok tidak cukup untuk menambah jumlah (tersedia: $tersedia).");
                $pdo->prepare("UPDATE alat SET stok_tersedia = stok_tersedia - ? WHERE id=?")->execute([$selisih, $p['alat_id']]);
            }
        }
        $pdo->prepare("UPDATE peminjaman SET jumlah=?, lokasi_id=?, tgl_pinjam=?, batas_kembali=? WHERE id=?")
            ->execute([$jumlah, $lokasi ?: null, $dp->format('Y-m-d H:i:00'), $db->format('Y-m-d H:i:00'), $id]);
        $pdo->commit();
        flash('Data peminjaman diperbarui.');
    } else {
        throw new Exception('Aksi tidak dikenal.');
    }
} catch (Exception $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash($ex->getMessage(), 'err');
}
go('admin/index.php');
