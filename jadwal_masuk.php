<?php
require_once __DIR__.'/includes/auth.php';
$pdo = db();
$days = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
$tab = $_GET['tab'] ?? 'default';
$edit = null;
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM jadwal_masuk WHERE id=?");
    $stmt->execute([$id]);
    header('Location: /bgn/jadwal_masuk.php');
    exit;
}
if (isset($_GET['delete_bagian'])) {
    $id = (int)$_GET['delete_bagian'];
    $stmt = $pdo->prepare("DELETE FROM jadwal_bagian WHERE id=?");
    $stmt->execute([$id]);
    header('Location: /bgn/jadwal_masuk.php?tab=bagian');
    exit;
}
if (isset($_GET['delete_karyawan'])) {
    $id = (int)$_GET['delete_karyawan'];
    $stmt = $pdo->prepare("DELETE FROM jadwal_karyawan WHERE id=?");
    $stmt->execute([$id]);
    header('Location: /bgn/jadwal_masuk.php?tab=karyawan');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['context']) && $_POST['context'] === 'bagian') {
        $bagian = trim($_POST['bagian'] ?? '');
        $hari = $_POST['hari'] ?? '';
        $jam_masuk = $_POST['jam_masuk'] ?? '';
        $jam_pulang = $_POST['jam_pulang'] ?? '';
        $ket = trim($_POST['keterangan'] ?? '');
        if ($bagian && in_array($hari,$days) && $jam_masuk && $jam_pulang) {
            $stmt = $pdo->prepare("INSERT INTO jadwal_bagian(bagian,hari,jam_masuk,jam_pulang,keterangan) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE jam_masuk=VALUES(jam_masuk), jam_pulang=VALUES(jam_pulang), keterangan=VALUES(keterangan)");
            $stmt->execute([$bagian,$hari,$jam_masuk,$jam_pulang,$ket]);
        }
        header('Location: /bgn/jadwal_masuk.php?tab=bagian');
        exit;
    }
    if (isset($_POST['context']) && $_POST['context'] === 'karyawan') {
        $karyawan_id = (int)($_POST['karyawan_id'] ?? 0);
        $hari = $_POST['hari'] ?? '';
        $jam_masuk = $_POST['jam_masuk'] ?? '';
        $jam_pulang = $_POST['jam_pulang'] ?? '';
        $ket = trim($_POST['keterangan'] ?? '');
        if ($karyawan_id && in_array($hari,$days) && $jam_masuk && $jam_pulang) {
            $stmt = $pdo->prepare("INSERT INTO jadwal_karyawan(karyawan_id,hari,jam_masuk,jam_pulang,keterangan) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE jam_masuk=VALUES(jam_masuk), jam_pulang=VALUES(jam_pulang), keterangan=VALUES(keterangan)");
            $stmt->execute([$karyawan_id,$hari,$jam_masuk,$jam_pulang,$ket]);
        }
        header('Location: /bgn/jadwal_masuk.php?tab=karyawan');
        exit;
    }
    $hari = $_POST['hari'] ?? '';
    $jam_masuk = $_POST['jam_masuk'] ?? '';
    $jam_pulang = $_POST['jam_pulang'] ?? '';
    $ket = trim($_POST['keterangan'] ?? '');
    if (in_array($hari,$days) && $jam_masuk && $jam_pulang) {
        $stmt = $pdo->prepare("INSERT INTO jadwal_masuk(hari,jam_masuk,jam_pulang,keterangan) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE jam_masuk=VALUES(jam_masuk), jam_pulang=VALUES(jam_pulang), keterangan=VALUES(keterangan)");
        $stmt->execute([$hari,$jam_masuk,$jam_pulang,$ket]);
    }
    header('Location: /bgn/jadwal_masuk.php');
    exit;
}
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM jadwal_masuk WHERE id=?");
    $stmt->execute([$id]);
    $edit = $stmt->fetch();
}
$rows = $pdo->query("SELECT * FROM jadwal_masuk ORDER BY FIELD(hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu')")->fetchAll();
$rowsBagian = $pdo->query("SELECT * FROM jadwal_bagian ORDER BY bagian, FIELD(hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu')")->fetchAll();
$rowsKar = $pdo->query("SELECT jk.*, k.nama, k.bagian FROM jadwal_karyawan jk JOIN karyawan k ON jk.karyawan_id=k.id ORDER BY k.nama, FIELD(hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu')")->fetchAll();
$bagianList = $pdo->query("SELECT DISTINCT bagian FROM karyawan ORDER BY bagian ASC")->fetchAll();
$karyawanList = $pdo->query("SELECT id,nama,bagian FROM karyawan ORDER BY nama ASC")->fetchAll();
include __DIR__.'/includes/header.php';
include __DIR__.'/includes/sidebar.php';
?>
<h1>Jadwal Masuk</h1>
<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link <?php echo $tab==='default'?'active':''; ?>" href="/bgn/jadwal_masuk.php?tab=default">Default</a></li>
  <li class="nav-item"><a class="nav-link <?php echo $tab==='bagian'?'active':''; ?>" href="/bgn/jadwal_masuk.php?tab=bagian">Per Bagian</a></li>
  <li class="nav-item"><a class="nav-link <?php echo $tab==='karyawan'?'active':''; ?>" href="/bgn/jadwal_masuk.php?tab=karyawan">Per Karyawan</a></li>
</ul>
<?php if ($tab==='default'): ?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card card-modern card-modern--amber">
            <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-clock"></i><span><?php echo $edit?'Ubah Jadwal':'Tambah/Atur Jadwal'; ?></span></div>
            <div class="card-body">
                <form method="post">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Hari</label>
                            <select name="hari" class="form-select" <?php echo $edit?'disabled':''; ?>>
                                <?php foreach ($days as $d): ?>
                                <option value="<?php echo $d; ?>" <?php echo $edit && $edit['hari']===$d?'selected':''; ?>><?php echo $d; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if($edit): ?><input type="hidden" name="hari" value="<?php echo esc($edit['hari']); ?>"><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Keterangan</label>
                            <input name="keterangan" class="form-control" value="<?php echo esc($edit['keterangan'] ?? 'Reguler'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jam Masuk</label>
                            <input type="time" name="jam_masuk" class="form-control" value="<?php echo esc($edit['jam_masuk'] ?? '08:00'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jam Pulang</label>
                            <input type="time" name="jam_pulang" class="form-control" value="<?php echo esc($edit['jam_pulang'] ?? '17:00'); ?>" required>
                        </div>
                    </div>
                    <div class="mt-3 d-flex gap-2">
                        <button class="btn btn-gold"><i class="fa fa-save me-2"></i>Simpan</button>
                        <?php if($edit): ?><a href="/bgn/jadwal_masuk.php" class="btn btn-secondary">Batal</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-modern card-modern--cyan">
            <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-table-list"></i><span>Daftar Jadwal Default</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Hari</th>
                            <th>Jam Masuk</th>
                            <th>Jam Pulang</th>
                            <th>Keterangan</th>
                            <th style="width:120px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?php echo esc($r['hari']); ?></td>
                            <td><?php echo esc(substr($r['jam_masuk'],0,5)); ?></td>
                            <td><?php echo esc(substr($r['jam_pulang'],0,5)); ?></td>
                            <td><?php echo esc($r['keterangan']); ?></td>
                            <td>
                                <a href="/bgn/jadwal_masuk.php?edit=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-warning"><i class="fa fa-pen"></i></a>
                                <a href="/bgn/jadwal_masuk.php?delete=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus jadwal hari ini?')"><i class="fa fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$rows): ?>
                        <tr><td colspan="5" class="text-center text-muted">Belum ada jadwal</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-modern card-modern--cyan">
            <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-table-list"></i><span>Daftar Jadwal Default</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Hari</th>
                            <th>Jam Masuk</th>
                            <th>Jam Pulang</th>
                            <th>Keterangan</th>
                            <th style="width:120px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?php echo esc($r['hari']); ?></td>
                            <td><?php echo esc(substr($r['jam_masuk'],0,5)); ?></td>
                            <td><?php echo esc(substr($r['jam_pulang'],0,5)); ?></td>
                            <td><?php echo esc($r['keterangan']); ?></td>
                            <td>
                                <a href="/bgn/jadwal_masuk.php?edit=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-warning"><i class="fa fa-pen"></i></a>
                                <a href="/bgn/jadwal_masuk.php?delete=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus jadwal hari ini?')"><i class="fa fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$rows): ?>
                        <tr><td colspan="5" class="text-center text-muted">Belum ada jadwal</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php elseif ($tab==='bagian'): ?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card card-modern card-modern--amber">
      <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-layer-group"></i><span>Atur Jadwal Per Bagian</span></div>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="context" value="bagian">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Bagian</label>
              <select name="bagian" class="form-select" required>
                <?php foreach ($bagianList as $b): ?>
                  <option value="<?php echo esc($b['bagian']); ?>"><?php echo esc($b['bagian']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Hari</label>
              <select name="hari" class="form-select">
                <?php foreach ($days as $d): ?><option><?php echo $d; ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Jam Masuk</label>
              <input type="time" name="jam_masuk" class="form-control" value="08:00" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Jam Pulang</label>
              <input type="time" name="jam_pulang" class="form-control" value="17:00" required>
            </div>
            <div class="col-12">
              <label class="form-label">Keterangan</label>
              <input name="keterangan" class="form-control" value="Reguler">
            </div>
          </div>
          <div class="mt-3">
            <button class="btn btn-gold"><i class="fa fa-save me-2"></i>Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card card-modern card-modern--cyan">
      <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-table-list"></i><span>Daftar Jadwal Per Bagian</span></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr><th>Bagian</th><th>Hari</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Keterangan</th><th style=\"width:90px\">Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rowsBagian as $r): ?>
            <tr>
              <td><?php echo esc($r['bagian']); ?></td>
              <td><?php echo esc($r['hari']); ?></td>
              <td><?php echo esc(substr($r['jam_masuk'],0,5)); ?></td>
              <td><?php echo esc(substr($r['jam_pulang'],0,5)); ?></td>
              <td><?php echo esc($r['keterangan']); ?></td>
              <td><a href="/bgn/jadwal_masuk.php?delete_bagian=<?php echo (int)$r['id']; ?>&tab=bagian" class="btn btn-sm btn-danger" onclick="return confirm('Hapus aturan bagian?')"><i class="fa fa-trash"></i></a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rowsBagian): ?><tr><td colspan="6" class="text-center text-muted">Belum ada jadwal per bagian</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php else: ?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card card-modern card-modern--amber">
      <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-user-clock"></i><span>Atur Jadwal Per Karyawan</span></div>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="context" value="karyawan">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Karyawan</label>
              <select name="karyawan_id" class="form-select" required>
                <?php foreach ($karyawanList as $k): ?>
                  <option value="<?php echo (int)$k['id']; ?>"><?php echo esc($k['nama'].' - '.$k['bagian']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Hari</label>
              <select name="hari" class="form-select">
                <?php foreach ($days as $d): ?><option><?php echo $d; ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Keterangan</label>
              <input name="keterangan" class="form-control" value="Reguler">
            </div>
            <div class="col-md-6">
              <label class="form-label">Jam Masuk</label>
              <input type="time" name="jam_masuk" class="form-control" value="08:00" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Jam Pulang</label>
              <input type="time" name="jam_pulang" class="form-control" value="17:00" required>
            </div>
          </div>
          <div class="mt-3">
            <button class="btn btn-gold"><i class="fa fa-save me-2"></i>Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card card-modern card-modern--cyan">
      <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-table-list"></i><span>Daftar Jadwal Per Karyawan</span></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr><th>Nama</th><th>Bagian</th><th>Hari</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Keterangan</th><th style=\"width:90px\">Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rowsKar as $r): ?>
            <tr>
              <td><?php echo esc($r['nama']); ?></td>
              <td><?php echo esc($r['bagian']); ?></td>
              <td><?php echo esc($r['hari']); ?></td>
              <td><?php echo esc(substr($r['jam_masuk'],0,5)); ?></td>
              <td><?php echo esc(substr($r['jam_pulang'],0,5)); ?></td>
              <td><?php echo esc($r['keterangan']); ?></td>
              <td><a href="/bgn/jadwal_masuk.php?delete_karyawan=<?php echo (int)$r['id']; ?>&tab=karyawan" class="btn btn-sm btn-danger" onclick="return confirm('Hapus aturan karyawan?')"><i class="fa fa-trash"></i></a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rowsKar): ?><tr><td colspan="7" class="text-center text-muted">Belum ada jadwal per karyawan</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
