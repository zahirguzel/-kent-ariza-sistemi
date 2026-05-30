<?php
ob_start();
session_start();
require_once 'inc/config.php';

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Bildirim Detayı - ' . $ayar['site_adi'];

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: index.php"); exit; }

// Bildirimi çek
$stmt = $baglanti->prepare("
    SELECT b.*, k.kategori_adi, k.icon AS kat_icon, k.renk AS kat_renk,
           bi.birim_adi,
           u.ad_soyad AS kullanici_adi, u.email AS kullanici_email
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    LEFT JOIN birimler bi ON k.birim_id = bi.id
    LEFT JOIN kullanicilar u ON b.kullanici_id = u.id
    WHERE b.id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$b = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$b) { header("Location: index.php"); exit; }

// Fotoğraflar
$fotolar = $baglanti->query("SELECT * FROM bildirim_fotograflar WHERE bildirim_id=$id ORDER BY id ASC");

// Yorumlar
$yorumlar = $baglanti->query("SELECT * FROM bildirim_yorumlar WHERE bildirim_id=$id ORDER BY olusturma_tarihi ASC");

// Aktif görev
$gorev = $baglanti->query("
    SELECT g.*, y.ad_soyad AS personel_adi
    FROM gorevler g
    LEFT JOIN yoneticiler y ON g.personel_id = y.id
    WHERE g.bildirim_id = $id ORDER BY g.id DESC LIMIT 1
")->fetch_assoc();

// Vatandaş değerlendirmesi POST
$degMsg = $degHata = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'degerlendir') {
    $kId = intval($_SESSION['kullanici_id'] ?? 0);
    if (!$kId) {
        header("Location: giris.php?redirect=bildirim-detay.php?id=$id");
        exit;
    }
    // Sadece kendi bildirimi, sadece çözülmüş, daha önce değerlendirilmemiş
    if ($b['kullanici_id'] == $kId && $b['durum'] === 'cozuldu' && !$b['degerlendirme_puan']) {
        $puan = intval($_POST['puan'] ?? 0);
        $yorum = trim($_POST['deg_yorum'] ?? '');
        if ($puan < 1 || $puan > 5) {
            $degHata = 'Lütfen 1-5 arası bir puan seçin.';
        } else {
            $st = $baglanti->prepare("UPDATE bildirimler SET degerlendirme_puan=?, degerlendirme_yorum=?, degerlendirme_tarihi=NOW() WHERE id=? AND kullanici_id=?");
            $st->bind_param('isii', $puan, $yorum, $id, $kId);
            $st->execute();
            $st->close();
            // bildirim verisini yenile
            $stmt2 = $baglanti->prepare("SELECT b.*, k.kategori_adi, k.icon AS kat_icon, k.renk AS kat_renk, bi.birim_adi, u.ad_soyad AS kullanici_adi, u.email AS kullanici_email FROM bildirimler b LEFT JOIN kategoriler k ON b.kategori_id = k.id LEFT JOIN birimler bi ON k.birim_id = bi.id LEFT JOIN kullanicilar u ON b.kullanici_id = u.id WHERE b.id = ?");
            $stmt2->bind_param('i', $id);
            $stmt2->execute();
            $b = $stmt2->get_result()->fetch_assoc();
            $stmt2->close();
            $degMsg = 'Değerlendirmeniz kaydedildi, teşekkürler!';
        }
    }
}

$yeni = isset($_GET['yeni']);
$tekrar = isset($_GET['tekrar']);
include 'inc/header.php';
?>
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                <?php if (isset($_SESSION['kullanici_id'])): ?>
                <li class="breadcrumb-item"><a href="bildirimlerim.php">Bildirimlerim</a></li>
                <?php endif; ?>
                <li class="breadcrumb-item active"><?= h($b['takip_no']) ?></li>
            </ol>
        </nav>
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <h1><?= h($b['baslik']) ?></h1>
        </div>
        <div class="d-flex gap-2 flex-wrap mt-2">
            <span class="takip-no"><?= h($b['takip_no']) ?></span>
            <?= durumEtiketi($b['durum']) ?>
            <?= aciliyetEtiketi($b['aciliyet']) ?>
            <?php if ($b['birim_adi']): ?><span class="badge bg-light text-dark border"><?= h($b['birim_adi']) ?></span><?php endif; ?>
        </div>
    </div>
</div>

<div class="container py-5">
    <?php if ($yeni): ?>
    <div class="alert alert-success auto-dismiss">
        <i class="fas fa-check-circle me-2"></i>
        <strong>Bildiriminiz başarıyla alındı!</strong>
        Takip numaranız: <span class="takip-no"><?= h($b['takip_no']) ?></span>
        — Bu numara ile bildiriminizi takip edebilirsiniz.
    </div>
    <?php endif; ?>
    <?php if ($tekrar): ?>
    <div class="alert alert-success auto-dismiss">
        <i class="fas fa-check-circle me-2"></i>
        <strong>Bildirim tekrarınız başarıyla alındı!</strong>
        Bu sorun zaten sistemimizde kayıtlıdır. Tekrar bildirimde bulunarak önceliğinin artırılmasına yardımcı olduğunuz için teşekkür ederiz.
    </div>
    <?php endif; ?>
    <?php if ($degMsg): ?>
    <div class="alert alert-success auto-dismiss"><i class="fas fa-star me-2"></i><?= h($degMsg) ?></div>
    <?php endif; ?>
    <?php if ($degHata): ?>
    <div class="alert alert-danger auto-dismiss"><i class="fas fa-exclamation-circle me-2"></i><?= h($degHata) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">

            <!-- Detaylar -->
            <div class="card mb-4">
                <div class="card-header d-flex align-items-center gap-2">
                    <div style="width:36px;height:36px;background:<?= h($b['kat_renk'] ?? '#6b7280') ?>22;border-radius:8px;display:flex;align-items:center;justify-content:center;color:<?= h($b['kat_renk'] ?? '#6b7280') ?>;">
                        <i class="<?= h($b['kat_icon'] ?? 'fas fa-wrench') ?>"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold"><?= h($b['kategori_adi'] ?? 'Kategori Yok') ?></h6>
                        <small class="text-muted"><?= h($b['birim_adi'] ?? '') ?></small>
                    </div>
                </div>
                <div class="card-body">
                    <p class="mb-0" style="white-space:pre-line;"><?= h($b['aciklama']) ?></p>
                </div>
            </div>

            <!-- Fotoğraflar -->
            <?php if ($fotolar->num_rows > 0): ?>
            <div class="card mb-4">
                <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-images text-primary me-2"></i>Fotoğraflar</h6></div>
                <div class="card-body">
                    <?php
                    $bildirimFotolar = []; $cozumFotolar = [];
                    while ($f = $fotolar->fetch_assoc()) {
                        if ($f['tur'] === 'cozum') $cozumFotolar[] = $f;
                        else $bildirimFotolar[] = $f;
                    }
                    ?>
                    <?php if ($bildirimFotolar): ?>
                    <h6 class="text-muted small mb-2">Bildirim Fotoğrafları</h6>
                    <div class="foto-grid mb-3">
                        <?php foreach ($bildirimFotolar as $f): ?>
                        <img src="<?= UPLOAD_URL . h($f['dosya_yolu']) ?>"
                             alt="Bildirim fotoğrafı"
                             onclick="fotoGoster(this)">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($cozumFotolar): ?>
                    <h6 class="text-muted small mb-2">Çözüm Fotoğrafları</h6>
                    <div class="foto-grid">
                        <?php foreach ($cozumFotolar as $f): ?>
                        <img src="<?= UPLOAD_URL . h($f['dosya_yolu']) ?>"
                             alt="Çözüm fotoğrafı"
                             onclick="fotoGoster(this)">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Yorumlar / Süreç -->
            <?php if ($yorumlar->num_rows > 0): ?>
            <div class="card">
                <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-comments text-primary me-2"></i>Süreç Güncellemeleri</h6></div>
                <div class="card-body">
                    <div class="timeline">
                        <?php while ($y = $yorumlar->fetch_assoc()):
                            $cls = match($y['yazan_tip']) { 'admin' => 'success', 'personel' => 'primary', default => '' };
                        ?>
                        <div class="timeline-item <?= $cls ?>">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-1">
                                <strong class="small">
                                    <?php if ($y['yazan_tip'] === 'admin'): ?>
                                        <i class="fas fa-user-shield text-success me-1"></i>Yönetici
                                    <?php elseif ($y['yazan_tip'] === 'personel'): ?>
                                        <i class="fas fa-hard-hat text-primary me-1"></i>Saha Ekibi
                                    <?php else: ?>
                                        <i class="fas fa-user me-1"></i>Vatandaş
                                    <?php endif; ?>
                                </strong>
                                <small class="text-muted"><?= zamanFarki($y['olusturma_tarihi']) ?></small>
                            </div>
                            <p class="mb-0 mt-1 small" style="white-space:pre-line;"><?= h($y['yorum']) ?></p>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>

        <!-- Sağ Kolon -->
        <div class="col-lg-4">

            <!-- Bilgi Kutusu -->
            <div class="card mb-4">
                <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-info-circle text-primary me-2"></i>Bildirim Bilgileri</h6></div>
                <div class="card-body p-0">
                    <?php
                    $bilgiler = [
                        ['Durum',      durumEtiketi($b['durum'])],
                        ['Aciliyet',   aciliyetEtiketi($b['aciliyet'])],
                        ['Kategori',   h($b['kategori_adi'] ?? '-')],
                        ['Birim',      h($b['birim_adi'] ?? '-')],
                        ['İlçe',       h($b['ilce'] ?? '-')],
                        ['Mahalle',    h($b['mahalle'] ?? '-')],
                        ['Bildirim Tarihi', date('d.m.Y H:i', strtotime($b['olusturma_tarihi']))],
                        ['Tekrar Sayısı', $b['tekrar_sayisi'] > 1 ? '<span class="badge bg-danger">'.$b['tekrar_sayisi'].' Kez Bildirildi</span>' : '1'],
                        ['Çözüm Tarihi', $b['cozulme_tarihi'] ? date('d.m.Y H:i', strtotime($b['cozulme_tarihi'])) : '<span class="text-muted">-</span>'],
                    ];
                    foreach ($bilgiler as [$lbl, $val]):
                    ?>
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom small">
                        <span class="text-muted"><?= $lbl ?></span>
                        <span class="fw-semibold text-end"><?= $val ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($gorev && $gorev['personel_adi']): ?>
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom small">
                        <span class="text-muted">Atanan Personel</span>
                        <span class="fw-semibold"><?= h($gorev['personel_adi']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Harita -->
            <?php if ($b['lat'] && $b['lng']): ?>
            <div class="card mb-4">
                <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-map-marker-alt text-danger me-2"></i>Konum</h6></div>
                <div class="card-body p-0">
                    <div id="detayMap" style="height:220px;border-radius:0 0 12px 12px;"></div>
                    <div class="p-3 small text-muted"><i class="fas fa-map-marker-alt me-1"></i><?= h($b['adres'] ?? 'Konum bilgisi mevcut') ?></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Admin Notu -->
            <?php if ($b['admin_notu']): ?>
            <div class="alert alert-info small">
                <i class="fas fa-comment-dots me-2"></i><strong>Yönetici Notu:</strong><br>
                <?= h($b['admin_notu']) ?>
            </div>
            <?php endif; ?>
            <?php if ($b['durum'] === 'reddedildi' && $b['red_nedeni']): ?>
            <div class="alert alert-danger small">
                <i class="fas fa-times-circle me-2"></i><strong>Red Nedeni:</strong><br>
                <?= h($b['red_nedeni']) ?>
            </div>
            <?php endif; ?>

            <?php
            $kId = intval($_SESSION['kullanici_id'] ?? 0);
            $kendisBildirimi = $kId && $b['kullanici_id'] == $kId;
            ?>

            <?php if ($b['durum'] === 'cozuldu' && $kendisBildirimi && !$b['degerlendirme_puan']): ?>
            <!-- Değerlendirme Formu -->
            <div class="card border-warning mb-4">
                <div class="card-header bg-warning bg-opacity-10">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-star text-warning me-2"></i>Hizmeti Değerlendirin</h6>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">Sorunuz çözüldü! Belediye hizmetini değerlendirerek geri bildirim verin.</p>
                    <form method="POST">
                        <input type="hidden" name="islem" value="degerlendir">
                        <div class="mb-3 text-center">
                            <div class="d-flex justify-content-center gap-1" id="yildizlar">
                                <?php for ($i=1; $i<=5; $i++): ?>
                                <label style="cursor:pointer;font-size:2rem;color:#d1d5db;" class="yildiz-lbl" data-puan="<?= $i ?>">
                                    <input type="radio" name="puan" value="<?= $i ?>" class="d-none" required>
                                    <i class="fas fa-star"></i>
                                </label>
                                <?php endfor; ?>
                            </div>
                            <small id="puanYazi" class="text-muted">Bir puan seçin</small>
                        </div>
                        <div class="mb-3">
                            <textarea name="deg_yorum" class="form-control form-control-sm" rows="2"
                                      placeholder="İsteğe bağlı yorum..." maxlength="500"></textarea>
                        </div>
                        <button type="submit" class="btn btn-warning w-100 fw-bold btn-sm">
                            <i class="fas fa-paper-plane me-1"></i>Değerlendirmeyi Gönder
                        </button>
                    </form>
                </div>
            </div>
            <script>
            (function(){
                var lbller = document.querySelectorAll('.yildiz-lbl');
                var yazilar = ['','Çok Kötü','Kötü','Orta','İyi','Çok İyi!'];
                lbller.forEach(function(lbl){
                    lbl.addEventListener('click', function(){
                        var p = parseInt(this.dataset.puan);
                        lbller.forEach(function(l,i){ l.querySelector('i').style.color = (i < p) ? '#f59e0b' : '#d1d5db'; });
                        document.getElementById('puanYazi').textContent = yazilar[p] || '';
                        document.getElementById('puanYazi').className = p >= 4 ? 'text-warning fw-semibold' : (p <= 2 ? 'text-danger fw-semibold' : 'text-secondary fw-semibold');
                    });
                    lbl.addEventListener('mouseover', function(){
                        var p = parseInt(this.dataset.puan);
                        lbller.forEach(function(l,i){ l.querySelector('i').style.color = (i < p) ? '#fbbf24' : '#d1d5db'; });
                    });
                });
                document.getElementById('yildizlar').addEventListener('mouseleave', function(){
                    var secili = document.querySelector('input[name="puan"]:checked');
                    var p = secili ? parseInt(secili.value) : 0;
                    lbller.forEach(function(l,i){ l.querySelector('i').style.color = (i < p) ? '#f59e0b' : '#d1d5db'; });
                });
            })();
            </script>
            <?php elseif ($b['degerlendirme_puan']): ?>
            <!-- Mevcut Değerlendirme -->
            <div class="card border-0 bg-light mb-4">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="fw-semibold small"><i class="fas fa-star text-warning me-1"></i>Vatandaş Değerlendirmesi</span>
                        <span class="ms-auto text-muted" style="font-size:.75rem;"><?= $b['degerlendirme_tarihi'] ? date('d.m.Y', strtotime($b['degerlendirme_tarihi'])) : '' ?></span>
                    </div>
                    <div class="mb-1">
                        <?php for ($i=1; $i<=5; $i++): ?>
                        <i class="fas fa-star" style="color:<?= $i <= $b['degerlendirme_puan'] ? '#f59e0b' : '#d1d5db' ?>;font-size:1.1rem;"></i>
                        <?php endfor; ?>
                        <span class="ms-1 small fw-semibold"><?= ['','Çok Kötü','Kötü','Orta','İyi','Çok İyi!'][$b['degerlendirme_puan']] ?></span>
                    </div>
                    <?php if ($b['degerlendirme_yorum']): ?>
                    <p class="small text-muted mb-0 mt-1" style="white-space:pre-line;">"<?= h($b['degerlendirme_yorum']) ?>"</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php
if ($b['lat'] && $b['lng']):
    $lat = (float)$b['lat'];
    $lng = (float)$b['lng'];
    ob_start();
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
window.addEventListener('DOMContentLoaded', function() {
    var map = L.map('detayMap').setView([<?= $lat ?>, <?= $lng ?>], 16);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; OpenStreetMap'
    }).addTo(map);
    L.marker([<?= $lat ?>, <?= $lng ?>]).addTo(map);
});
</script>
<?php
    $ekstra_js = ob_get_clean();
endif;
include 'inc/footer.php'; ?>
