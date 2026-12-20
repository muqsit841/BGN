<?php
require_once __DIR__.'/includes/auth.php';
$pdo = db();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? 'Office');
    $lat = $_POST['lat'] !== '' ? floatval($_POST['lat']) : null;
    $lng = $_POST['lng'] !== '' ? floatval($_POST['lng']) : null;
    $radius = (int)($_POST['radius_m'] ?? 0);
    $stmt = $pdo->prepare("UPDATE office_settings SET name=?, lat=?, lng=?, radius_m=? WHERE id=1");
    $stmt->execute([$name,$lat,$lng,$radius]);
    $msg = 'Pengaturan diperbarui';
}
$row = $pdo->query("SELECT * FROM office_settings WHERE id=1")->fetch();
include __DIR__.'/includes/header.php';
include __DIR__.'/includes/sidebar.php';
?>
<h1>Pengaturan Kantor</h1>
<?php if ($msg): ?><div class="alert alert-success"><?php echo esc($msg); ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card card-modern card-modern--amber">
      <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-gear"></i><span>Form Pengaturan</span></div>
      <div class="card-body">
        <form method="post" class="row g-3">
          <div class="col-12">
            <label class="form-label">Nama Kantor</label>
            <input name="name" class="form-control" value="<?php echo esc($row['name'] ?? 'Office'); ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Latitude</label>
            <input id="lat" name="lat" class="form-control" value="<?php echo esc($row['lat']); ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Longitude</label>
            <input id="lng" name="lng" class="form-control" value="<?php echo esc($row['lng']); ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Radius (meter)</label>
            <input id="radius_m" type="number" min="0" name="radius_m" class="form-control" value="<?php echo esc($row['radius_m']); ?>">
          </div>
          <div class="col-12">
            <button class="btn btn-gold"><i class="fa fa-save me-2"></i>Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card card-modern card-modern--cyan">
      <div class="card-header d-flex align-items-center gap-2"><i class="fa-solid fa-location-dot"></i><span>Peta Lokasi</span></div>
      <div class="card-body">
        <div id="map" style="height:380px;border-radius:8px;overflow:hidden"></div>
      </div>
    </div>
  </div>
  </div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="" crossorigin=""></script>
<script>
(function(){
  const latI = document.getElementById('lat');
  const lngI = document.getElementById('lng');
  const rI = document.getElementById('radius_m');
  const lat = parseFloat(latI.value) || 0;
  const lng = parseFloat(lngI.value) || 0;
  const r = parseInt(rI.value||'0',10);
  const center = (lat||lng) ? [lat,lng] : [0,0];
  const map = L.map('map').setView(center, (lat||lng)?16:2);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19}).addTo(map);
  let marker = null;
  let circle = null;
  function draw(){
    const la = parseFloat(latI.value);
    const lo = parseFloat(lngI.value);
    const ra = parseInt(rI.value||'0',10);
    if (!isNaN(la) && !isNaN(lo)) {
      if (!marker) { marker = L.marker([la,lo]).addTo(map); } else { marker.setLatLng([la,lo]); }
      if (circle) { map.removeLayer(circle); circle=null; }
      if (ra>0) { circle = L.circle([la,lo], {radius: ra, color:'#0d6efd'}).addTo(map); }
      map.setView([la,lo], 16);
    }
  }
  map.on('click', function(e){ latI.value = e.latlng.lat.toFixed(6); lngI.value = e.latlng.lng.toFixed(6); draw(); });
  latI.addEventListener('change', draw);
  lngI.addEventListener('change', draw);
  rI.addEventListener('change', draw);
  draw();
})();
</script>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
