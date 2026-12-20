<?php
require_once __DIR__.'/includes/auth.php';
$pdo = db();
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM karyawan WHERE id=?");
    $stmt->execute([$id]);
    header('Location: /bgn/karyawan_list.php');
    exit;
}
$rows = $pdo->query("SELECT id,nama,bagian FROM karyawan ORDER BY id DESC")->fetchAll();
include __DIR__.'/includes/header.php';
include __DIR__.'/includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Data Karyawan</h1>
    <a href="/bgn/karyawan_add.php" class="btn btn-primary"><i class="fa fa-plus me-2"></i>Tambah Karyawan</a>
    </div>
<div class="card card-modern card-modern--cyan">
    <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-users"></i><span>Daftar Karyawan</span></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Id</th>
                    <th>Nama</th>
                    <th>Bagian</th>
                    <th style="width:160px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo (int)$r['id']; ?></td>
                    <td><?php echo esc($r['nama']); ?></td>
                    <td><?php echo esc($r['bagian']); ?></td>
                    <td>
                        <a href="/bgn/karyawan_edit.php?id=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-warning"><i class="fa fa-pen"></i></a>
                        <a href="/bgn/karyawan_list.php?delete=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus data ini?')"><i class="fa fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                <tr><td colspan="4" class="text-center text-muted">Belum ada data</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
