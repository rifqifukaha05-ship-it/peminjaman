-- Jalankan sekali di phpMyAdmin (tab SQL) pada database 'peminjaman' yang sudah ada.
-- Data alat/peminjaman lama tetap aman.
ALTER TABLE alat ADD COLUMN brand VARCHAR(100) NULL AFTER nama;
