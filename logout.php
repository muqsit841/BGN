<?php
if (session_status() === PHP_SESSION_NONE) session_start();
unset($_SESSION['karyawan_id']);
header('Location: /bgn/karyawan/index.php');
exit;
