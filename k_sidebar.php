<?php require_once __DIR__.'/k_auth.php'; if (!defined('LAYOUT_HAS_SIDEBAR')) define('LAYOUT_HAS_SIDEBAR', true); ?>
<div class="d-flex">
  <nav class="flex-shrink-0 p-3 border-end sidebar-nav bg-navy" style="width:260px;min-height:100vh;">
    <a href="/bgn/karyawan/absensi.php" class="d-flex align-items-center mb-3 text-decoration-none brand-link">
      <?php if (!empty($currentKaryawan['foto']) && file_exists(__DIR__.'/../'. $currentKaryawan['foto'])): ?>
        <img src="/bgn/<?php echo esc($currentKaryawan['foto']); ?>" class="brand-logo me-2" alt="Foto">
      <?php else: ?>
        <img src="/bgn/images/logo.png" class="brand-logo me-2" alt="Logo">
      <?php endif; ?>
      <span class="fs-6 brand-title">Portal Karyawan</span>
    </a>
    <hr>
    <ul class="nav nav-pills flex-column mb-auto">
      <li><a href="/bgn/karyawan/absensi.php" class="nav-link"><i class="fa-solid fa-calendar-check me-2"></i>Absensi</a></li>
      <li><a href="/bgn/karyawan/profile.php" class="nav-link"><i class="fa-solid fa-user me-2"></i>Profil</a></li>
      <li><a href="/bgn/karyawan/logout.php" class="nav-link text-danger"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
    </ul>
    <hr>
    <div class="small">Masuk sebagai<br><strong><?php echo esc($currentKaryawan['nama']); ?></strong><br><span class="text-warning"><?php echo esc($currentKaryawan['bagian']); ?></span></div>
  </nav>
  <main class="flex-grow-1 p-4">
