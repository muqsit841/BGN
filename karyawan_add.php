<?php
require_once __DIR__.'/includes/auth.php';
$pdo = db();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $bagian = trim($_POST['bagian'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $fotoPath = null;
    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg','jpeg','png','webp'];
        $maxSize = 2 * 1024 * 1024; // 2MB
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['foto']['size'] <= $maxSize) {
            $check = @getimagesize($_FILES['foto']['tmp_name']);
            if ($check !== false) {
                $dir = __DIR__.'/uploads/karyawan';
                if (!is_dir($dir)) @mkdir($dir, 0775, true);
                $fname = 'kar_'.date('Ymd_His').'_'.bin2hex(random_bytes(4)).'.'.$ext;
                $dest = $dir.'/'.$fname;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $dest)) {
                    $fotoPath = 'uploads/karyawan/'.$fname;
                } else {
                    $error = 'Gagal mengunggah foto';
                }
            } else {
                $error = 'File bukan gambar yang valid';
            }
        } else {
            $error = 'Format/ukuran foto tidak valid (jpg/png/webp, maks 2MB)';
        }
    }
    if ($nama && $bagian && $username && $password && !$error) {
        // cek username unik
        $cek = $pdo->prepare("SELECT COUNT(*) FROM karyawan WHERE username=?");
        $cek->execute([$username]);
        if ((int)$cek->fetchColumn() > 0) {
            $error = 'Username sudah digunakan';
        } else {
            $stmt = $pdo->prepare("INSERT INTO karyawan(nama,bagian,username,password,foto) VALUES(?,?,?,?,?)");
            try {
                $stmt->execute([$nama,$bagian,$username,password_hash($password,PASSWORD_DEFAULT),$fotoPath]);
                header('Location: /bgn/karyawan_list.php');
                exit;
            } catch (PDOException $e) {
                $error = 'Gagal menyimpan data';
            }
        }
    } else if (!$error) {
        $error = 'Semua field wajib diisi';
    }
}
include __DIR__.'/includes/header.php';
include __DIR__.'/includes/sidebar.php';
?>
<h1>Tambah Karyawan</h1>
<div class="card card-modern card-modern--amber">
    <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-user-plus"></i><span>Form Tambah Karyawan</span></div>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger"><?php echo esc($error); ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bagian</label>
                    <input type="text" name="bagian" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Foto (jpg/png/webp, maks 2MB)</label>
                    <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/*">
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary"><i class="fa fa-save me-2"></i>Simpan</button>
                <a href="/bgn/karyawan_list.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
