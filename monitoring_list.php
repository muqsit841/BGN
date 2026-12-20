<?php
require_once __DIR__.'/includes/auth.php';
$pdo = db();
$today = $_GET['tanggal'] ?? date('Y-m-d');
$dayKey = date('D', strtotime($today));
$hariMap = ['Mon'=>'Senin','Tue'=>'Selasa','Wed'=>'Rabu','Thu'=>'Kamis','Fri'=>'Jumat','Sat'=>'Sabtu','Sun'=>'Minggu'];
$hari = $hariMap[$dayKey] ?? 'Senin';
$karyawan = $pdo->query("SELECT id,nama,bagian FROM karyawan ORDER BY nama ASC")->fetchAll();
// Prefetch jadwal sesuai prioritas: karyawan > bagian > default
$def = $pdo->prepare("SELECT jam_masuk,jam_pulang,keterangan FROM jadwal_masuk WHERE hari=?");
$def->execute([$hari]);
$defRow = $def->fetch();
$bagianStmt = $pdo->prepare("SELECT bagian,jam_masuk,jam_pulang,keterangan FROM jadwal_bagian WHERE hari=?");
$bagianStmt->execute([$hari]);
$byBagian = [];
foreach ($bagianStmt as $br) { $byBagian[$br['bagian']] = $br; }
$karStmt = $pdo->prepare("SELECT karyawan_id,jam_masuk,jam_pulang,keterangan FROM jadwal_karyawan WHERE hari=?");
$karStmt->execute([$hari]);
$byKar = [];
foreach ($karStmt as $kr) { $byKar[(int)$kr['karyawan_id']] = $kr; }
$map = [];
$stmt = $pdo->prepare("SELECT karyawan_id,status FROM absensi WHERE tanggal=?");
$stmt->execute([$today]);
foreach ($stmt as $r) $map[(int)$r['karyawan_id']] = $r['status'];
$ckStmt = $pdo->prepare("SELECT karyawan_id,tipe,waktu FROM checkins WHERE tanggal=?");
$ckStmt->execute([$today]);
$inTimes = []; $outTimes = [];
foreach ($ckStmt as $c) {
    $tid = (int)$c['karyawan_id'];
    $t = substr($c['waktu'], 11, 5);
    if ($c['tipe'] === 'IN') $inTimes[$tid] = $t;
    if ($c['tipe'] === 'OUT') $outTimes[$tid] = $t;
}
include __DIR__.'/includes/header.php';
include __DIR__.'/includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Monitoring Karyawan</h1>
    <div>
        <a class="btn btn-outline-secondary" href="/bgn/monitoring_print.php?tanggal=<?php echo esc($today); ?>" target="_blank"><i class="fa fa-print me-2"></i>Cetak Monitoring</a>
    </div>
</div>
<form method="get" class="row g-2 mb-3">
    <div class="col-auto">
        <input type="date" name="tanggal" class="form-control" value="<?php echo esc($today); ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-secondary">Terapkan</button>
    </div>
</form>
<div class="card card-modern card-modern--navy">
        <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-calendar-check"></i><span>Monitoring Karyawan</span></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Id</th>
                        <th>Nama</th>
                        <th>Bagian</th>
                        <th>Jadwal</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th style="width:220px">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($karyawan as $r): 
                        $sid = (int)$r['id']; 
                        $st = $map[$sid] ?? ''; 
                        $src = 'Default';
                        if (isset($byKar[$sid])) {
                            $row = $byKar[$sid]; $src = 'Karyawan';
                        } elseif (isset($byBagian[$r['bagian']])) {
                            $row = $byBagian[$r['bagian']]; $src = 'Bagian';
                        } else { 
                            $row = $defRow; $src = 'Default';
                        }
                        if ($st === '' && $row) { $st = 'Tidak Hadir'; }
                        $jadwalText = $row ? substr($row['jam_masuk'],0,5).' - '.substr($row['jam_pulang'],0,5) : '-';
                        $tIn = $inTimes[$sid] ?? '';
                        $tOut = $outTimes[$sid] ?? '';
                        $autoTag = [];
                        if ($tIn) $autoTag[] = 'Masuk';
                        if ($tOut) $autoTag[] = 'Pulang';
                        $ket = $st;
                        if (!empty($autoTag)) { $ket .= ' - '.implode(', ', $autoTag); }
                    ?>
                    <tr>
                        <td><?php echo $sid; ?></td>
                        <td><?php echo esc($r['nama']); ?></td>
                        <td><?php echo esc($r['bagian']); ?></td>
                        <td>
                            <?php if ($row): ?>
                                <span class="badge bg-secondary me-2"><?php echo esc($src); ?></span>
                                <span><?php echo esc($jadwalText); ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $tIn ? esc($tIn) : '<span class="text-muted">-</span>'; ?></td>
                        <td><?php echo $tOut ? esc($tOut) : '<span class="text-muted">-</span>'; ?></td>
                        <td>
                            <?php echo esc($ket); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$karyawan): ?>
                    <tr><td colspan="7" class="text-center text-muted">Tidak ada data</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
