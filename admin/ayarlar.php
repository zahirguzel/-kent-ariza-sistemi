<?php
ob_start();
session_start();
require_once 'inc/config.php';
adminKontrol();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Sistem Ayarları';
$mesaj = $hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siteAdi    = trim($_POST['site_adi'] ?? '');
    $siteSlogan = trim($_POST['site_slogan'] ?? '');
    $email      = trim($_POST['iletisim_email'] ?? '');
    $tel        = trim($_POST['telefon'] ?? '');
    $adres      = trim($_POST['adres'] ?? '');
    $haritaLat  = floatval($_POST['harita_lat'] ?? 36.587);
    $haritaLng  = floatval($_POST['harita_lng'] ?? 36.1647);
    $haritaZoom = intval($_POST['harita_zoom'] ?? 13);
    $mapsKey    = trim($_POST['maps_api_key'] ?? '');

    if (!$siteAdi) { $hata = 'Site adı boş olamaz.'; }
    else {
        $st = $baglanti->prepare("UPDATE ayarlar SET site_adi=?, site_slogan=?, iletisim_email=?, telefon=?, adres=?, harita_lat=?, harita_lng=?, harita_zoom=?, maps_api_key=? WHERE id=1");
        $st->bind_param('sssssddis', $siteAdi, $siteSlogan, $email, $tel, $adres, $haritaLat, $haritaLng, $haritaZoom, $mapsKey);
        if ($st->execute()) $mesaj = 'Ayarlar güncellendi.';
        else $hata = 'Güncelleme hatası.';
        $st->close();
        $ayar = getAyar($baglanti); // Yenile
    }
}

// Şifre değiştirme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eski_sifre'])) {
    $eskiSifre = $_POST['eski_sifre'] ?? '';
    $yeniSifre = $_POST['yeni_sifre'] ?? '';
    $yeniSifre2 = $_POST['yeni_sifre2'] ?? '';
    $adminId   = $_SESSION['admin_id'];

    $st = $baglanti->prepare("SELECT sifre FROM yoneticiler WHERE id=?");
    $st->bind_param('i', $adminId);
    $st->execute();
    $adminRow = $st->get_result()->fetch_assoc();
    $st->close();

    if (!password_verify($eskiSifre, $adminRow['sifre'])) {
        $hata = 'Mevcut şifre yanlış.';
    } elseif (strlen($yeniSifre) < 8) {
        $hata = 'Yeni şifre en az 8 karakter olmalı.';
    } elseif ($yeniSifre !== $yeniSifre2) {
        $hata = 'Yeni şifreler uyuşmuyor.';
    } else {
        $hash = password_hash($yeniSifre, PASSWORD_BCRYPT, ['cost'=>12]);
        $baglanti->query("UPDATE yoneticiler SET sifre='$hash' WHERE id=$adminId");
        $mesaj = 'Şifre başarıyla güncellendi.';
    }
}

include 'inc/header.php';
?>
<h4 class="fw-bold mb-4">Sistem Ayarları</h4>

<?php if ($mesaj): ?><div class="alert alert-success auto-dismiss"><?= h($mesaj) ?></div><?php endif; ?>
<?php if ($hata):  ?><div class="alert alert-danger auto-dismiss"><?= h($hata) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <!-- Site Ayarları -->
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-cog text-primary me-2"></i>Site Ayarları</h6></div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Site Adı *</label>
                            <input type="text" name="site_adi" class="form-control form-control-sm" required value="<?= h($ayar['site_adi'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Slogan</label>
                            <input type="text" name="site_slogan" class="form-control form-control-sm" value="<?= h($ayar['site_slogan'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">İletişim E-postası</label>
                            <input type="email" name="iletisim_email" class="form-control form-control-sm" value="<?= h($ayar['iletisim_email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Telefon</label>
                            <input type="text" name="telefon" class="form-control form-control-sm" value="<?= h($ayar['telefon'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Adres</label>
                            <textarea name="adres" class="form-control form-control-sm" rows="2"><?= h($ayar['adres'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12 pt-2 border-top">
                            <h6 class="fw-semibold small mb-2"><i class="fas fa-map me-2 text-primary"></i>Harita Ayarları</h6>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Enlem (Lat)</label>
                            <input type="number" step="0.0000001" name="harita_lat" class="form-control form-control-sm" value="<?= h($ayar['harita_lat'] ?? 36.587) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Boylam (Lng)</label>
                            <input type="number" step="0.0000001" name="harita_lng" class="form-control form-control-sm" value="<?= h($ayar['harita_lng'] ?? 36.1647) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Zoom (1-20)</label>
                            <input type="number" name="harita_zoom" class="form-control form-control-sm" min="1" max="20" value="<?= h($ayar['harita_zoom'] ?? 13) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Google Maps API Key</label>
                            <input type="text" name="maps_api_key" class="form-control form-control-sm"
                                   placeholder="AIzaSy..." value="<?= h($ayar['maps_api_key'] ?? '') ?>">
                            <small class="text-muted">
                                <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">Google Cloud Console</a>'dan Maps JavaScript API anahtarı alın.
                            </small>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-save me-1"></i>Ayarları Kaydet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <!-- Şifre Değiştir -->
        <div class="card">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-key text-primary me-2"></i>Şifre Değiştir</h6></div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mevcut Şifre</label>
                        <input type="password" name="eski_sifre" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Yeni Şifre</label>
                        <input type="password" name="yeni_sifre" class="form-control form-control-sm" required minlength="8">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Yeni Şifre Tekrar</label>
                        <input type="password" name="yeni_sifre2" class="form-control form-control-sm" required minlength="8">
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm text-dark">
                        <i class="fas fa-key me-1"></i>Şifreyi Değiştir
                    </button>
                </form>
            </div>
        </div>

        <!-- Sistem Bilgisi -->
        <div class="card mt-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-server text-primary me-2"></i>Sistem Bilgisi</h6></div>
            <div class="card-body p-0">
                <?php
                $sysInfo = [
                    ['PHP Sürümü', PHP_VERSION],
                    ['MySQL Sürümü', $baglanti->server_info],
                    ['Sunucu', $_SERVER['SERVER_SOFTWARE'] ?? 'XAMPP'],
                    ['Karakter Seti', 'UTF-8 (utf8mb4)'],
                ];
                foreach ($sysInfo as [$lbl, $val]):
                ?>
                <div class="d-flex justify-content-between px-3 py-2 border-bottom small">
                    <span class="text-muted"><?= $lbl ?></span>
                    <span class="fw-semibold"><?= h($val) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'inc/footer.php'; ?>
