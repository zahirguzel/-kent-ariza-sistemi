<?php
ob_start();
session_start();
require_once 'inc/config.php';

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Harita - ' . $ayar['site_adi'];

// Harita için tüm aktif bildirimler (son 500)
$bildirimler = $baglanti->query("
    SELECT b.id, b.takip_no, b.baslik, b.aciliyet, b.durum, b.lat, b.lng, b.olusturma_tarihi,
           k.kategori_adi, k.icon, k.renk
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    WHERE b.lat IS NOT NULL AND b.lng IS NOT NULL
    ORDER BY b.olusturma_tarihi DESC LIMIT 500
");
$markerData = [];
while ($r = $bildirimler->fetch_assoc()) {
    $markerData[] = [
        'id'        => $r['id'],
        'takip_no'  => $r['takip_no'],
        'baslik'    => $r['baslik'],
        'aciliyet'  => $r['aciliyet'],
        'durum'     => $r['durum'],
        'lat'       => (float)$r['lat'],
        'lng'       => (float)$r['lng'],
        'kategori'  => $r['kategori_adi'] ?? '',
        'renk'      => $r['renk'] ?? '#6b7280',
        'tarih'     => date('d.m.Y H:i', strtotime($r['olusturma_tarihi'])),
    ];
}
$mapJson = json_encode($markerData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);

include 'inc/header.php';
?>
<div class="page-header">
    <div class="container d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h1><i class="fas fa-map-marked-alt text-primary me-2"></i>Arıza Haritası</h1>
            <p class="text-muted mb-0 small">İskenderun'daki tüm aktif bildirimler haritada</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="badge bg-danger p-2">Acil</span>
            <span class="badge bg-warning text-dark p-2">Yüksek</span>
            <span class="badge bg-success p-2">Düşük</span>
            <span class="badge bg-primary p-2">Çözüldü</span>
        </div>
    </div>
</div>

<div style="height:calc(100vh - 180px);">
    <div id="map" style="height:100%;border-radius:0;"></div>
</div>

<?php
$mapLat  = (float)($ayar['harita_lat'] ?? 36.587);
$mapLng  = (float)($ayar['harita_lng'] ?? 36.1647);
$mapZoom = (int)($ayar['harita_zoom'] ?? 13);
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function() {
    var bildirimler = <?= $mapJson ?>;
    var aciliyetRenk = { acil:'#dc2626', yuksek:'#ea580c', orta:'#d97706', dusuk:'#16a34a' };

    var map = L.map('map').setView([<?= $mapLat ?>, <?= $mapLng ?>], <?= $mapZoom ?>);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://openstreetmap.org/copyright">OpenStreetMap</a> katk\u0131c\u0131lar\u0131'
    }).addTo(map);

    bildirimler.forEach(function(b) {
        var renk = b.durum === 'cozuldu' ? '#2563eb' : (aciliyetRenk[b.aciliyet] || '#6b7280');
        var m = L.circleMarker([b.lat, b.lng], {
            radius: 9, fillColor: renk, fillOpacity: 0.85, color: 'white', weight: 2
        }).addTo(map);
        m.bindPopup(
            '<div style="min-width:200px;font-family:Inter,sans-serif;">' +
            '<div style="font-size:.78rem;color:#6b7280;margin-bottom:4px;">' + b.takip_no + '</div>' +
            '<div style="font-weight:700;font-size:.92rem;margin-bottom:6px;">' + b.baslik + '</div>' +
            '<div style="font-size:.8rem;margin-bottom:4px;">&#127991; ' + b.kategori + '</div>' +
            '<div style="font-size:.8rem;margin-bottom:8px;">&#128336; ' + b.tarih + '</div>' +
            '<a href="bildirim-detay.php?id=' + b.id + '" target="_blank" style="display:inline-block;background:#1d4ed8;color:white;padding:4px 12px;border-radius:6px;font-size:.8rem;text-decoration:none;">Detaylar&#x131; G&#xF6;r &rarr;</a>' +
            '</div>'
        );
    });
})();
</script>
</body>
</html>
