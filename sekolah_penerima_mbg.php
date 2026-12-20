<?php
require_once __DIR__.'/includes/auth.php';
$pdo = db();
$error = '';
$okmsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $nama = trim($_POST['nama'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $jumlah = (int)($_POST['jumlah_siswa'] ?? 0);
    $kontak = trim($_POST['kontak'] ?? '');
    if ($nama === '' || $alamat === '' || $kontak === '') {
        $error = 'Semua field wajib diisi';
    } else if ($jumlah < 0) {
        $error = 'Jumlah siswa tidak valid';
    } else {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE sekolah_mbg SET nama=?, alamat=?, jumlah_siswa=?, kontak=? WHERE id=?");
            $stmt->execute([$nama,$alamat,$jumlah,$kontak,$id]);
            $okmsg = 'Data berhasil diperbarui';
        } else {
            $stmt = $pdo->prepare("INSERT INTO sekolah_mbg(nama,alamat,jumlah_siswa,kontak) VALUES(?,?,?,?)");
            $stmt->execute([$nama,$alamat,$jumlah,$kontak]);
            $newId = $pdo->lastInsertId();
            if ($newId) {
                $pdo->prepare("INSERT INTO penyaluran_mbg(sekolah_id,jumlah_ompreng,status) VALUES(?,0,'Proses')")->execute([$newId]);
            }
            $okmsg = 'Data berhasil ditambahkan';
        }
        header('Location: /bgn/sekolah_penerima_mbg.php?ok=1');
        exit;
    }
}
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    if ($did > 0) {
        $pdo->prepare("DELETE FROM sekolah_mbg WHERE id=?")->execute([$did]);
    }
    header('Location: /bgn/sekolah_penerima_mbg.php');
    exit;
}
$editRow = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $st = $pdo->prepare("SELECT * FROM sekolah_mbg WHERE id=?");
    $st->execute([$eid]);
    $editRow = $st->fetch();
}
$rows = $pdo->query("SELECT * FROM sekolah_mbg ORDER BY created_at DESC")->fetchAll();
include __DIR__.'/includes/header.php';
include __DIR__.'/includes/sidebar.php';
?>
<h1>Sekolah Penerima MBG</h1>
<?php if ($error): ?><div class="alert alert-danger"><?php echo esc($error); ?></div><?php endif; ?>
<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success">Berhasil disimpan</div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card card-modern card-modern--amber">
      <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-school"></i><span><?php echo $editRow ? 'Ubah Sekolah' : 'Tambah Sekolah'; ?></span></div>
      <div class="card-body">
        <form method="post">
          <?php if ($editRow): ?><input type="hidden" name="id" value="<?php echo (int)$editRow['id']; ?>"><?php endif; ?>
          <div class="mb-3">
            <label class="form-label">Nama Sekolah</label>
            <input name="nama" class="form-control" required value="<?php echo esc($editRow['nama'] ?? ''); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Alamat Sekolah</label>
            <textarea name="alamat" class="form-control" rows="3" required><?php echo esc($editRow['alamat'] ?? ''); ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Jumlah Siswa</label>
            <input type="number" min="0" name="jumlah_siswa" class="form-control" required value="<?php echo esc($editRow['jumlah_siswa'] ?? '0'); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Kontak Penanggung Jawab</label>
            <input name="kontak" class="form-control" required value="<?php echo esc($editRow['kontak'] ?? ''); ?>">
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="fa fa-save me-2"></i>Simpan</button>
            <?php if ($editRow): ?>
              <a class="btn btn-secondary" href="/bgn/sekolah_penerima_mbg.php">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card card-modern card-modern--cyan">
      <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-table-list"></i><span>Daftar Sekolah</span></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Nama Sekolah</th>
              <th>Alamat</th>
              <th>Jumlah Siswa</th>
              <th>Kontak Penanggung Jawab</th>
              <th style="width:140px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
              <td><?php echo esc($r['nama']); ?></td>
              <td><?php echo esc($r['alamat']); ?></td>
              <td><?php echo (int)$r['jumlah_siswa']; ?></td>
              <td><?php echo esc($r['kontak']); ?></td>
              <td>
                <a class="btn btn-sm btn-warning" href="/bgn/sekolah_penerima_mbg.php?edit=<?php echo (int)$r['id']; ?>"><i class="fa fa-pen"></i></a>
                <a class="btn btn-sm btn-danger" href="/bgn/sekolah_penerima_mbg.php?delete=<?php echo (int)$r['id']; ?>" onclick="return confirm('Hapus data ini?')"><i class="fa fa-trash"></i></a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
            <tr><td colspan="5" class="text-center text-muted">Belum ada data</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
