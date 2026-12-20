<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__.'/db.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: /bgn/index.php');
    exit;
}
$stmt = db()->prepare('SELECT id,name,username FROM users WHERE id=?');
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch();
if (!$currentUser) {
    session_destroy();
    header('Location: /bgn/index.php');
    exit;
}
