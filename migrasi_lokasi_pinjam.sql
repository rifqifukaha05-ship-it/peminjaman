-- Jalankan sekali di phpMyAdmin (tab SQL) setelah migrasi_lokasi.sql.
-- Menyimpan tempat pemakaian yang dipilih pengguna saat meminjam. Data lama tetap aman.
ALTER TABLE peminjaman ADD COLUMN lokasi_id INT NULL;
ALTER TABLE peminjaman ADD CONSTRAINT fk_pinjam_lokasi FOREIGN KEY (lokasi_id) REFERENCES lokasi(id) ON DELETE SET NULL;
