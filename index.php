<?php
require_once __DIR__.'/../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['karyawan_id'])) {
    header('Location: /bgn/karyawan/absensi.php');
    exit;
}
$pdo = db();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT * FROM karyawan WHERE username=?");
    $stmt->execute([$u]);
    $kar = $stmt->fetch();
    if ($kar) {
        $ok = false;
        $info = password_get_info($kar['password'] ?? '');
        if (($info['algo'] ?? 0) !== 0) {
            $ok = password_verify($p, $kar['password']);
        } else {
            if (hash_equals((string)$kar['password'], (string)$p)) {
                $ok = true;
                $newHash = password_hash($p, PASSWORD_DEFAULT);
                $up = $pdo->prepare("UPDATE karyawan SET password=? WHERE id=?");
                $up->execute([$newHash, (int)$kar['id']]);
            }
        }
        if ($ok) {
            $_SESSION['karyawan_id'] = $kar['id'];
            header('Location: /bgn/karyawan/absensi.php');
            exit;
        }
    }
    $error = 'Login gagal';
}
include __DIR__.'/../includes/header.php';
?>
<style>
body{
  background: url('/bgn/images/login.png') center center / cover no-repeat fixed;
}
</style>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-sm-10 col-md-6 col-lg-4">
      <div class="card login-card shadow-sm">
        <div class="login-header text-center">
          <?php if (file_exists(__DIR__.'/../images/logo.png')): ?>
            <img src="/bgn/images/logo.png" alt="Logo" class="login-logo mb-2">
          <?php else: ?>
            <div class="login-logo-fallback mb-2"><i class="fa-solid fa-user-check"></i></div>
          <?php endif; ?>
          <div class="login-title">Portal Karyawan</div>
          <div class="login-subtitle">Masuk untuk melakukan absensi</div>
        </div>
        <div class="card-body p-4">
          <?php if ($error): ?><div class="alert alert-danger"><?php echo esc($error); ?></div><?php endif; ?>
          <form method="post">
            <div class="mb-3">
              <label class="form-label">Username</label>
              <input class="form-control form-control-lg" name="username" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" class="form-control form-control-lg" name="password" required>
            </div>
            <button class="btn btn-gold w-100 btn-lg"><i class="fa-solid fa-right-to-bracket me-2"></i>Login</button>
          </form>
        </div>
      </div>
      <div class="text-center mt-2">
        <a href="/bgn/">Login Admin</a>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
