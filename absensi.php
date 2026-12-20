<?php
require_once __DIR__.'/../includes/k_auth.php';
$pdo = db();
$today = $_GET['tanggal'] ?? date('Y-m-d');
$dayKey = date('D', strtotime($today));
$hariMap = ['Mon'=>'Senin','Tue'=>'Selasa','Wed'=>'Rabu','Thu'=>'Kamis','Fri'=>'Jumat','Sat'=>'Sabtu','Sun'=>'Minggu'];
$hari = $hariMap[$dayKey] ?? 'Senin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'checkin' || $action === 'checkout') {
        $lat = isset($_POST['lat']) ? floatval($_POST['lat']) : null;
        $lng = isset($_POST['lng']) ? floatval($_POST['lng']) : null;
        $dataUrl = $_POST['selfie'] ?? '';
        $ok = false; $valid = 0; $reason = null; $fotoRel = null; $tipe = ($action === 'checkin' ? 'IN' : 'OUT');
        // jadwal window
        $defRow = $pdo->prepare("SELECT jam_masuk,jam_pulang FROM jadwal_masuk WHERE hari=?"); $defRow->execute([$hari]); $defRow = $defRow->fetch();
        $bagRow = $pdo->prepare("SELECT jam_masuk,jam_pulang FROM jadwal_bagian WHERE bagian=? AND hari=?"); $bagRow->execute([$currentKaryawan['bagian'],$hari]); $bagRow = $bagRow->fetch();
        $karRow = $pdo->prepare("SELECT jam_masuk,jam_pulang FROM jadwal_karyawan WHERE karyawan_id=? AND hari=?"); $karRow->execute([$currentKaryawan['id'],$hari]); $karRow = $karRow->fetch();
        $use = $karRow ?: ($bagRow ?: $defRow);
        if (!$use) { $reason = 'Tidak ada jadwal'; }
        // decode selfie
        if (!$reason) {
            if (preg_match('#^data:image/(png|jpeg|jpg|webp);base64,#', $dataUrl, $m)) {
                $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
                $raw = base64_decode(substr($dataUrl, strpos($dataUrl, ',')+1));
                if ($raw !== false && strlen($raw) <= 3*1024*1024) {
                    $dir = __DIR__.'/../uploads/checkin';
                    if (!is_dir($dir)) @mkdir($dir,0775,true);
                    $fname = 'chk_'.$currentKaryawan['id'].'_'.date('Ymd_His').'_'.bin2hex(random_bytes(3)).'.'.$ext;
                    file_put_contents($dir.'/'.$fname, $raw);
                    $fotoRel = 'uploads/checkin/'.$fname;
                    $ok = true;
                } else { $reason = 'Gambar tidak valid/terlalu besar'; }
            } else { $reason = 'Format gambar tidak valid'; }
        }
        // office geofence
        if ($ok) {
            $ofs = $pdo->query("SELECT lat,lng,radius_m FROM office_settings WHERE id=1")->fetch();
            if (!empty($ofs['radius_m']) && $ofs['radius_m'] > 0 && $ofs['lat'] !== null && $ofs['lng'] !== null && $lat !== null && $lng !== null) {
                $R = 6371000;
                $phi1 = deg2rad(floatval($ofs['lat'])); $phi2 = deg2rad($lat);
                $dphi = deg2rad($lat - floatval($ofs['lat']));
                $dl = deg2rad($lng - floatval($ofs['lng']));
                $a = sin($dphi/2)**2 + cos($phi1)*cos($phi2)*sin($dl/2)**2;
                $c = 2 * atan2(sqrt($a), sqrt(1-$a));
                $dist = $R * $c;
                if ($dist > floatval($ofs['radius_m'])) { $valid = 0; $reason = 'Di luar area kantor'; }
            }
        }
        // validate time window and lateness/early
        if ($ok && $use && $reason === null) {
            $now = new DateTime('now');
            if ($tipe === 'IN') {
                $start = (new DateTime($today.' '.$use['jam_masuk']))->modify('-30 minutes');
                $end = (new DateTime($today.' '.$use['jam_masuk']))->modify('+120 minutes');
                if ($now >= $start && $now <= $end) {
                    $valid = 1;
                    $lateLimit = (new DateTime($today.' '.$use['jam_masuk']))->modify('+15 minutes');
                    if ($now > $lateLimit) { $reason = 'Terlambat'; }
                } else { $valid = 0; $reason = 'Di luar jam check-in'; }
            } else { // OUT
                $start = (new DateTime($today.' '.$use['jam_pulang']))->modify('-60 minutes');
                $end = (new DateTime($today.' '.$use['jam_pulang']))->modify('+180 minutes');
                if ($now >= $start && $now <= $end) {
                    $valid = 1;
                    $earlyLimit = (new DateTime($today.' '.$use['jam_pulang']))->modify('-15 minutes');
                    if ($now < $earlyLimit) { $reason = 'Pulang cepat'; }
                } else { $valid = 0; $reason = 'Di luar jam check-out'; }
            }
        }
        if ($ok) {
            $stmt = $pdo->prepare("INSERT INTO checkins(karyawan_id,tanggal,foto,lat,lng,valid,reason,tipe) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE foto=VALUES(foto), lat=VALUES(lat), lng=VALUES(lng), valid=VALUES(valid), reason=VALUES(reason), waktu=CURRENT_TIMESTAMP");
            $stmt->execute([$currentKaryawan['id'],$today,$fotoRel,$lat,$lng,$valid,$reason,$tipe]);
            if ($valid && $tipe === 'IN') {
                $stmt = $pdo->prepare("INSERT INTO absensi(karyawan_id,tanggal,status) VALUES(?,?,?) ON DUPLICATE KEY UPDATE status='Hadir'");
                $stmt->execute([$currentKaryawan['id'],$today,'Hadir']);
            }
        }
        header('Location: /bgn/karyawan/absensi.php?tanggal='.$today);
        exit;
    } else {
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['Hadir','Tidak Hadir','Izin','Sakit'])) {
            $stmt = $pdo->prepare("INSERT INTO absensi(karyawan_id,tanggal,status) VALUES(?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status)");
            $stmt->execute([$currentKaryawan['id'],$today,$status]);
        }
        header('Location: /bgn/karyawan/absensi.php?tanggal='.$today);
        exit;
    }
}
// status hari ini
$stmt = $pdo->prepare("SELECT status FROM absensi WHERE karyawan_id=? AND tanggal=?");
$stmt->execute([$currentKaryawan['id'],$today]);
$currentStatus = $stmt->fetchColumn() ?: '';
// jadwal prioritas
$defStmt = $pdo->prepare("SELECT jam_masuk,jam_pulang,keterangan FROM jadwal_masuk WHERE hari=?");
$defStmt->execute([$hari]); $defRow = $defStmt->fetch();
$bagStmt = $pdo->prepare("SELECT jam_masuk,jam_pulang,keterangan FROM jadwal_bagian WHERE bagian=? AND hari=?");
$bagStmt->execute([$currentKaryawan['bagian'],$hari]); $bagRow = $bagStmt->fetch();
$karStmt = $pdo->prepare("SELECT jam_masuk,jam_pulang,keterangan FROM jadwal_karyawan WHERE karyawan_id=? AND hari=?");
$karStmt->execute([$currentKaryawan['id'],$hari]); $karRow = $karStmt->fetch();
$src = 'Default'; $jadwal = $defRow;
if ($karRow) { $src = 'Karyawan'; $jadwal = $karRow; }
elseif ($bagRow) { $src = 'Bagian'; $jadwal = $bagRow; }
// check-in/out hari ini
$ckIn = $pdo->prepare("SELECT * FROM checkins WHERE karyawan_id=? AND tanggal=? AND tipe='IN'");
$ckIn->execute([$currentKaryawan['id'],$today]);
$checkinIn = $ckIn->fetch();
$ckOut = $pdo->prepare("SELECT * FROM checkins WHERE karyawan_id=? AND tanggal=? AND tipe='OUT'");
$ckOut->execute([$currentKaryawan['id'],$today]);
$checkinOut = $ckOut->fetch();
$office = $pdo->query("SELECT name,lat,lng,radius_m FROM office_settings WHERE id=1")->fetch();
include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/k_sidebar.php';
?>
<h1>Absensi</h1>
<form method="get" class="row g-2 mb-3">
  <div class="col-auto"><input type="date" name="tanggal" class="form-control" value="<?php echo esc($today); ?>"></div>
  <div class="col-auto"><button class="btn btn-secondary">Terapkan</button></div>
  <div class="col-auto align-self-center small ms-2">Hari: <strong><?php echo esc($hari); ?></strong></div>
  <?php if ($jadwal): ?>
  <div class="col-12 mt-2">
    <span class="badge bg-secondary me-2"><?php echo esc($src); ?></span>
    <span>Jadwal: <strong><?php echo esc(substr($jadwal['jam_masuk'],0,5).' - '.substr($jadwal['jam_pulang'],0,5)); ?></strong> (<?php echo esc($jadwal['keterangan']); ?>)</span>
  </div>
  <?php endif; ?>
</form>
<div class="card shadow-sm">
  <div class="card-body">
    <div class="border rounded p-3 mb-3">
      <div class="mb-2 fw-semibold">Selfie</div>
      <?php if ($checkinIn || $checkinOut): ?>
        <div class="d-flex flex-wrap align-items-center gap-4">
          <div>
            <div class="small mb-1">Masuk</div>
            <?php if ($checkinIn): ?>
              <img src="/bgn/<?php echo esc($checkinIn['foto']); ?>" style="width:120px;height:120px;object-fit:cover;border-radius:8px" alt="IN">
            <?php else: ?>
              <div class="text-muted">Belum</div>
            <?php endif; ?>
          </div>
          <div>
            <div class="small mb-1">Pulang</div>
            <?php if ($checkinOut): ?>
              <img src="/bgn/<?php echo esc($checkinOut['foto']); ?>" style="width:120px;height:120px;object-fit:cover;border-radius:8px" alt="OUT">
            <?php else: ?>
              <div class="text-muted">Belum</div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
      <?php if (!$checkinIn || !$checkinOut): ?>
      <div class="ratio ratio-4x3 mb-2 bg-light rounded overflow-hidden">
        <video id="cam" autoplay playsinline muted></video>
        <canvas id="snap" class="d-none"></canvas>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button id="btnCapture" class="btn btn-outline-secondary"><i class="fa fa-camera me-2"></i>Ambil Selfie</button>
        <button id="btnIn" class="btn btn-gold" disabled><i class="fa fa-sign-in-alt me-2"></i>Masuk</button>
        <button id="btnOut" class="btn btn-warning" disabled><i class="fa fa-sign-out-alt me-2"></i>Pulang</button>
      </div>
      <form id="formAct" method="post" class="d-none">
        <input type="hidden" name="action" id="actType" value="">
        <input type="hidden" name="selfie" id="selfieData">
        <input type="hidden" name="lat" id="lat">
        <input type="hidden" name="lng" id="lng">
      </form>
      <?php endif; ?>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-lg-6">
        <div class="border rounded p-3">
          <div class="small text-muted mb-1">Status Hari Ini</div>
          <div class="d-flex flex-wrap gap-3">
            <div>
              <div class="small">Masuk</div>
              <?php if ($checkinIn): ?>
                <div class="small">Waktu: <?php echo esc($checkinIn['waktu']); ?></div>
                <div class="small">Lokasi: <?php echo esc($checkinIn['lat'].', '.$checkinIn['lng']); ?></div>
                <div class="small">Validasi: <span class="badge <?php echo $checkinIn['valid']?'bg-success':'bg-danger'; ?>"><?php echo $checkinIn['valid']?'Valid':'Tidak Valid'; ?></span></div>
              <?php else: ?>
                <div class="text-muted small">Belum check-in</div>
              <?php endif; ?>
            </div>
            <div>
              <div class="small">Pulang</div>
              <?php if ($checkinOut): ?>
                <div class="small">Waktu: <?php echo esc($checkinOut['waktu']); ?></div>
                <div class="small">Lokasi: <?php echo esc($checkinOut['lat'].', '.$checkinOut['lng']); ?></div>
                <div class="small">Validasi: <span class="badge <?php echo $checkinOut['valid']?'bg-success':'bg-danger'; ?>"><?php echo $checkinOut['valid']?'Valid':'Tidak Valid'; ?></span></div>
              <?php else: ?>
                <div class="text-muted small">Belum check-out</div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="border rounded p-3">
          <div class="small text-muted mb-1">Koordinat Kantor</div>
          <?php if ($office && $office['lat'] !== null && $office['lng'] !== null): ?>
            <div class="small mb-1"><strong><?php echo esc($office['name']); ?></strong></div>
            <div class="small">Lat: <?php echo esc($office['lat']); ?>, Lng: <?php echo esc($office['lng']); ?></div>
            <div class="small">Radius: <?php echo esc((int)$office['radius_m']); ?> m</div>
            <div class="small"><a target="_blank" href="https://maps.google.com/?q=<?php echo esc($office['lat'].','.$office['lng']); ?>">Lihat peta</a></div>
          <?php else: ?>
            <div class="text-muted small">Belum diatur</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <form method="post" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label">Status Kehadiran</label>
        <select name="status" class="form-select">
          <option value="" <?php echo $currentStatus==''?'selected':''; ?>>- Pilih -</option>
          <option <?php echo $currentStatus=='Hadir'?'selected':''; ?>>Hadir</option>
          <option <?php echo $currentStatus=='Tidak Hadir'?'selected':''; ?>>Tidak Hadir</option>
          <option <?php echo $currentStatus=='Izin'?'selected':''; ?>>Izin</option>
          <option <?php echo $currentStatus=='Sakit'?'selected':''; ?>>Sakit</option>
        </select>
      </div>
      <div class="col-md-3">
        <button class="btn btn-gold mt-4"><i class="fa fa-save me-2"></i>Simpan</button>
      </div>
    </form>
  </div>
</div>
<script>
(async function(){
  const v = document.getElementById('cam');
  const c = document.getElementById('snap');
  const b = document.getElementById('btnCapture');
  const btnIn = document.getElementById('btnIn');
  const btnOut = document.getElementById('btnOut');
  const d = document.getElementById('selfieData');
  const latI = document.getElementById('lat');
  const lngI = document.getElementById('lng');
  const act = document.getElementById('actType');
  const form = document.getElementById('formAct');
  if (v) {
    try { v.srcObject = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio:false }); } catch(e){}
  }
  if (navigator.geolocation) navigator.geolocation.getCurrentPosition(p=>{ latI.value=p.coords.latitude.toFixed(6); lngI.value=p.coords.longitude.toFixed(6); });
  if (b) b.addEventListener('click', e=>{ e.preventDefault(); if(!v || !v.videoWidth) return; c.width=v.videoWidth; c.height=v.videoHeight; c.getContext('2d').drawImage(v,0,0); d.value=c.toDataURL('image/jpeg',0.85); if(btnIn) btnIn.disabled=false; if(btnOut) btnOut.disabled=false; });
  if (btnIn) btnIn.addEventListener('click', e=>{ e.preventDefault(); if(!d.value) return; act.value='checkin'; form.submit(); });
  if (btnOut) btnOut.addEventListener('click', e=>{ e.preventDefault(); if(!d.value) return; act.value='checkout'; form.submit(); });
})();
</script>
<div class="card card-modern card-modern--navy mt-3">
  <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-clock-rotate-left"></i><span>Riwayat 10 Hari Terakhir</span></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Tanggal</th><th>Hari</th><th>Status</th></tr></thead>
      <tbody>
        <?php
        $hist = $pdo->prepare("SELECT tanggal,status FROM absensi WHERE karyawan_id=? ORDER BY tanggal DESC LIMIT 10");
        $hist->execute([$currentKaryawan['id']]);
        foreach ($hist as $h):
          $d = $hariMap[date('D', strtotime($h['tanggal']))] ?? '';
        ?>
          <tr><td><?php echo esc($h['tanggal']); ?></td><td><?php echo esc($d); ?></td><td><?php echo esc($h['status']); ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</main>
<?php include __DIR__.'/../includes/footer.php'; ?>
