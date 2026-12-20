<?php
require_once __DIR__.'/includes/auth.php';
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid = (int)($_POST['sekolah_id'] ?? 0);
    $jumlah = isset($_POST['jumlah_ompreng']) ? max(0, (int)$_POST['jumlah_ompreng']) : null;
    $status = $_POST['status'] ?? null;
    $jadwal = $_POST['jadwal_wita'] ?? null;
    if ($sid > 0) {
        $set = [];
        $vals = [];
        if ($jumlah !== null) { $set[] = "jumlah_ompreng=?"; $vals[] = $jumlah; }
        if ($status !== null && in_array($status, ['Proses','Dikirim','Sampai'], true)) { $set[] = "status=?"; $vals[] = $status; }
        if ($jadwal !== null) {
            $jadwal = trim($jadwal);
            if ($jadwal === '') { $set[] = "jadwal_wita=NULL"; }
            else if (preg_match('/^(2[0-3]|[01]\d):([0-5]\d)$/', $jadwal)) { $set[] = "jadwal_wita=?"; $vals[] = $jadwal.':00'; }
        }
        if ($set) {
            $vals[] = $sid;
            $stmt = $pdo->prepare("UPDATE penyaluran_mbg SET ".implode(', ',$set)." WHERE sekolah_id=?");
            $stmt->execute($vals);
        }
    }
    header('Location: /bgn/penyaluran_mbg.php?ok=1');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $pdo->exec("INSERT IGNORE INTO penyaluran_mbg(sekolah_id) SELECT id FROM sekolah_mbg");
}
$q = trim($_GET['q'] ?? '');
$fstatus = $_GET['fstatus'] ?? '';
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$ppAllowed = [10,20,50,100];
$perPage = (int)($_GET['pp'] ?? 10);
if (!in_array($perPage, $ppAllowed, true)) $perPage = 10;
$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(s.nama LIKE ? OR s.alamat LIKE ?)";
    $like = "%$q%";
    $params[] = $like; $params[] = $like;
}
if (in_array($fstatus, ['Proses','Dikirim','Sampai'], true)) {
    if ($fstatus === 'Proses') {
        $where[] = "(p.status IS NULL OR p.status='Proses')";
    } else {
        $where[] = "p.status = ?";
        $params[] = $fstatus;
    }
}
$countSql = "SELECT COUNT(*) FROM sekolah_mbg s LEFT JOIN penyaluran_mbg p ON p.sekolah_id=s.id";
if ($where) $countSql .= " WHERE ".implode(' AND ', $where);
$stc = $pdo->prepare($countSql);
$stc->execute($params);
$total = (int)$stc->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;
$sql = "SELECT s.id AS sekolah_id, s.nama, s.alamat, COALESCE(p.jumlah_ompreng,0) AS jumlah_ompreng, COALESCE(p.status,'Proses') AS status, p.jadwal_wita FROM sekolah_mbg s LEFT JOIN penyaluran_mbg p ON p.sekolah_id=s.id";
if ($where) $sql .= " WHERE ".implode(' AND ', $where);
$sql .= " ORDER BY s.created_at DESC LIMIT ".$perPage." OFFSET ".$offset;
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();
include __DIR__.'/includes/header.php';
include __DIR__.'/includes/sidebar.php';
?>
<h1>Penyaluran MBG</h1>
<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success">Berhasil disimpan</div><?php endif; ?>
<form method="get" class="row g-2 mb-3">
  <div class="col-sm-6 col-md-5 col-lg-4">
    <input type="text" name="q" class="form-control" placeholder="Cari nama/alamat sekolah" value="<?php echo esc($q); ?>">
  </div>
  <div class="col-sm-4 col-md-3 col-lg-3">
    <select name="fstatus" class="form-select">
      <option value="">Semua Status</option>
      <option value="Proses" <?php echo $fstatus==='Proses'?'selected':''; ?>>Proses</option>
      <option value="Dikirim" <?php echo $fstatus==='Dikirim'?'selected':''; ?>>Dikirim</option>
      <option value="Sampai" <?php echo $fstatus==='Sampai'?'selected':''; ?>>Sampai</option>
    </select>
  </div>
  <div class="col-sm-2 col-md-2 col-lg-2">
    <select name="pp" class="form-select">
      <?php foreach ([10,20,50,100] as $pp): ?>
        <option value="<?php echo $pp; ?>" <?php echo $perPage===$pp?'selected':''; ?>><?php echo $pp; ?>/hal</option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-auto">
    <button class="btn btn-secondary">Filter</button>
  </div>
  <div class="col-auto">
    <a href="/bgn/penyaluran_mbg.php" class="btn btn-outline-secondary">Reset</a>
  </div>
</form>
<div class="card card-modern card-modern--cyan">
  <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-truck"></i><span>Daftar Penyaluran</span></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Nama Sekolah</th>
          <th>Alamat Sekolah</th>
          <th>Jumlah Ompreng</th>
          <th>Jadwal Pengiriman (WITA)</th>
          <th>Status Penyaluran</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo esc($r['nama']); ?></td>
          <td><?php echo esc($r['alamat']); ?></td>
          <td>
            <?php $fid = 'fm'.(int)$r['sekolah_id']; ?>
            <form id="<?php echo $fid; ?>" method="post" class="d-none">
              <input type="hidden" name="sekolah_id" value="<?php echo (int)$r['sekolah_id']; ?>">
            </form>
            <div class="d-flex align-items-center gap-2">
              <input form="<?php echo $fid; ?>" type="number" name="jumlah_ompreng" min="0" step="1" value="<?php echo (int)$r['jumlah_ompreng']; ?>" class="form-control form-control-sm" style="max-width:120px">
            </div>
          </td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <?php
                $t = $r['jadwal_wita'] ?? null;
                $tval = '';
                if ($t) {
                  // $t like HH:MM:SS
                  $tval = substr($t, 0, 5);
                }
              ?>
              <input form="<?php echo $fid; ?>" type="time" name="jadwal_wita" step="60" value="<?php echo esc($tval); ?>" class="form-control form-control-sm" style="max-width:130px">
              <?php if ($tval): ?>
                <span class="text-muted small">WITA</span>
              <?php endif; ?>
            </div>
          </td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <?php $cls = ($r['status']=='Sampai'?'bg-success':($r['status']=='Dikirim'?'bg-info text-dark':'bg-secondary')); ?>
              <span class="badge <?php echo $cls; ?>"><?php echo esc($r['status']); ?></span>
              <select form="<?php echo $fid; ?>" name="status" class="form-select form-select-sm" style="max-width:160px">
                <option <?php echo $r['status']=='Proses'?'selected':''; ?>>Proses</option>
                <option <?php echo $r['status']=='Dikirim'?'selected':''; ?>>Dikirim</option>
                <option <?php echo $r['status']=='Sampai'?'selected':''; ?>>Sampai</option>
              </select>
              <button form="<?php echo $fid; ?>" type="submit" class="btn btn-sm btn-gold" data-fmid="<?php echo $fid; ?>"><i class="fa fa-save me-1"></i>Simpan</button>
            </div>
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
<div class="d-flex flex-wrap justify-content-between align-items-center mt-3">
  <div class="small text-muted">Total: <?php echo (int)$total; ?> data • Halaman <?php echo (int)$page; ?> dari <?php echo (int)$totalPages; ?> • Per halaman <?php echo (int)$perPage; ?></div>
  <nav>
    <ul class="pagination pagination-sm mb-0">
      <?php
      $qsBase = $_GET; unset($qsBase['page']); $qs = http_build_query($qsBase);
      $prev = $page > 1 ? $page - 1 : 1;
      $next = $page < $totalPages ? $page + 1 : $totalPages;
      ?>
      <li class="page-item <?php echo $page<=1?'disabled':''; ?>">
        <a class="page-link" href="/bgn/penyaluran_mbg.php?<?php echo $qs.($qs? '&':''); ?>page=<?php echo (int)$prev; ?>">Prev</a>
      </li>
      <li class="page-item active"><span class="page-link"><?php echo (int)$page; ?></span></li>
      <li class="page-item <?php echo $page>=$totalPages?'disabled':''; ?>">
        <a class="page-link" href="/bgn/penyaluran_mbg.php?<?php echo $qs.($qs? '&':''); ?>page=<?php echo (int)$next; ?>">Next</a>
      </li>
    </ul>
  </nav>
</main>
<script>
document.addEventListener('DOMContentLoaded', function(){
  document.querySelectorAll('input[name="jumlah_ompreng"]').forEach(function(inp){
    inp.addEventListener('input', function(){
      var v = parseInt(inp.value || '0', 10);
      if (isNaN(v) || v < 0) inp.value = 0;
    });
  });
  document.querySelectorAll('select[name="status"]').forEach(function(sel){
    var badge = sel.closest('td').querySelector('span.badge');
    var apply = function(){
      var val = sel.value;
      var cls = (val==='Sampai'?'badge bg-success':(val==='Dikirim'?'badge bg-info text-dark':'badge bg-secondary'));
      badge.className = cls;
      badge.textContent = val;
    };
    sel.addEventListener('change', apply);
  });
  document.querySelectorAll('button[data-fmid]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var fid = btn.getAttribute('data-fmid');
      var num = document.querySelector('input[form="'+fid+'"][name="jumlah_ompreng"]');
      if (num) {
        var v = parseInt(num.value || '0', 10);
        if (isNaN(v) || v < 0) num.value = 0;
      }
      btn.disabled = true;
      btn.dataset.orig = btn.innerHTML;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...';
      setTimeout(function(){ btn.disabled = true; }, 0);
    });
  });
});
</script>
<?php include __DIR__.'/includes/footer.php'; ?>
