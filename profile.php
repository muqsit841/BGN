<?php
require_once __DIR__.'/../includes/k_auth.php';
$pdo = db();
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';
    $fotoPath = $currentKaryawan['foto'];
    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $max = 2*1024*1024;
        if (in_array($ext,$allowed) && $_FILES['foto']['size'] <= $max && @getimagesize($_FILES['foto']['tmp_name'])) {
            $dir = __DIR__.'/../uploads/karyawan';
            if (!is_dir($dir)) @mkdir($dir,0775,true);
            $fname = 'kar_'.date('Ymd_His').'_'.bin2hex(random_bytes(4)).'.'.$ext;
            $dest = $dir.'/'.$fname;
            if (move_uploaded_file($_FILES['foto']['tmp_name'],$dest)) {
                $fotoPath = 'uploads/karyawan/'.$fname;
            }
        }
    }
    if ($nama) {
        if ($password) {
            $stmt = $pdo->prepare("UPDATE karyawan SET nama=?, password=?, foto=? WHERE id=?");
            $stmt->execute([$nama,password_hash($password,PASSWORD_DEFAULT),$fotoPath,$currentKaryawan['id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE karyawan SET nama=?, foto=? WHERE id=?");
            $stmt->execute([$nama,$fotoPath,$currentKaryawan['id']]);
        }
        $msg = 'Profil diperbarui';
        $currentKaryawan['nama'] = $nama;
        $currentKaryawan['foto'] = $fotoPath;
    } else {
        $err = 'Nama wajib diisi';
    }
}
include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/k_sidebar.php';
?>
<h1>Profil</h1>
<div class="card shadow-sm">
  <div class="card-body">
    <?php if ($err): ?><div class="alert alert-danger"><?php echo esc($err); ?></div><?php endif; ?>
    <?php if ($msg): ?><div class="alert alert-success"><?php echo esc($msg); ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nama</label>
          <input name="nama" class="form-control" value="<?php echo esc($currentKaryawan['nama']); ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Bagian</label>
          <input class="form-control" value="<?php echo esc($currentKaryawan['bagian']); ?>" disabled>
        </div>
        <div class="col-md-6">
          <label class="form-label">Ubah Password (opsional)</label>
          <input type="password" name="password" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Foto</label>
          <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/*">
          <div class="form-text">jpg/png/webp maks 2MB</div>
        </div>
        <div class="col-12">
          <?php if (!empty($currentKaryawan['foto'])): ?>
          <img src="/bgn/<?php echo esc($currentKaryawan['foto']); ?>" style="height:72px" class="rounded" alt="Foto">
          <?php endif; ?>
        </div>
      </div>
      <div class="mt-3">
        <button class="btn btn-gold">Simpan</button>
      </div>
    </form>
  </div>
  </div>
</main>
<?php include __DIR__.'/../includes/footer.php'; ?>
