<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__.'/db.php';
if (!isset($_SESSION['karyawan_id'])) {
    header('Location: /bgn/karyawan/index.php');
    exit;
}
$stmt = db()->prepare('SELECT id,nama,bagian,username,foto FROM karyawan WHERE id=?');
$stmt->execute([$_SESSION['karyawan_id']]);
$currentKaryawan = $stmt->fetch();
if (!$currentKaryawan) {
    session_destroy();
    header('Location: /bgn/karyawan/index.php');
    exit;
}
