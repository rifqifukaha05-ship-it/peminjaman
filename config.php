<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

$pdo = new PDO(
    'mysql:host=localhost;dbname=peminjaman;charset=utf8mb4',
    'root', '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
$pdo->exec("SET time_zone = '+07:00'"); // WIB, samakan dengan PHP

// URL dasar aplikasi (otomatis, walau file ada di folder admin/ atau user/)
$__dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if (preg_match('#/(admin|user)$#', $__dir)) $__dir = dirname($__dir);
define('BASE', rtrim($__dir, '/') . '/');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function tgl($d) { return $d ? date('d/m/Y', strtotime($d)) : '-'; }
function go($path) { header('Location: ' . BASE . $path); exit; }

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403); exit('Token tidak valid.');
    }
}
function flash($msg = null, $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

// ---------- Auth ----------
function me() { return $_SESSION['user'] ?? null; }

function require_role($role) {
    $u = me();
    if (!$u) go('login.php');
    if ($u['role'] !== $role) go($u['role'] === 'admin' ? 'admin/index.php' : 'user/index.php');
}

// ---------- Upload foto ----------
// Mengembalikan path relatif (mis. "uploads/alat/ab12.jpg") atau null jika tidak ada file.
function save_upload($field, $dir) {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new Exception('Upload foto gagal (kode ' . $f['error'] . ').');
    if ($f['size'] > 3 * 1024 * 1024) throw new Exception('Ukuran foto maksimal 3 MB.');

    $info = @getimagesize($f['tmp_name']);
    $mime = $info ? $info['mime'] : '';
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new Exception('Format foto harus JPG, PNG, atau WEBP.');

    $folder = __DIR__ . '/uploads/' . $dir;
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$folder/$name")) throw new Exception('Gagal menyimpan foto.');
    return "uploads/$dir/$name";
}
function delete_upload($path) {
    if ($path && strpos($path, 'uploads/') === 0 && strpos($path, '..') === false) {
        $f = __DIR__ . '/' . $path;
        if (is_file($f)) @unlink($f);
    }
}
function img($path, $alt, $cls = 'thumb', $icon = null) {
    if ($path) return '<img class="' . $cls . ' zoom" src="' . e(BASE . $path) . '" alt="' . e($alt) . '">';
    return '<div class="' . $cls . ' noimg">' . ($icon ?? ico('box')) . '</div>';
}

// ---------- Waktu ----------
function waktu($d) { return $d ? date('d/m/Y H:i', strtotime($d)) . ' WIB' : '-'; }

function durasi($detik) {
    $s = abs((int)$detik);
    $d = intdiv($s, 86400); $j = intdiv($s % 86400, 3600); $m = intdiv($s % 3600, 60);
    $p = [];
    if ($d) $p[] = "$d hari";
    if ($j) $p[] = "$j jam";
    if ($m && !$d) $p[] = "$m menit";
    return $p ? implode(' ', $p) : 'kurang dari 1 menit';
}

// ---------- Badge status (butuh kolom: status, batas_kembali, tgl_kembali) ----------
function status_badge($r) {
    $batas = strtotime($r['batas_kembali']);
    if ($r['status'] === 'kembali' || $r['status'] === 'diajukan') {
        $kemb = strtotime($r['tgl_kembali']);
        $h = $r['status'] === 'kembali'
            ? '<span class="badge ok">Sudah kembali</span>'
            : '<span class="badge purple">Menunggu verifikasi</span>';
        $h .= $kemb > $batas
            ? '<br><span class="badge bad">Telat ' . durasi($kemb - $batas) . '</span>'
            : '<br><span class="badge ok">Tepat waktu</span>';
        return $h;
    }
    $sisa = $batas - time();
    if ($sisa < 0)      return '<span class="badge bad">Terlambat ' . durasi($sisa) . '</span>';
    if ($sisa < 86400)  return '<span class="badge warn">Sisa ' . durasi($sisa) . '</span>';
    return '<span class="badge info">Sisa ' . durasi($sisa) . '</span>';
}

// ---------- Info pengembalian: waktu kembali, waktu verifikasi, foto, catatan ----------
function info_kembali($r) {
    $h = '';
    if (!empty($r['tgl_kembali']))    $h .= '<small>Dikembalikan:<br><b>' . waktu($r['tgl_kembali']) . '</b></small>';
    if (!empty($r['tgl_verifikasi'])) $h .= '<br><small>Diverifikasi:<br><b>' . waktu($r['tgl_verifikasi']) . '</b></small>';
    if (!empty($r['foto_kembali']))   $h .= '<div class="gap-top">' . img($r['foto_kembali'], 'Bukti pengembalian') . '</div>';
    if (!empty($r['catatan_kembali'])) $h .= '<small>' . e($r['catatan_kembali']) . '</small>';
    return $h !== '' ? $h : '—';
}

// ---------- Komponen tampilan ----------
function ico($n) {
    $p = [
      'list'   => '<path d="M8 6h12M8 12h12M8 18h12M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>',
      'box'    => '<path d="M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8"/>',
      'home'   => '<path d="M3 11l9-8 9 8M5 10v10h14V10"/>',
      'plus'   => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
      'out'    => '<path d="M15 4h4a1 1 0 011 1v14a1 1 0 01-1 1h-4M10 8l-4 4 4 4M6 12h11"/>',
      'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
      'alert'  => '<path d="M12 3l10 18H2L12 3zM12 10v5M12 18h.01"/>',
      'check'  => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/>',
      'pin'    => '<path d="M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
      'camera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4V8z"/><circle cx="12" cy="13" r="3.5"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}
// Logo RPL Kelompok 1 (assets/logo.png)
function logo_img($cls = 'logo-img') {
    return '<img class="' . $cls . '" src="' . e(BASE) . 'assets/logo.png" alt="Logo RPL Kelompok 1">';
}
function brand_text() {
    return '<span class="brandtext"><b>Peminjaman</b><small>RPL Kelompok 1</small></span>';
}
// Pesan dengan ikon. $msg harus sudah aman (HTML).
function alert($tipe, $msg) {
    $i = ['ok' => 'check', 'err' => 'alert', 'warn' => 'clock'][$tipe] ?? 'clock';
    return '<div class="flash ' . $tipe . '">' . ico($i) . '<div>' . $msg . '</div></div>';
}
// Sel ringkasan dengan lampu indikator: menyala jika angka > 0 (kecuali tone "info" yang selalu menyala).
function cell($label, $n, $tone = 'info') {
    $lit = ($tone === 'info') || ((int)$n > 0);
    return '<div class="cell ' . $tone . ($lit ? ' lit' : '') . '"><span class="lamp"></span><div class="num">' . (int)$n . '</div><div class="lbl">' . e($label) . '</div></div>';
}
// Bar waktu terpakai: dari waktu pinjam sampai batas kembali.
function timebar($r) {
    if ($r['status'] !== 'dipinjam') return '';
    $a = strtotime($r['tgl_pinjam']); $b = strtotime($r['batas_kembali']); $now = time();
    $p = max(0, min(1, ($now - $a) / max(1, $b - $a)));
    $tone = $now > $b ? 'bad' : (($b - $now) < 86400 ? 'warn' : 'ok');
    return '<div class="timebar ' . $tone . '"><i style="--w:' . round($p * 100) . '%"></i></div>';
}
