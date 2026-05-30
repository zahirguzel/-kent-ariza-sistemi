<?php
ob_start();
session_start();
require_once 'inc/config.php';

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: giris.php?redirect=bildirimlerim.php");
    exit;
}

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Bildirimlerim - ' . $ayar['site_adi'];
$uid = $_SESSION['kullanici_id'];

// Filtre
$filtre = $_GET['durum'] ?? 'hepsi';
$durmCond = '';
if (in_array($filtre, ['beklemede','incelemede','atandi','devam_ediyor','cozuldu','reddedildi'])) {
    $durmCond = "AND b.durum = '$filtre'";
}

$bildirimler = $baglanti->query("
    SELECT b.*, k.kategori_adi, k.icon, k.renk
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    WHERE b.kullanici_id = $uid $durmCond
    ORDER BY b.olusturma_tarihi DESC
");

include 'inc/header.php';
?>
<div class="page-header">
    <div class="container d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h1><i class="fas fa-list text-primary me-2"></i>Bildirimlerim</h1>
            <p class="text-muted mb-0 small">Yaptığınız tüm bildirimler ve güncel durumları</p>
        </div>
        <a href="bildirim-yap.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Yeni Bildirim
        </a>
    </div>
</div>

<div class="container py-4">
    <?php if (isset($_GET['hosgeldin'])): ?>
    <div class="alert alert-success auto-dismiss"><i class="fas fa-check-circle me-2"></i>Hoş geldiniz! Hesabınız başarıyla oluşturuldu.</div>
    <?php endif; ?>

    <!-- Filtreler -->
    <div class="d-flex gap-2 flex-wrap mb-4">
        <?php
        $filtreler = ['hepsi'=>'Tümü','beklemede'=>'Beklemede','incelemede'=>'İncelemede','devam_ediyor'=>'Devam Ediyor','cozuldu'=>'Çözüldü','reddedildi'=>'Reddedildi'];
        foreach ($filtreler as $key => $label):
        ?>
        <a href="?durum=<?= $key ?>" class="btn btn-sm <?= $filtre === $key ? 'btn-primary' : 'btn-outline-secondary' ?>">
            <?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if ($bildirimler->num_rows === 0): ?>
    <div class="text-center py-5">
        <div style="font-size:4rem;color:#d1d5db;"><i class="fas fa-inbox"></i></div>
        <h5 class="text-muted mt-3">Henüz bildirim yapılmamış</h5>
        <a href="bildirim-yap.php" class="btn btn-primary mt-3">
            <i class="fas fa-plus me-2"></i>İlk Bildirimi Yap
        </a>
    </div>
    <?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php while ($b = $bildirimler->fetch_assoc()): ?>
        <a href="bildirim-detay.php?id=<?= $b['id'] ?>" class="bildirim-card <?= $b['aciliyet'] ?>">
            <div class="d-flex align-items-center gap-3">
                <div class="flex-shrink-0" style="width:44px;height:44px;background:<?= h($b['renk'] ?? '#6b7280') ?>22;border-radius:10px;display:flex;align-items:center;justify-content:center;color:<?= h($b['renk'] ?? '#6b7280') ?>;">
                    <i class="<?= h($b['icon'] ?? 'fas fa-wrench') ?>"></i>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                        <span class="fw-semibold"><?= h($b['baslik']) ?></span>
                        <?= durumEtiketi($b['durum']) ?>
                        <?= aciliyetEtiketi($b['aciliyet']) ?>
                    </div>
                    <div class="d-flex gap-3 text-muted small flex-wrap">
                        <span class="takip-no"><?= h($b['takip_no']) ?></span>
                        <span><i class="fas fa-tag me-1"></i><?= h($b['kategori_adi'] ?? '-') ?></span>
                        <span><i class="fas fa-clock me-1"></i><?= zamanFarki($b['olusturma_tarihi']) ?></span>
                        <?php if ($b['ilce']): ?>
                        <span><i class="fas fa-map-marker-alt me-1"></i><?= h($b['ilce']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <i class="fas fa-chevron-right text-muted d-none d-md-block"></i>
            </div>
        </a>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'inc/footer.php'; ?>
