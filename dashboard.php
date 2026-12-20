<?php
require_once __DIR__.'/includes/auth.php';
$pdo = db();
$total = $pdo->query("SELECT COUNT(*) FROM karyawan")->fetchColumn();
$today = date('Y-m-d');
$statusCounts = ['Hadir'=>0,'Tidak Hadir'=>0,'Izin'=>0,'Sakit'=>0];
$stmt = $pdo->prepare("SELECT status, COUNT(*) c FROM absensi WHERE tanggal=? GROUP BY status");
$stmt->execute([$today]);
foreach ($stmt as $r) $statusCounts[$r['status']] = (int)$r['c'];
$office = $pdo->query("SELECT name,lat,lng,radius_m FROM office_settings WHERE id=1")->fetch();
include __DIR__.'/includes/header.php';
include __DIR__.'/includes/sidebar.php';
?>
<h1>Dashboard</h1>
<div class="row g-3">
    <div class="col-md-3">
        <div class="card stat-modern stat-navy">
            <div class="card-body">
                <div>
                    <div class="label">Total Karyawan</div>
                    <div class="value"><?php echo (int)$total; ?></div>
                </div>
                <div class="icon-wrap"><i class="fa-solid fa-users"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-modern stat-green">
            <div class="card-body">
                <div>
                    <div class="label">Hadir</div>
                    <div class="value"><?php echo (int)$statusCounts['Hadir']; ?></div>
                </div>
                <div class="icon-wrap"><i class="fa-solid fa-user-check"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-modern stat-red">
            <div class="card-body">
                <div>
                    <div class="label">Tidak Hadir</div>
                    <div class="value"><?php echo (int)$statusCounts['Tidak Hadir']; ?></div>
                </div>
                <div class="icon-wrap"><i class="fa-solid fa-user-xmark"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-modern stat-amber">
            <div class="card-body">
                <div>
                    <div class="label">Izin</div>
                    <div class="value"><?php echo (int)$statusCounts['Izin']; ?></div>
                </div>
                <div class="icon-wrap"><i class="fa-solid fa-file-lines"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-modern stat-cyan">
            <div class="card-body">
                <div>
                    <div class="label">Sakit</div>
                    <div class="value"><?php echo (int)$statusCounts['Sakit']; ?></div>
                </div>
                <div class="icon-wrap"><i class="fa-solid fa-notes-medical"></i></div>
            </div>
        </div>
    </div>
</div>
<div class="card mt-4 shadow-sm">
    <div class="card-header">Grafik Kehadiran Hari Ini</div>
    <div class="card-body">
        <canvas id="chart"></canvas>
    </div>
</div>
<div class="card mt-4 shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Lokasi Kantor</span>
        <?php if ($office && $office['name']): ?><span class="small text-muted"><?php echo esc($office['name']); ?></span><?php endif; ?>
    </div>
    <div class="card-body">
        <?php if ($office && $office['lat'] !== null && $office['lng'] !== null): ?>
            <div id="officeMap" style="height:340px;border-radius:8px;overflow:hidden"></div>
        <?php else: ?>
            <div class="alert alert-warning mb-0">Koordinat kantor belum diatur. Atur di <a href="/bgn/office_settings.php">Pengaturan Kantor</a>.</div>
        <?php endif; ?>
    </div>
</div>
<script>
const ctx=document.getElementById('chart');
if(ctx){
 new Chart(ctx,{type:'doughnut',data:{labels:['Hadir','Tidak Hadir','Izin','Sakit'],datasets:[{data:[<?php echo (int)$statusCounts['Hadir']; ?>,<?php echo (int)$statusCounts['Tidak Hadir']; ?>,<?php echo (int)$statusCounts['Izin']; ?>,<?php echo (int)$statusCounts['Sakit']; ?>],backgroundColor:['#198754','#dc3545','#ffc107','#0dcaf0']}]},options:{plugins:{legend:{position:'bottom'}}}});
}
</script>
<?php if ($office && $office['lat'] !== null && $office['lng'] !== null): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function(){
  const lat = parseFloat('<?php echo $office['lat']; ?>');
  const lng = parseFloat('<?php echo $office['lng']; ?>');
  const r = parseInt('<?php echo (int)$office['radius_m']; ?>',10);
  const map = L.map('officeMap').setView([lat,lng], 16);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19}).addTo(map);
  L.marker([lat,lng]).addTo(map).bindPopup('<?php echo esc($office['name'] ?? "Office"); ?>');
  if (r>0) { L.circle([lat,lng],{radius:r,color:'#0d6efd'}).addTo(map); }
})();
</script>
<?php endif; ?>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
