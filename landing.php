<?php
require_once __DIR__.'/includes/db.php';
$pdo = db();
$pdo->exec("CREATE TABLE IF NOT EXISTS ulasan (id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(100),sekolah VARCHAR(150),rating TINYINT NOT NULL,pesan TEXT NOT NULL,ip VARCHAR(45),created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
if (session_status() === PHP_SESSION_NONE) session_start();
try {
    $col = $pdo->query("SHOW COLUMNS FROM ulasan LIKE 'approved'")->fetch();
    if (!$col) {
        $pdo->exec("ALTER TABLE ulasan ADD COLUMN approved TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN approved_at TIMESTAMP NULL DEFAULT NULL, ADD COLUMN approved_by INT NULL");
    }
} catch (Throwable $e) {}
$ulasanOk = false;
$ulasanError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'approve_ulasan' && isset($_SESSION['user_id'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $st = $pdo->prepare("UPDATE ulasan SET approved=1, approved_at=NOW(), approved_by=? WHERE id=?");
        $st->execute([$_SESSION['user_id'], $id]);
    }
    header('Location: /bgn/landing.php#ulasan');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'delete_ulasan' && isset($_SESSION['user_id'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $st = $pdo->prepare("DELETE FROM ulasan WHERE id=?");
        $st->execute([$id]);
    }
    header('Location: /bgn/landing.php#ulasan');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'ulasan') {
    $nama = trim($_POST['nama'] ?? '');
    $sekolah = trim($_POST['sekolah'] ?? '');
    $rating = (int)($_POST['rating'] ?? 0);
    $pesan = trim($_POST['pesan'] ?? '');
    if ($rating < 1 || $rating > 5) $ulasanError = 'Rating tidak valid.';
    if ($pesan === '') $ulasanError = 'Pesan ulasan wajib diisi.';
    if (!$ulasanError) {
        if ($nama === '') $nama = null;
        if ($sekolah === '') $sekolah = null;
        $ip = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
        $st = $pdo->prepare("INSERT INTO ulasan(nama,sekolah,rating,pesan,ip,approved) VALUES(?,?,?,?,?,0)");
        $st->execute([$nama,$sekolah,$rating,$pesan,$ip]);
        $ulasanOk = true;
    }
}
$upp = (int)($_GET['upp'] ?? 5);
if (!in_array($upp, [5,10,20], true)) $upp = 5;
$upage = (int)($_GET['upage'] ?? 1);
if ($upage < 1) $upage = 1;
$ulasanTotal = (int)$pdo->query("SELECT COUNT(*) FROM ulasan WHERE approved=1")->fetchColumn();
$ulasanTotalPages = max(1, (int)ceil($ulasanTotal / $upp));
if ($upage > $ulasanTotalPages) $upage = $ulasanTotalPages;
$uoffset = ($upage - 1) * $upp;
$stU = $pdo->prepare("SELECT nama,sekolah,rating,pesan,created_at FROM ulasan WHERE approved=1 ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stU->bindValue(1, $upp, PDO::PARAM_INT);
$stU->bindValue(2, $uoffset, PDO::PARAM_INT);
$stU->execute();
$ulasanRows = $stU->fetchAll();
$pendingUlasan = [];
if (isset($_SESSION['user_id'])) {
    $pendingUlasan = $pdo->query("SELECT id,nama,sekolah,rating,pesan,created_at FROM ulasan WHERE approved=0 ORDER BY created_at ASC LIMIT 10")->fetchAll();
}
$rows = $pdo->query("SELECT s.nama, s.alamat, COALESCE(p.jumlah_ompreng,0) AS jumlah_ompreng, COALESCE(p.status,'Proses') AS status, p.jadwal_wita FROM sekolah_mbg s LEFT JOIN penyaluran_mbg p ON p.sekolah_id=s.id ORDER BY s.created_at DESC LIMIT 20")->fetchAll();
include __DIR__.'/includes/header.php';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-navy sticky-top shadow-sm navbar-modern">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="/bgn/landing.php"><i class="fa-solid fa-hand-holding-heart me-2"></i>MBG Kec.Limboro</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="#penyaluran">Penyaluran</a></li>
        <li class="nav-item"><a class="nav-link" href="#ulasan">Ulasan</a></li>
        <li class="nav-item"><a class="nav-link" href="/bgn/?login=1">Login</a></li>
      </ul>
    </div>
  </div>
</nav>
<section class="py-4 bg-white">
  <div class="container">
    <div id="landingCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000" data-bs-pause="hover">
      <div class="carousel-indicators">
        <button type="button" data-bs-target="#landingCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
        <button type="button" data-bs-target="#landingCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
        <button type="button" data-bs-target="#landingCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
      </div>
      <div class="carousel-inner rounded shadow-sm">
        <div class="carousel-item active">
          <?php if (file_exists(__DIR__.'/images/login.png')): ?>
            <img src="/bgn/images/login.png" class="d-block w-100" alt="Slide" style="height:420px;object-fit:cover">
          <?php else: ?>
            <div class="d-flex align-items-center justify-content-center text-white" style="height:420px;background:linear-gradient(135deg,#0ea5e9,#2563eb)">
              <div class="text-center">
                <div class="display-6 fw-bold">Transparansi Penyaluran</div>
                <div class="lead">Pantau data penyaluran MBG secara terbuka</div>
              </div>
            </div>
          <?php endif; ?>
          <div class="carousel-caption d-none d-md-block">
            <p>Informasi penyaluran yang akurat dan mudah diakses.</p>
          </div>
        </div>
        <div class="carousel-item">
          <div class="d-flex align-items-center justify-content-center text-white" style="height:420px;background:linear-gradient(135deg,#22c55e,#059669)">
            <div class="text-center">
              <div class="display-6 fw-bold">Cepat dan Real-time</div>
              <div class="lead">Status diperbarui: Proses, Dikirim, Sampai</div>
            </div>
          </div>
          <div class="carousel-caption d-none d-md-block">
            <h5>Pantauan Langsung</h5>
            <p>Progres penyaluran selalu up to date.</p>
          </div>
        </div>
        <div class="carousel-item">
          <div class="d-flex align-items-center justify-content-center text-white" style="height:420px;background:linear-gradient(135deg,#0ea5e9,#9333ea)">
            <div class="text-center">
              <div class="display-6 fw-bold">Fokus Sekolah Penerima</div>
              <div class="lead">Penyaluran tepat sasaran sesuai kebutuhan</div>
              
            </div>
          </div>
        </div>
      </div>
      <button class="carousel-control-prev" type="button" data-bs-target="#landingCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
      </button>
      <button class="carousel-control-next" type="button" data-bs-target="#landingCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
      </button>
    </div>
  </div>
</section>
<section class="py-4">
  <div class="container">
    <div class="cta-band d-md-flex align-items-center justify-content-between">
      <div class="me-3">
        <div class="h4 fw-bold mb-1">Akses Panel Admin & Portal Karyawan</div>
        <div class="opacity-75">Kelola data penyaluran dan absensi melalui panel aman.</div>
      </div>
      <div class="mt-3 mt-md-0 d-flex gap-2">
        <a href="/bgn/?login=1" class="btn btn-gold btn-lg">Masuk Admin</a>
        <a href="/bgn/karyawan/" class="btn btn-outline-light btn-lg">Portal Karyawan</a>
      </div>
    </div>
  </div>
</section>
 
<section class="py-5 bg-light">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <div class="card card-modern card-modern--green h-100">
          <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-shield-heart"></i><span>Aman dan Transparan</span></div>
          <div class="card-body">Data penyaluran ditampilkan terbuka agar publik dapat memantau progres penyaluran MBG.</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card card-modern card-modern--amber h-100">
          <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-bolt"></i><span>Real-time Update</span></div>
          <div class="card-body">Status penyaluran diperbarui seiring proses berjalan: Proses, Dikirim, hingga Sampai.</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card card-modern card-modern--navy h-100">
          <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-school-flag"></i><span>Fokus Sekolah</span></div>
          <div class="card-body">Memprioritaskan kebutuhan sekolah penerima agar penyaluran tepat sasaran.</div>
        </div>
      </div>
    </div>
  </div>
</section>
<section id="penyaluran" class="py-5">
  <div class="container">
    <div class="card card-modern card-modern--cyan">
      <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-truck"></i><span>Daftar Penyaluran</span></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Nama Sekolah</th>
              <th>Alamat Sekolah</th>
              <th>Jumlah Ompreng</th>
              <th>Jadwal (WITA)</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
              <td><?php echo esc($r['nama']); ?></td>
              <td><?php echo esc($r['alamat']); ?></td>
              <td><?php echo (int)$r['jumlah_ompreng']; ?></td>
              <td>
                <?php
                  $t = $r['jadwal_wita'] ?? null;
                  $tval = $t ? substr($t,0,5) : '';
                ?>
                <?php if ($tval): ?>
                  <?php echo esc($tval); ?> <span class="text-muted small">WITA</span>
                <?php else: ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
              </td>
              <td>
                <?php $cls = ($r['status']=='Sampai'?'bg-success':($r['status']=='Dikirim'?'bg-info text-dark':'bg-secondary')); ?>
                <span class="badge <?php echo $cls; ?>"><?php echo esc($r['status']); ?></span>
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
</section>
<section id="ulasan" class="py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-6">
        <div class="card card-modern card-modern--cyan h-100">
          <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-message"></i><span>Kirim Ulasan</span></div>
          <div class="card-body">
            <?php if ($ulasanOk): ?>
              <div class="alert alert-success mb-3">Terima kasih, ulasan Anda sudah terkirim.</div>
            <?php elseif ($ulasanError): ?>
              <div class="alert alert-danger mb-3"><?php echo esc($ulasanError); ?></div>
            <?php endif; ?>
            <form method="post" class="row g-3">
              <input type="hidden" name="form" value="ulasan">
              <div class="col-12">
                <label class="form-label">Nama (opsional)</label>
                <input type="text" name="nama" class="form-control" maxlength="100" placeholder="Nama Anda">
              </div>
              <div class="col-12">
                <label class="form-label">Sekolah/Instansi (opsional)</label>
                <input type="text" name="sekolah" class="form-control" maxlength="150" placeholder="Asal sekolah/instansi">
              </div>
              <div class="col-12">
                <label class="form-label">Rating</label>
                <select name="rating" class="form-select" required>
                  <option value="" selected>Pilih rating</option>
                  <option value="5">★★★★★ Sangat Baik</option>
                  <option value="4">★★★★ Baik</option>
                  <option value="3">★★★ Cukup</option>
                  <option value="2">★★ Kurang</option>
                  <option value="1">★ Buruk</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Pesan</label>
                <textarea name="pesan" class="form-control" rows="4" required placeholder="Tulis ulasan Anda..."></textarea>
              </div>
              <div class="col-12">
                <button class="btn btn-primary"><i class="fa-solid fa-paper-plane me-2"></i>Kirim Ulasan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card card-modern h-100">
          <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-comments"></i><span>Ulasan Terbaru</span></div>
          <div class="card-body">
            <?php if ($ulasanRows): ?>
              <div class="list-group list-group-flush">
                <?php foreach ($ulasanRows as $u): ?>
                  <div class="list-group-item px-0">
                    <div class="d-flex justify-content-between align-items-center">
                      <div class="fw-semibold"><?php echo esc($u['nama'] ?: 'Anonim'); ?><?php if ($u['sekolah']): ?> • <span class="text-muted"><?php echo esc($u['sekolah']); ?></span><?php endif; ?></div>
                      <div class="text-warning" aria-label="Rating"><?php echo str_repeat('★', (int)$u['rating']); ?><span class="text-muted"><?php echo str_repeat('☆', 5-(int)$u['rating']); ?></span></div>
                    </div>
                    <div class="mt-1"><?php echo nl2br(esc($u['pesan'])); ?></div>
                    <div class="small text-muted mt-1"><?php echo esc(date('d M Y H:i', strtotime($u['created_at']))); ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
              <nav class="mt-3">
                <ul class="pagination pagination-sm mb-0">
                  <li class="page-item <?php echo $upage<=1?'disabled':''; ?>">
                    <a class="page-link" href="?upage=<?php echo max(1,$upage-1); ?>&upp=<?php echo $upp; ?>#ulasan" aria-label="Prev">&laquo;</a>
                  </li>
                  <?php for ($i=1;$i<=$ulasanTotalPages && $i<=7;$i++): ?>
                  <li class="page-item <?php echo $i===$upage?'active':''; ?>"><a class="page-link" href="?upage=<?php echo $i; ?>&upp=<?php echo $upp; ?>#ulasan"><?php echo $i; ?></a></li>
                  <?php endfor; ?>
                  <li class="page-item <?php echo $upage>=$ulasanTotalPages?'disabled':''; ?>">
                    <a class="page-link" href="?upage=<?php echo min($ulasanTotalPages,$upage+1); ?>&upp=<?php echo $upp; ?>#ulasan" aria-label="Next">&raquo;</a>
                  </li>
                </ul>
              </nav>
            <?php else: ?>
              <div class="text-muted">Belum ada ulasan.</div>
            <?php endif; ?>
          </div>
        </div>
        <?php if (isset($_SESSION['user_id']) && $pendingUlasan): ?>
        <div class="card card-modern card-modern--amber mt-4">
          <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-circle-exclamation"></i><span>Menunggu Persetujuan</span></div>
          <div class="card-body">
            <div class="list-group list-group-flush">
              <?php foreach ($pendingUlasan as $pu): ?>
              <div class="list-group-item px-0">
                <div class="d-flex justify-content-between align-items-center">
                  <div class="fw-semibold"><?php echo esc($pu['nama'] ?: 'Anonim'); ?><?php if ($pu['sekolah']): ?> • <span class="text-muted"><?php echo esc($pu['sekolah']); ?></span><?php endif; ?></div>
                  <div class="text-warning" aria-label="Rating"><?php echo str_repeat('★', (int)$pu['rating']); ?><span class="text-muted"><?php echo str_repeat('☆', 5-(int)$pu['rating']); ?></span></div>
                </div>
                <div class="mt-1"><?php echo nl2br(esc($pu['pesan'])); ?></div>
                <div class="d-flex gap-2 mt-2">
                  <form method="post">
                    <input type="hidden" name="form" value="approve_ulasan">
                    <input type="hidden" name="id" value="<?php echo (int)$pu['id']; ?>">
                    <button class="btn btn-success btn-sm"><i class="fa-solid fa-check me-1"></i>Setujui</button>
                  </form>
                  <form method="post" onsubmit="return confirm('Hapus ulasan ini?');">
                    <input type="hidden" name="form" value="delete_ulasan">
                    <input type="hidden" name="id" value="<?php echo (int)$pu['id']; ?>">
                    <button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash me-1"></i>Hapus</button>
                  </form>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__.'/includes/footer.php'; ?>
