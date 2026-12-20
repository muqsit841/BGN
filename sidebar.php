<?php require_once __DIR__.'/auth.php'; if (!defined('LAYOUT_HAS_SIDEBAR')) define('LAYOUT_HAS_SIDEBAR', true); ?>
<div class="d-flex">
    <nav class="flex-shrink-0 p-3 border-end sidebar-nav bg-navy" style="width: 260px; min-height:100vh;">
        <a href="/bgn/dashboard.php" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-decoration-none brand-link">
            <?php if (file_exists(__DIR__.'/../images/logo.png')): ?>
                <img src="/bgn/images/logo.png" alt="Logo" class="brand-logo me-2">
            <?php else: ?>
                <i class="fa-solid fa-user-check me-2"></i>
            <?php endif; ?>
            <span class="fs-5 brand-title">MBG Kec.Limboro</span>
        </a>
        <hr>
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item"><a href="/bgn/dashboard.php" class="nav-link"><i class="fa-solid fa-gauge me-2"></i>Dashboard</a></li>
            <li><a href="/bgn/karyawan_list.php" class="nav-link"><i class="fa-solid fa-users me-2"></i>Data Karyawan</a></li>
            <li><a href="/bgn/monitoring_list.php" class="nav-link"><i class="fa-solid fa-calendar-check me-2"></i>Monitoring Karyawan</a></li>
            <li><a href="/bgn/jadwal_masuk.php" class="nav-link"><i class="fa-solid fa-calendar-days me-2"></i>Jadwal Masuk</a></li>
            <li><a href="/bgn/sekolah_penerima_mbg.php" class="nav-link"><i class="fa-solid fa-school me-2"></i>Sekolah Penerima MBG</a></li>
            <li><a href="/bgn/penyaluran_mbg.php" class="nav-link"><i class="fa-solid fa-hand-holding-heart me-2"></i>Penyaluran MBG</a></li>
            <li><a href="/bgn/office_settings.php" class="nav-link"><i class="fa-solid fa-building me-2"></i>Pengaturan Kantor</a></li>
            <li><a href="/bgn/profile.php" class="nav-link"><i class="fa-solid fa-user me-2"></i>Profil</a></li>
            <li><a href="/bgn/logout.php" class="nav-link text-danger"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
        </ul>
        <hr>
        <div class="small">Masuk sebagai<br><strong><?php echo esc($currentUser['name']); ?></strong></div>
    </nav>
    <main class="flex-grow-1 p-4">
