<?php
function db() {
    static $pdo = null;
    if ($pdo === null) {
        $host = '127.0.0.1';
        $db = 'bgn_db';
        $user = 'root';
        $pass = '';
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, $options);
        } catch (PDOException $e) {
            $tmp = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, $options);
            $tmp->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, $options);
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,username VARCHAR(50) UNIQUE NOT NULL,password VARCHAR(255) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS karyawan(id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(100) NOT NULL,bagian VARCHAR(100) NOT NULL,username VARCHAR(50) UNIQUE NOT NULL,password VARCHAR(255) NOT NULL,foto VARCHAR(255) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        try {
            $col = $pdo->query("SHOW COLUMNS FROM karyawan LIKE 'foto'")->fetch();
            if (!$col) {
                $pdo->exec("ALTER TABLE karyawan ADD foto VARCHAR(255) NULL AFTER password");
            }
        } catch (Throwable $e) { /* ignore */ }
        $pdo->exec("CREATE TABLE IF NOT EXISTS absensi(id INT AUTO_INCREMENT PRIMARY KEY,karyawan_id INT NOT NULL,tanggal DATE NOT NULL,status ENUM('Hadir','Tidak Hadir','Izin','Sakit') NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uniq_karyawan_tanggal (karyawan_id,tanggal),CONSTRAINT fk_absensi_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id) ON DELETE CASCADE)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS jadwal_masuk(
            id INT AUTO_INCREMENT PRIMARY KEY,
            hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL UNIQUE,
            jam_masuk TIME NOT NULL,
            jam_pulang TIME NOT NULL,
            keterangan VARCHAR(100) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS jadwal_bagian(
            id INT AUTO_INCREMENT PRIMARY KEY,
            bagian VARCHAR(100) NOT NULL,
            hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
            jam_masuk TIME NOT NULL,
            jam_pulang TIME NOT NULL,
            keterangan VARCHAR(100) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_bagian_hari (bagian, hari)
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS jadwal_karyawan(
            id INT AUTO_INCREMENT PRIMARY KEY,
            karyawan_id INT NOT NULL,
            hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
            jam_masuk TIME NOT NULL,
            jam_pulang TIME NOT NULL,
            keterangan VARCHAR(100) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_karyawan_hari (karyawan_id, hari),
            CONSTRAINT fk_jk_karyawan FOREIGN KEY (karyawan_id) REFERENCES karyawan(id) ON DELETE CASCADE
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS checkins(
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
        )");
        try {
            $col = $pdo->query("SHOW COLUMNS FROM checkins LIKE 'tipe'")->fetch();
            if (!$col) {
                $pdo->exec("ALTER TABLE checkins ADD tipe ENUM('IN','OUT') NOT NULL DEFAULT 'IN' AFTER reason");
            }
        } catch (Throwable $e) { /* ignore */ }
        try {
            $pdo->exec("ALTER TABLE checkins DROP INDEX uniq_karyawan_tanggal");
        } catch (Throwable $e) { /* ignore */ }
        try {
            $pdo->exec("ALTER TABLE checkins ADD UNIQUE KEY uniq_karyawan_tanggal (karyawan_id,tanggal,tipe)");
        } catch (Throwable $e) { /* ignore */ }
        $pdo->exec("CREATE TABLE IF NOT EXISTS office_settings(
            id INT PRIMARY KEY CHECK (id=1),
            name VARCHAR(100) NOT NULL DEFAULT 'Office',
            lat DECIMAL(9,6) NULL,
            lng DECIMAL(9,6) NULL,
            radius_m INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
        )");
        $cnt = $pdo->query("SELECT COUNT(*) FROM office_settings")->fetchColumn();
        if ((int)$cnt === 0) {
            $pdo->exec("INSERT INTO office_settings(id,name,lat,lng,radius_m) VALUES(1,'Office',NULL,NULL,0)");
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS sekolah_mbg(
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(150) NOT NULL,
            alamat TEXT NOT NULL,
            jumlah_siswa INT NOT NULL DEFAULT 0,
            kontak VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS penyaluran_mbg(
            id INT AUTO_INCREMENT PRIMARY KEY,
            sekolah_id INT NOT NULL,
            jumlah_ompreng INT NOT NULL DEFAULT 0,
            status ENUM('Proses','Dikirim','Sampai') NOT NULL DEFAULT 'Proses',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_penyaluran_sekolah FOREIGN KEY (sekolah_id) REFERENCES sekolah_mbg(id) ON DELETE CASCADE
        )");
        try {
            $col = $pdo->query("SHOW COLUMNS FROM penyaluran_mbg LIKE 'jadwal_wita'")->fetch();
            if (!$col) {
                $pdo->exec("ALTER TABLE penyaluran_mbg ADD COLUMN jadwal_wita TIME NULL AFTER status");
            }
        } catch (Throwable $e) { /* ignore */ }
        // Index optimizations
        try { $pdo->exec("ALTER TABLE penyaluran_mbg ADD UNIQUE KEY uniq_sekolah (sekolah_id)"); } catch (Throwable $e) { /* ignore */ }
        try { $pdo->exec("ALTER TABLE penyaluran_mbg ADD KEY idx_status (status)"); } catch (Throwable $e) { /* ignore */ }
        try { $pdo->exec("ALTER TABLE sekolah_mbg ADD KEY idx_created_at (created_at)"); } catch (Throwable $e) { /* ignore */ }
        $count = $pdo->query("SELECT COUNT(*) FROM jadwal_masuk")->fetchColumn();
        if ($count == 0) {
            $pdo->exec("INSERT INTO jadwal_masuk(hari,jam_masuk,jam_pulang,keterangan) VALUES
                ('Senin','08:00:00','17:00:00','Reguler'),
                ('Selasa','08:00:00','17:00:00','Reguler'),
                ('Rabu','08:00:00','17:00:00','Reguler'),
                ('Kamis','08:00:00','17:00:00','Reguler'),
                ('Jumat','08:00:00','17:00:00','Reguler')");
        }
    }
    return $pdo;
}
function esc($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}
