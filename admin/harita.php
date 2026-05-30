<?php
ob_start();
session_start();
require_once 'inc/config.php';
adminKontrol();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Arıza Haritası';
$mapsKey = h($ayar['maps_api_key'] ?? '');
$centerLat = $ayar['harita_lat'] ?? 36.587;
$centerLng = $ayar['harita_lng'] ?? 36.1647;
$zoom      = $ayar['harita_zoom'] ?? 13;

// Durum filtresi
$durumFilter = $_GET['durum'] ?? '';
$aciliyetFilter = $_GET['aciliyet'] ?? '';
$durumCond = $durumFilter ? "AND b.durum='".($baglanti->real_escape_string($durumFilter))."'" : '';
$aciliyetCond = $aciliyetFilter ? "AND b.aciliyet='".($baglanti->real_escape_string($aciliyetFilter))."'" : '';

$sonuc = $baglanti->query("
    SELECT b.id, b.baslik, b.durum, b.aciliyet, b.lat, b.lng, b.adres,
           k.kategori_adi, k.icon, k.renk
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id=k.id
    WHERE b.lat IS NOT NULL AND b.lat != 0 AND b.lat != '' $durumCond $aciliyetCond
    ORDER BY b.aciliyet ASC
");

$markers = [];
while ($r = $sonuc->fetch_assoc()) {
    $markers[] = [
        'id'       => $r['id'],
        'baslik'   => $r['baslik'],
        'durum'    => $r['durum'],
        'aciliyet' => $r['aciliyet'],
        'lat'      => floatval($r['lat']),
        'lng'      => floatval($r['lng']),
        'adres'    => $r['adres'] ?? '',
        'kategori' => $r['kategori_adi'] ?? 'Genel',
        'icon'     => $r['icon'] ?? 'fas fa-wrench',
        'renk'     => $r['renk'] ?? '#6b7280',
    ];
}
$markersJson = json_encode($markers, JSON_UNESCAPED_UNICODE);

$aciliyetRenkleri = ['acil'=>'#dc2626','yuksek'=>'#f59e0b','orta'=>'#3b82f6','dusuk'=>'#10b981'];

include 'inc/header.php';
?>

<!-- Filtre Paneli -->
<div class="d-flex align-items-center justify-content-between mb-3">
    <h4 class="fw-bold mb-0"><i class="fas fa-map text-primary me-2"></i>Arıza Haritası</h4>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <select name="durum" class="form-select form-select-sm" style="width:auto;">
                <option value="">Tüm Durumlar</option>
                <?php foreach(['beklemede'=>'Beklemede','incelemede'=>'İncelemede','atandi'=>'Atandı','devam_ediyor'=>'Devam','cozuldu'=>'Çözüldü','reddedildi'=>'Reddedildi'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= $durumFilter===$v?'selected':'' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
            <select name="aciliyet" class="form-select form-select-sm" style="width:auto;">
                <option value="">Tüm Aciliyetler</option>
                <?php foreach(['dusuk'=>'Düşük','orta'=>'Orta','yuksek'=>'Yüksek','acil'=>'Acil !'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= $aciliyetFilter===$v?'selected':'' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filtrele</button>
            <?php if ($durumFilter || $aciliyetFilter): ?><a href="harita.php" class="btn btn-outline-secondary btn-sm">Temizle</a><?php endif; ?>
        </form>
        <span class="badge bg-secondary"><?= count($markers) ?> bildirim</span>
    </div>
</div>

<!-- Legand -->
<div class="d-flex gap-3 mb-3 flex-wrap">
    <?php foreach ($aciliyetRenkleri as $sev=>$renkHex): ?>
    <span class="d-flex align-items-center gap-1 small">
        <span style="width:12px;height:12px;background:<?= $renkHex ?>;border-radius:50%;display:inline-block;"></span>
        <?= ucfirst($sev) ?>
    </span>
    <?php endforeach; ?>
</div>

<!-- Harita -->
<div class="card">
    <div class="card-body p-0">
        <div id="adminHarita" style="height:65vh;border-radius:12px;"></div>
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function() {
    var markers = <?= $markersJson ?>;
    var aciliyetRenkler = <?= json_encode($aciliyetRenkleri) ?>;

    var map = L.map('adminHarita').setView([<?= $centerLat ?>, <?= $centerLng ?>], <?= $zoom ?>);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    markers.forEach(function(m) {
        var renk = aciliyetRenkler[m.aciliyet] || '#6b7280';
        var radius = m.aciliyet === 'acil' ? 12 : (m.aciliyet === 'yuksek' ? 10 : 8);
        var mk = L.circleMarker([m.lat, m.lng], {
            radius: radius,
            fillColor: renk,
            fillOpacity: 0.9,
            color: '#fff',
            weight: 2
        }).addTo(map);
        mk.bindPopup(
            '<div style="font-family:Inter,sans-serif;min-width:200px;">' +
            '<strong>' + m.baslik + '</strong><br>' +
            '<small>' + m.kategori + '</small><br>' +
            '<small style="color:#6b7280;">' + (m.adres || '') + '</small><br><br>' +
            '<a href="../admin/bildirim-detay.php?id=' + m.id + '" target="_blank" style="background:#3b82f6;color:white;padding:4px 10px;border-radius:6px;text-decoration:none;font-size:12px;">Detaya Git &rarr;</a>' +
            '</div>'
        );
    });
})();
</script>

<?php include 'inc/footer.php'; ?>
