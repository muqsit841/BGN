<?php
require_once __DIR__.'/includes/auth.php';
$pdo = db();
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$dayKey = date('D', strtotime($tanggal));
$hariMap = ['Mon'=>'Senin','Tue'=>'Selasa','Wed'=>'Rabu','Thu'=>'Kamis','Fri'=>'Jumat','Sat'=>'Sabtu','Sun'=>'Minggu'];
$hari = $hariMap[$dayKey] ?? 'Senin';
$stmt = $pdo->prepare("SELECT k.id,k.nama,k.bagian,a.status FROM karyawan k LEFT JOIN absensi a ON a.karyawan_id=k.id AND a.tanggal=? ORDER BY k.nama ASC");
$stmt->execute([$tanggal]);
$rows = $stmt->fetchAll();
// Ambil jadwal by prioritas
$defStmt = $pdo->prepare("SELECT jam_masuk,jam_pulang,keterangan FROM jadwal_masuk WHERE hari=?");
$defStmt->execute([$hari]);
$defRow = $defStmt->fetch();
$bagianStmt = $pdo->prepare("SELECT bagian,jam_masuk,jam_pulang,keterangan FROM jadwal_bagian WHERE hari=?");
$bagianStmt->execute([$hari]);
$byBagian = [];
foreach ($bagianStmt as $br) { $byBagian[$br['bagian']] = $br; }
$karStmt = $pdo->prepare("SELECT karyawan_id,jam_masuk,jam_pulang,keterangan FROM jadwal_karyawan WHERE hari=?");
$karStmt->execute([$hari]);
$byKar = [];
foreach ($karStmt as $kr) { $byKar[(int)$kr['karyawan_id']] = $kr; }
$ckStmt = $pdo->prepare("SELECT karyawan_id,tipe,waktu FROM checkins WHERE tanggal=?");
$ckStmt->execute([$tanggal]);
$inTimes = []; $outTimes = [];
foreach ($ckStmt as $c) {
    $tid = (int)$c['karyawan_id'];
    $t = substr($c['waktu'], 11, 5);
    if ($c['tipe'] === 'IN') $inTimes[$tid] = $t;
    if ($c['tipe'] === 'OUT') $outTimes[$tid] = $t;
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cetak Monitoring</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body onload="window.print()">
<div class="container py-4">
    <h1 class="h5 mb-3">Monitoring Kehadiran <?php echo htmlspecialchars($tanggal,ENT_QUOTES); ?></h1>
    <table class="table table-bordered table-sm">
        <thead class="table-light">
            <tr>
                <th>Id</th>
                <th>Nama</th>
                <th>Bagian</th>
                <th>Jadwal</th>
                <th>Masuk</th>
                <th>Pulang</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): 
                $sid = (int)$r['id'];
                $src = 'Default'; $rowJ = $defRow;
                if (isset($byKar[$sid])) { $rowJ = $byKar[$sid]; $src = 'Karyawan'; }
                elseif (isset($byBagian[$r['bagian']])) { $rowJ = $byBagian[$r['bagian']]; $src = 'Bagian'; }
                $jadwalText = $rowJ ? substr($rowJ['jam_masuk'],0,5).' - '.substr($rowJ['jam_pulang'],0,5) : '-';
                $status = $r['status'] ?? '';
                if ($status === '' && $rowJ) { $status = 'Tidak Hadir'; }
                $tIn = $inTimes[$sid] ?? '';
                $tOut = $outTimes[$sid] ?? '';
                $auto = [];
                if ($tIn) $auto[] = 'Masuk';
                if ($tOut) $auto[] = 'Pulang';
                $ket = $status;
                if (!empty($auto)) { $ket .= ' - '.implode(', ', $auto); }
            ?>
            <tr>
                <td><?php echo $sid; ?></td>
                <td><?php echo esc($r['nama']); ?></td>
                <td><?php echo esc($r['bagian']); ?></td>
                <td><?php echo $rowJ ? esc($jadwalText.' ('.$src.')') : '-'; ?></td>
                <td><?php echo $tIn ? esc($tIn) : '-'; ?></td>
                <td><?php echo $tOut ? esc($tOut) : '-'; ?></td>
                <td><?php echo esc($ket); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
