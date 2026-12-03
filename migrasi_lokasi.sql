-- Jalankan sekali di phpMyAdmin (tab SQL) pada database 'peminjaman' yang sudah ada.
-- Data alat/peminjaman lama tetap aman.
CREATE TABLE IF NOT EXISTS lokasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE
);
INSERT IGNORE INTO lokasi (nama) VALUES ('GKT'),('Lab Basis Data'),('Lab Jaringan'),('Lab Pemrograman'),('Lab Multimedia');
ALTER TABLE alat ADD COLUMN lokasi_id INT NULL;
ALTER TABLE alat ADD CONSTRAINT fk_alat_lokasi FOREIGN KEY (lokasi_id) REFERENCES lokasi(id) ON DELETE SET NULL;
