<?php
ob_start();
session_start();
require_once 'inc/config.php';

// Giriş kontrolü
if (!isset($_SESSION['kullanici_id'])) {
    header("Location: giris.php?redirect=bildirim-yap.php");
    exit;
}

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Bildirim Yap - ' . $ayar['site_adi'];
$mesaj = $hata = '';

// Kategorileri çek
$kategoriler = $baglanti->query("
    SELECT k.*, b.birim_adi FROM kategoriler k
    LEFT JOIN birimler b ON k.birim_id = b.id
    WHERE k.aktif = 1 ORDER BY b.birim_adi, k.kategori_adi
");
$katList = [];
while ($r = $kategoriler->fetch_assoc()) $katList[] = $r;

// FORM İŞLEMİ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baslik    = trim($_POST['baslik'] ?? '');
    $aciklama  = trim($_POST['aciklama'] ?? '');
    $kat_id    = intval($_POST['kategori_id'] ?? 0);
    $aciliyet  = 'orta'; // Aciliyet belediye operatörü tarafından belirlenir
    $lat       = floatval($_POST['lat'] ?? 0);
    $lng       = floatval($_POST['lng'] ?? 0);
    $adres     = trim($_POST['adres'] ?? '');
    $mahalle   = trim($_POST['mahalle'] ?? '');
    $ilce      = trim($_POST['ilce'] ?? 'İskenderun');

    if (strlen($baslik) < 10) {
        $hata = 'Başlık en az 10 karakter olmalıdır.';
    } elseif (strlen($aciklama) < 20) {
        $hata = 'Açıklama en az 20 karakter olmalıdır.';
    } elseif ($kat_id < 1) {
        $hata = 'Lütfen bir kategori seçiniz.';
    } elseif ($lat == 0 && $lng == 0) {
        $hata = 'Lütfen harita üzerinde konumu işaretleyin.';
    } else {
        $takipNo = takipNoUret($baglanti);
        $kId = $_SESSION['kullanici_id'];

        $stmt = $baglanti->prepare("
            INSERT INTO bildirimler (takip_no, kullanici_id, kategori_id, baslik, aciklama, aciliyet, durum, lat, lng, adres, ilce, mahalle)
            VALUES (?,?,?,?,?,?,'beklemede',?,?,?,?,?)
        ");
        $stmt->bind_param('siiissddsss',
            $takipNo, $kId, $kat_id, $baslik, $aciklama, $aciliyet,
            $lat, $lng, $adres, $ilce, $mahalle
        );
        $ok = $stmt->execute();
        $bildirimId = $baglanti->insert_id;
        $stmt->close();

        if ($ok && $bildirimId) {
            // Fotoğraf yükle
            if (!empty($_FILES['fotograflar']['name'][0])) {
                foreach ($_FILES['fotograflar']['name'] as $i => $fname) {
                    if ($_FILES['fotograflar']['error'][$i] !== UPLOAD_ERR_OK) continue;
                    $file = [
                        'name'     => $_FILES['fotograflar']['name'][$i],
                        'type'     => $_FILES['fotograflar']['type'][$i],
                        'tmp_name' => $_FILES['fotograflar']['tmp_name'][$i],
                        'error'    => $_FILES['fotograflar']['error'][$i],
                        'size'     => $_FILES['fotograflar']['size'][$i],
                    ];
                    $yol = dosyaYukle($file, 'bildirim');
                    if ($yol) {
                        $st2 = $baglanti->prepare("INSERT INTO bildirim_fotograflar (bildirim_id, dosya_yolu, tur, yukleyen_tip, yukleyen_id) VALUES (?,?,'bildirim','kullanici',?)");
                        $st2->bind_param('isi', $bildirimId, $yol, $kId);
                        $st2->execute();
                        $st2->close();
                    }
                }
            }
            header("Location: bildirim-detay.php?id=$bildirimId&yeni=1");
            exit;
        } else {
            $hata = 'Bildirim kaydedilirken bir hata oluştu. Lütfen tekrar deneyin.';
        }
    }
}

include 'inc/header.php';
?>
<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                <li class="breadcrumb-item active">Bildirim Yap</li>
            </ol>
        </nav>
        <h1><i class="fas fa-plus-circle text-primary me-2"></i>Yeni Arıza / Sorun Bildirimi</h1>
    </div>
</div>

<div class="container py-5">
    <?php if ($hata): ?>
    <div class="alert alert-danger alert-dismissible auto-dismiss mb-4" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?= h($hata) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" id="bildirimForm">
        <div class="row g-4">

            <!-- Sol: Form Alanları -->
            <div class="col-lg-7">

                <!-- Kategori -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-tags text-primary me-2"></i>1. Kategori Seçimi</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-2" id="katGrid">
                            <?php
                            $gruplar = [];
                            foreach ($katList as $k) {
                                $gruplar[$k['birim_adi']][] = $k;
                            }
                            foreach ($gruplar as $birimAdi => $kats):
                            ?>
                            <div class="col-12 mb-1">
                                <small class="text-muted fw-bold text-uppercase" style="font-size:.7rem;letter-spacing:.05em;"><?= h($birimAdi) ?></small>
                            </div>
                            <?php foreach ($kats as $k): ?>
                            <div class="col-6 col-md-4">
                                <input type="radio" class="btn-check" name="kategori_id"
                                       id="kat_<?= $k['id'] ?>" value="<?= $k['id'] ?>" required>
                                <label class="btn btn-outline-secondary w-100 text-start py-2 px-2 small" for="kat_<?= $k['id'] ?>" style="border-radius:8px;">
                                    <i class="<?= h($k['icon']) ?> me-1" style="color:<?= h($k['renk']) ?>;"></i>
                                    <?= h($k['kategori_adi']) ?>
                                </label>
                            </div>
                            <?php endforeach; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Detaylar -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-edit text-primary me-2"></i>2. Bildirim Detayları</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Kısa Başlık <span class="text-danger">*</span></label>
                            <input type="text" name="baslik" class="form-control" required
                                   minlength="10" maxlength="250"
                                   placeholder="Örn: Çevre Mahallesi'nde büyük çukur oluştu"
                                   value="<?= h($_POST['baslik'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Detaylı Açıklama <span class="text-danger">*</span></label>
                            <textarea name="aciklama" rows="4" class="form-control" required
                                      minlength="20" maxlength="2000"
                                      placeholder="Sorunun nerede, nasıl, ne zamandan beri olduğunu ayrıntılı anlatın..."><?= h($_POST['aciklama'] ?? '') ?></textarea>
                            <small class="text-muted">En az 20 karakter</small>
                        </div>
                        <div class="alert alert-info small py-2 mb-0">
                            <i class="fas fa-info-circle me-1"></i>
                            Aciliyet derecesi, bildirimi inceleyen belediye operatörü tarafından fotoğraf ve açıklamaya göre belirlenecektir.
                        </div>
                    </div>
                </div>

                <!-- Fotoğraf -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-camera text-primary me-2"></i>3. Fotoğraf Yükle (İsteğe Bağlı)</h6>
                    </div>
                    <div class="card-body">
                        <input type="file" name="fotograflar[]" id="fotograflar"
                               class="form-control" accept="image/*" multiple
                               onchange="fotoOnizle(this,'fotoProview')">
                        <small class="text-muted">Maks. 5MB, JPG/PNG/WebP, en fazla 5 fotoğraf</small>
                        <div id="fotoProview" class="d-flex flex-wrap gap-2 mt-3"></div>
                    </div>
                </div>

            </div>

            <!-- Sağ: Harita -->
            <div class="col-lg-5">
                <div class="card sticky-top" style="top:76px;">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-map-marked-alt text-primary me-2"></i>4. Konum Belirle <span class="text-danger">*</span></h6>
                    </div>
                    <div class="card-body p-0">
                        <div id="map" style="height:380px;border-radius:0;"></div>
                        <div class="p-3">
                            <input type="hidden" name="lat" id="lat">
                            <input type="hidden" name="lng" id="lng">
                            <div class="mb-2">
                                <input type="text" name="adres" id="adres" class="form-control form-control-sm"
                                       placeholder="Adres (haritadan otomatik dolar)"
                                       value="<?= h($_POST['adres'] ?? '') ?>">
                            </div>
                            <div class="row g-2">
                                <div class="col">
                                    <input type="text" name="mahalle" id="mahalle" class="form-control form-control-sm"
                                           placeholder="Mahalle" value="<?= h($_POST['mahalle'] ?? '') ?>">
                                </div>
                                <div class="col-auto">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="konumBul()">
                                        <i class="fas fa-crosshairs me-1"></i>Konumumu Bul
                                    </button>
                                </div>
                            </div>
                            <div class="alert alert-info small p-2 mt-2 mb-0" id="konumBilgi">
                                <i class="fas fa-info-circle me-1"></i>Haritaya tıklayarak arıza konumunu işaretleyin.
                            </div>
                            <!-- Yakın bildirim uyarısı -->
                            <div id="yakinUyari" class="d-none mt-2">
                                <div class="alert alert-warning small p-2 mb-0">
                                    <div class="fw-semibold mb-2"><i class="fas fa-exclamation-triangle me-1"></i>Bu bölgede zaten açık bildirim(ler) var!</div>
                                    <div id="yakinListe" class="d-flex flex-column gap-2 mb-2"></div>
                                    <div class="mt-2 text-center" id="farkliBildirimKapsayici">
                                        <button type="button" class="btn btn-sm btn-outline-dark w-100" onclick="farkliBildirimAc()">Hayır, farklı bildirim yapmak istiyorum</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white border-top-0 pt-0 px-3 pb-3" id="gonderFooter">
                        <button type="submit" class="btn btn-primary w-100 btn-lg">
                            <i class="fas fa-paper-plane me-2"></i>Bildirimi Gönder
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<?php
$mapLat  = (float)($ayar['harita_lat'] ?? 36.587);
$mapLng  = (float)($ayar['harita_lng'] ?? 36.1647);
$mapZoom = (int)($ayar['harita_zoom'] ?? 14);
ob_start();
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
var _map, _marker, _aktifMarkerlar;
window.addEventListener('DOMContentLoaded', function() {
    _map = L.map('map').setView([<?= $mapLat ?>, <?= $mapLng ?>], <?= $mapZoom ?>);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(_map);
    _map.on('click', function(e) { isaretKoy(e.latlng.lat, e.latlng.lng); });

    _aktifMarkerlar = L.layerGroup().addTo(_map);
    fetch('api/harita-aktif-bildirimler.php')
        .then(function(r) { return r.json(); })
        .then(function(data) {
            data.forEach(function(b) {
                var m = L.circleMarker([b.lat, b.lng], {
                    radius: 6,
                    fillColor: b.renk,
                    color: '#fff',
                    weight: 1,
                    opacity: 1,
                    fillOpacity: 0.8
                });
                m.bindTooltip('<b>' + b.baslik + '</b><br>' + b.durum);
                _aktifMarkerlar.addLayer(m);
            });
        }).catch(function(){});
});

function isaretKoy(lat, lng) {
    if (_marker) _map.removeLayer(_marker);
    _marker = L.marker([lat, lng]).addTo(_map);
    document.getElementById('lat').value = lat.toFixed(7);
    document.getElementById('lng').value = lng.toFixed(7);
    document.getElementById('konumBilgi').innerHTML =
        '<i class="fas fa-check-circle me-1 text-success"></i>Konum se\u00e7ildi: ' +
        lat.toFixed(5) + ', ' + lng.toFixed(5);

    fetch('https://nominatim.openstreetmap.org/reverse?lat=' + lat + '&lon=' + lng + '&format=json&accept-language=tr')
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d && d.display_name) document.getElementById('adres').value = d.display_name;
            if (d && d.address) {
                var mah = d.address.suburb || d.address.neighbourhood || d.address.quarter || '';
                if (mah) document.getElementById('mahalle').value = mah;
            }
        }).catch(function() {});

    // Yakın bildirim kontrolü (50m)
    fetch('api/yakin-bildirim.php?lat=' + lat.toFixed(7) + '&lng=' + lng.toFixed(7))
        .then(function(r) { return r.json(); })
        .then(function(d) {
            var uyari  = document.getElementById('yakinUyari');
            var liste  = document.getElementById('yakinListe');
            if (d.yakin && d.yakin.length > 0) {
                var html = '';
                d.yakin.forEach(function(b) {
                    var durumRenk = {'beklemede':'secondary','incelemede':'info','birime_atandi':'purple','atandi':'primary','devam_ediyor':'warning'}[b.durum] || 'secondary';
                    html += '<div class="card p-2 border-warning">' +
                        '<div class="d-flex align-items-center gap-2 mb-2">' +
                        '<span class="badge bg-' + durumRenk + '" style="font-size:.65rem;">' + b.mesafe + 'm uzakta</span>' +
                        '<a href="bildirim-detay.php?id=' + b.id + '" target="_blank" class="text-decoration-none text-dark fw-semibold small">' +
                        b.baslik.substring(0, 60) + (b.baslik.length > 60 ? '…' : '') + '</a>' +
                        '</div>' +
                        '<button type="button" class="btn btn-sm btn-warning w-100" onclick="ayniBildirim(' + b.id + ')"><i class="fas fa-copy me-1"></i>Bu benim sorunumla aynı (Bildirim Tekrarı)</button>' +
                        '</div>';
                });
                liste.innerHTML = html;
                uyari.classList.remove('d-none');
                document.getElementById('gonderFooter').classList.add('d-none');
                document.getElementById('farkliBildirimKapsayici').classList.remove('d-none');
            } else {
                uyari.classList.add('d-none');
                document.getElementById('gonderFooter').classList.remove('d-none');
            }
        }).catch(function() { 
            document.getElementById('yakinUyari').classList.add('d-none'); 
            document.getElementById('gonderFooter').classList.remove('d-none');
        });
}

function farkliBildirimAc() {
    document.getElementById('gonderFooter').classList.remove('d-none');
    document.getElementById('farkliBildirimKapsayici').classList.add('d-none');
}

function ayniBildirim(id) {
    if(!confirm('Bu bildirimin sizin yaşadığınız sorunla aynı olduğunu onaylıyor musunuz?')) return;
    fetch('api/bildirim-tekrar.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ bildirim_id: id })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.status === 'success') {
            window.location.href = 'bildirim-detay.php?id=' + id + '&tekrar=1';
        } else {
            alert(res.message);
        }
    })
    .catch(function(err) { alert('Bir hata oluştu.'); });
}

function konumBul() {
    if (!navigator.geolocation) { alert('Taray\u0131c\u0131n\u0131z konum \u00f6zelli\u011fini desteklemiyor.'); return; }
    navigator.geolocation.getCurrentPosition(function(pos) {
        var lat = pos.coords.latitude, lng = pos.coords.longitude;
        _map.setView([lat, lng], 16);
        isaretKoy(lat, lng);
    }, function() { alert('Konum al\u0131namad\u0131. Haritadan manuel se\u00e7in.'); });
}
</script>
<?php
$ekstra_js = ob_get_clean();
include 'inc/footer.php';
?>
