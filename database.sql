CREATE DATABASE IF NOT EXISTS peminjaman CHARACTER SET utf8mb4;
USE peminjaman;

DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS alat;
DROP TABLE IF EXISTS lokasi;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  nim VARCHAR(20) NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE lokasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE alat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  brand VARCHAR(100) NULL,
  lokasi_id INT NULL,
  stok_total INT NOT NULL DEFAULT 0,
  stok_tersedia INT NOT NULL DEFAULT 0,
  foto VARCHAR(255) NULL,
  FOREIGN KEY (lokasi_id) REFERENCES lokasi(id) ON DELETE SET NULL
);

CREATE TABLE peminjaman (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  alat_id INT NOT NULL,
  jumlah INT NOT NULL DEFAULT 1,
  lokasi_id INT NULL,               -- tempat pemakaian yang dipilih peminjam
  tgl_pinjam DATETIME NOT NULL,
  batas_kembali DATETIME NOT NULL,
  tgl_kembali DATETIME NULL,        -- waktu pengguna mengembalikan
  tgl_verifikasi DATETIME NULL,     -- waktu admin menerima/verifikasi
  foto_kembali VARCHAR(255) NULL,
  catatan_kembali VARCHAR(255) NULL,
  status ENUM('dipinjam','diajukan','kembali') NOT NULL DEFAULT 'dipinjam',
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (alat_id) REFERENCES alat(id),
  FOREIGN KEY (lokasi_id) REFERENCES lokasi(id) ON DELETE SET NULL
);

INSERT INTO lokasi (nama) VALUES ('GKT'),('Lab Basis Data'),('Lab Jaringan'),('Lab Pemrograman'),('Lab Multimedia');

INSERT INTO alat (kode, nama, stok_total, stok_tersedia) VALUES
('ALT-001','Multimeter Digital',10,10),
('ALT-002','Osiloskop',4,4),
('ALT-003','Kabel LAN Tester',6,6),
('ALT-004','Laptop Praktikum',15,15),
('ALT-005','Proyektor Portabel',3,3);

-- Akun admin dibuat otomatis saat membuka login.php pertama kali:
--   username: admin   password: admin123
