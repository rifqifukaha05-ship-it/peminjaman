# Peminjaman (Tema 1: Peminjaman Alat Laboratorium)

Stack: HTML, CSS, JavaScript, PHP (PDO), MySQL/MariaDB.

## Cara menjalankan (XAMPP)
1. Salin folder `peminjaman` ke `C:\xampp\htdocs\`.
2. phpMyAdmin -> Import -> pilih `database.sql` -> Go.
3. Buka http://localhost/peminjaman/

## Akun
- Admin  : username `admin`, password `admin123` (dibuat otomatis saat halaman login dibuka)
- Pengguna: daftar sendiri lewat halaman "Daftar"

## Pembagian tampilan
| Admin (`/admin`)                          | Pengguna (`/user`)                        |
|-------------------------------------------|-------------------------------------------|
| Rekap semua peminjaman + filter + cari    | Beranda: katalog alat + status pinjamanku |
| Terima pengembalian (stok bertambah)      | Form pinjam alat (data diri otomatis)     |
| Kelola data alat                          | Riwayat & pengingat jatuh tempo milikku   |

Setiap halaman dijaga per peran: pengguna tidak bisa membuka /admin, dan sebaliknya.

## Foto
- **Foto alat**: admin mengunggah saat menambah alat atau lewat kolom "Ganti Foto" di Data Alat. Tampil di katalog pengguna dan di rekap.
- **Foto pengembalian**: pengguna menekan "Kembalikan + Foto" di riwayatnya, mengunggah foto bukti (alat / kelas / lab) + catatan.
  Status menjadi "Menunggu verifikasi"; admin memilih **Terima** (stok bertambah) atau **Tolak** (kembali ke status dipinjam).
- Format JPG/PNG/WEBP, maks 3 MB. Klik foto untuk memperbesar. File disimpan di folder `uploads/`.

## Waktu (jam & menit, zona WIB)
- Peminjaman mencatat **waktu pinjam** dan **batas kembali** lengkap dengan jam.
- Pengembalian mencatat **waktu dikembalikan** (saat pengguna mengirim foto) dan **waktu diverifikasi** (saat admin menerima).
- Status otomatis: "Sisa 2 hari 3 jam", "Sisa 5 jam 20 menit" (kuning, < 24 jam), "Terlambat 1 hari 2 jam", serta "Tepat waktu" / "Telat X" setelah dikembalikan.

## Update: kolom Brand pada alat
Database lama: jalankan `migrasi_brand.sql` sekali di phpMyAdmin (tab SQL). Database baru: cukup import `database.sql`.

## Update: Tempat penyimpanan alat
Admin mengelola daftar tempat (GKT, Lab Basis Data, dll) di bawah tabel **Data alat**, lalu memilihnya saat menambah/edit alat.
Pengguna bisa menyaring katalog per tempat. Database lama: jalankan `migrasi_lokasi.sql` sekali. Database baru: import `database.sql`.

## Update: Tempat pemakaian (dipilih pengguna)
Di form **Pinjam alat**, pengguna memilih tempat pemakaian (GKT, Lab Basis Data, dst. dari daftar yang dikelola admin).
Tempat tampil di beranda/riwayat pengguna dan di Rekap admin; admin bisa mengubahnya lewat tombol Edit.
Database lama: jalankan `migrasi_lokasi_pinjam.sql` sekali (setelah `migrasi_lokasi.sql`). Database baru: import `database.sql`.
