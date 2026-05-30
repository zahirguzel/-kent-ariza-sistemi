<?php
ob_start();
session_start();
require_once 'inc/config.php';

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: giris.php?redirect=profilim.php");
    exit;
}

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Profilim - ' . $ayar['site_adi'];
$mesaj = $hata = '';
$uid = $_SESSION['kullanici_id'];

// Kullanıcıyı çek
$stmt = $baglanti->prepare("SELECT * FROM kullanicilar WHERE id=?");
$stmt->bind_param('i', $uid);
$stmt->execute();
$kul = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$kul) { session_destroy(); header("Location: giris.php"); exit; }

// Bildirim istatistikleri
$istatistik = [
    'toplam'   => $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE kullanici_id=$uid")->fetch_assoc()['c'],
    'bekliyor' => $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE kullanici_id=$uid AND durum IN('beklemede','incelemede','atandi','devam_ediyor')")->fetch_assoc()['c'],
    'cozuldu'  => $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE kullanici_id=$uid AND durum='cozuldu'")->fetch_assoc()['c'],
];

// FORM İŞLEMLER
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';

    if ($islem === 'profil') {
        $adSoyad = trim($_POST['ad_soyad'] ?? '');
        $telefon = trim($_POST['telefon'] ?? '');

        if (strlen($adSoyad) < 3) {
            $hata = 'Ad Soyad en az 3 karakter olmalıdır.';
        } else {
            $st = $baglanti->prepare("UPDATE kullanicilar SET ad_soyad=?, telefon=? WHERE id=?");
            $st->bind_param('ssi', $adSoyad, $telefon, $uid);
            if ($st->execute()) {
                $_SESSION['kullanici_adi'] = $adSoyad;
                $kul['ad_soyad'] = $adSoyad;
                $kul['telefon']  = $telefon;
                $mesaj = 'Profil bilgileriniz güncellendi.';
            } else {
                $hata = 'Güncelleme sırasında hata oluştu.';
            }
            $st->close();
        }
    }

    if ($islem === 'sifre') {
        $eskiSifre  = $_POST['eski_sifre'] ?? '';
        $yeniSifre  = $_POST['yeni_sifre'] ?? '';
        $yeniSifre2 = $_POST['yeni_sifre2'] ?? '';

        if (!password_verify($eskiSifre, $kul['sifre'])) {
            $hata = 'Mevcut şifre yanlış.';
        } elseif (strlen($yeniSifre) < 8) {
            $hata = 'Yeni şifre en az 8 karakter olmalıdır.';
        } elseif ($yeniSifre !== $yeniSifre2) {
            $hata = 'Yeni şifreler uyuşmuyor.';
        } else {
            $hash = password_hash($yeniSifre, PASSWORD_BCRYPT, ['cost' => 12]);
            $baglanti->query("UPDATE kullanicilar SET sifre='$hash' WHERE id=$uid");
            $mesaj = 'Şifreniz başarıyla değiştirildi.';
        }
    }
}

include 'inc/header.php';
?>
<div class="page-header">
    <div class="container">
        <h1><i class="fas fa-user-circle text-primary me-2"></i>Profilim</h1>
        <p class="text-muted mb-0">Hesap bilgilerinizi görüntüleyin ve güncelleyin.</p>
    </div>
</div>

<div class="container py-5">
    <?php if ($mesaj): ?>
    <div class="alert alert-success auto-dismiss"><i class="fas fa-check-circle me-2"></i><?= h($mesaj) ?></div>
    <?php endif; ?>
    <?php if ($hata): ?>
    <div class="alert alert-danger auto-dismiss"><i class="fas fa-exclamation-circle me-2"></i><?= h($hata) ?></div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- Sol: Avatar + İstatistik -->
        <div class="col-lg-4">
            <div class="card text-center mb-4">
                <div class="card-body py-4">
                    <div style="width:80px;height:80px;background: linear-gradient(135deg,#3b82f6,#1d4ed8);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2rem;color:white;font-weight:700;margin:0 auto 1rem;">
                        <?= strtoupper(mb_substr($kul['ad_soyad'], 0, 1, 'UTF-8')) ?>
                    </div>
                    <h5 class="fw-bold mb-1"><?= h($kul['ad_soyad']) ?></h5>
                    <p class="text-muted small mb-1"><?= h($kul['email']) ?></p>
                    <?php if ($kul['telefon']): ?>
                    <p class="text-muted small mb-0"><i class="fas fa-phone me-1"></i><?= h($kul['telefon']) ?></p>
                    <?php endif; ?>
                    <hr>
                    <div class="small text-muted">
                        <i class="fas fa-calendar me-1"></i>Üyelik: <?= date('d.m.Y', strtotime($kul['kayit_tarihi'])) ?>
                    </div>
                </div>
            </div>

            <!-- İstatistik -->
            <div class="card">
                <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-chart-bar text-primary me-2"></i>Bildirim Özeti</h6></div>
                <div class="card-body p-0">
                    <div class="d-flex justify-content-between px-3 py-2 border-bottom">
                        <span class="small text-muted">Toplam Bildirim</span>
                        <span class="badge bg-secondary"><?= $istatistik['toplam'] ?></span>
                    </div>
                    <div class="d-flex justify-content-between px-3 py-2 border-bottom">
                        <span class="small text-muted">İşlemde</span>
                        <span class="badge bg-warning text-dark"><?= $istatistik['bekliyor'] ?></span>
                    </div>
                    <div class="d-flex justify-content-between px-3 py-2">
                        <span class="small text-muted">Çözüldü</span>
                        <span class="badge bg-success"><?= $istatistik['cozuldu'] ?></span>
                    </div>
                </div>
                <div class="card-footer bg-transparent text-center">
                    <a href="bildirimlerim.php" class="btn btn-sm btn-outline-primary w-100">
                        <i class="fas fa-list me-1"></i>Tüm Bildirimlerime Git
                    </a>
                </div>
            </div>
        </div>

        <!-- Sağ: Formlar -->
        <div class="col-lg-8">

            <!-- Profil Güncelle -->
            <div class="card mb-4">
                <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-edit text-primary me-2"></i>Profil Bilgilerini Güncelle</h6></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="islem" value="profil">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Ad Soyad <span class="text-danger">*</span></label>
                                <input type="text" name="ad_soyad" class="form-control" required
                                       value="<?= h($kul['ad_soyad']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Telefon</label>
                                <input type="text" name="telefon" class="form-control"
                                       placeholder="05xx xxx xx xx"
                                       value="<?= h($kul['telefon'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">E-posta</label>
                                <input type="email" class="form-control bg-light" value="<?= h($kul['email']) ?>" disabled>
                                <small class="text-muted">E-posta adresi değiştirilemez.</small>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>Kaydet
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Şifre Değiştir -->
            <div class="card">
                <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-key text-primary me-2"></i>Şifre Değiştir</h6></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="islem" value="sifre">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Mevcut Şifre</label>
                                <input type="password" name="eski_sifre" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Yeni Şifre</label>
                                <input type="password" name="yeni_sifre" class="form-control" required minlength="8">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Yeni Şifre Tekrar</label>
                                <input type="password" name="yeni_sifre2" class="form-control" required minlength="8">
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-warning text-dark">
                                <i class="fas fa-key me-1"></i>Şifreyi Değiştir
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include 'inc/footer.php'; ?>
