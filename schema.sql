CREATE DATABASE IF NOT EXISTS bgn_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bgn_db;
CREATE TABLE IF NOT EXISTS users(
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS karyawan(
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  bagian VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  foto VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS absensi(
  id INT AUTO_INCREMENT PRIMARY KEY,
  karyawan_id INT NOT NULL,
  tanggal DATE NOT NULL,
  status ENUM('Hadir','Tidak Hadir','Izin','Sakit') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_karyawan_tanggal (karyawan_id,tanggal),
  CONSTRAINT fk_absensi_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS jadwal_masuk(
  id INT AUTO_INCREMENT PRIMARY KEY,
  hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL UNIQUE,
  jam_masuk TIME NOT NULL,
  jam_pulang TIME NOT NULL,
  keterangan VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS jadwal_bagian(
  id INT AUTO_INCREMENT PRIMARY KEY,
  bagian VARCHAR(100) NOT NULL,
  hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  jam_masuk TIME NOT NULL,
  jam_pulang TIME NOT NULL,
  keterangan VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_bagian_hari (bagian, hari)
);
CREATE TABLE IF NOT EXISTS jadwal_karyawan(
  id INT AUTO_INCREMENT PRIMARY KEY,
  karyawan_id INT NOT NULL,
  hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  jam_masuk TIME NOT NULL,
  jam_pulang TIME NOT NULL,
  keterangan VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_karyawan_hari (karyawan_id, hari),
  CONSTRAINT fk_jk_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS checkins(
  id INT AUTO_INCREMENT PRIMARY KEY,
  karyawan_id INT NOT NULL,
  tanggal DATE NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  foto VARCHAR(255) NOT NULL,
  lat DECIMAL(9,6) NULL,
  lng DECIMAL(9,6) NULL,
  valid TINYINT(1) NOT NULL DEFAULT 0,
  reason VARCHAR(100) NULL,
  tipe ENUM('IN','OUT') NOT NULL DEFAULT 'IN',
  UNIQUE KEY uniq_karyawan_tanggal (karyawan_id, tanggal, tipe),
  CONSTRAINT fk_checkins_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS office_settings(
  id INT PRIMARY KEY,
  name VARCHAR(100) NOT NULL DEFAULT 'Office',
  lat DECIMAL(9,6) NULL,
  lng DECIMAL(9,6) NULL,
  radius_m INT NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS sekolah_mbg(
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(150) NOT NULL,
  alamat TEXT NOT NULL,
  jumlah_siswa INT NOT NULL DEFAULT 0,
  kontak VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS penyaluran_mbg(
  id INT AUTO_INCREMENT PRIMARY KEY,
  sekolah_id INT NOT NULL,
  jumlah_ompreng INT NOT NULL DEFAULT 0,
  status ENUM('Proses','Dikirim','Sampai') NOT NULL DEFAULT 'Proses',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_penyaluran_sekolah FOREIGN KEY (sekolah_id) REFERENCES sekolah_mbg(id) ON DELETE CASCADE
);
INSERT IGNORE INTO office_settings(id,name,lat,lng,radius_m) VALUES(1,'Office',NULL,NULL,0);
INSERT IGNORE INTO karyawan(nama,bagian,username,password) VALUES
('Budi', 'Gudang', 'budi', 'secret'),
('Sari', 'Keuangan', 'sari', 'secret');
INSERT INTO absensi(karyawan_id,tanggal,status)
SELECT id, CURDATE(), 'Hadir' FROM karyawan WHERE username='budi'
ON DUPLICATE KEY UPDATE status=VALUES(status);
INSERT INTO absensi(karyawan_id,tanggal,status)
SELECT id, CURDATE(), 'Izin' FROM karyawan WHERE username='sari'
ON DUPLICATE KEY UPDATE status=VALUES(status);
