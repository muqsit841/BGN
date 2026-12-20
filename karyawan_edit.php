<?php
require_once __DIR__.'/includes/auth.php';
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM karyawan WHERE id=?");
$stmt->execute([$id]);
$data = $stmt->fetch();
if (!$data) { header('Location: /bgn/karyawan_list.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $bagian = trim($_POST['bagian'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($nama && $bagian && $username) {
        try {
            if ($password) {
                $stmt = $pdo->prepare("UPDATE karyawan SET nama=?, bagian=?, username=?, password=? WHERE id=?");
                $stmt->execute([$nama,$bagian,$username,password_hash($password,PASSWORD_DEFAULT),$id]);
            } else {
                $stmt = $pdo->prepare("UPDATE karyawan SET nama=?, bagian=?, username=? WHERE id=?");
                $stmt->execute([$nama,$bagian,$username,$id]);
            }
            header('Location: /bgn/karyawan_list.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Username sudah digunakan';
        }
    } else {
        $error = 'Field tidak boleh kosong';
    }
}
include __DIR__.'/includes/header.php';
include __DIR__.'/includes/sidebar.php';
?>
<h1>Edit Karyawan</h1>
<div class="card card-modern card-modern--amber">
    <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-user-pen"></i><span>Form Edit Karyawan</span></div>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger"><?php echo esc($error); ?></div><?php endif; ?>
        <form method="post">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama</label>
                    <input type="text" name="nama" class="form-control" value="<?php echo esc($data['nama']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bagian</label>
                    <input type="text" name="bagian" class="form-control" value="<?php echo esc($data['bagian']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" value="<?php echo esc($data['username']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Password (kosongkan jika tidak diubah)</label>
                    <input type="password" name="password" class="form-control">
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary"><i class="fa fa-save me-2"></i>Simpan</button>
                <a href="/bgn/karyawan_list.php" class="btn btn-secondary">Kembali</a>
            </div>
        </form>
    </div>
</div>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
