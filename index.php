<?php
ob_start();
session_start();
require_once 'inc/config.php';
$ayar = getAyar($baglanti);
$sayfa_basligi = 'Ana Sayfa - ' . $ayar['site_adi'];

// İstatistikler
$stats = [];
$stats['toplam']     = $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler")->fetch_assoc()['c'];
$stats['beklemede']  = $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE durum='beklemede'")->fetch_assoc()['c'];
$stats['devam']      = $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE durum IN('incelemede','atandi','devam_ediyor')")->fetch_assoc()['c'];
$stats['cozuldu']    = $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE durum='cozuldu'")->fetch_assoc()['c'];

// Son 5 Bildirim
$sonBildirimler = $baglanti->query("
    SELECT b.*, k.kategori_adi, k.icon, k.renk
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    ORDER BY b.olusturma_tarihi DESC LIMIT 5
");

include 'inc/header.php';
?>

<!-- HERO -->
<section class="hero-section">
    <div class="container position-relative">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="badge bg-warning text-dark mb-3 px-3 py-2" style="font-size:.85rem;">
                    <i class="fas fa-map-marker-alt me-1"></i>İskenderun Belediyesi
                </div>
                <h1 class="hero-title mb-3">
                    Şehrimizdeki Sorunları<br><span style="color:#fbbf24;">Birlikte Çözelim</span>
                </h1>
                <p class="hero-subtitle mb-4">
                    Çukur, bozuk yol, patlak boru, arızalı aydınlatma... Gördüğünüz her sorunu
                    harita üzerinden konumunu belirterek bize bildirin. Ekiplerimiz en kısa sürede müdahale etsin.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="bildirim-yap.php" class="btn btn-warning btn-lg text-dark fw-bold shadow">
                        <i class="fas fa-plus-circle me-2"></i>Bildirim Yap
                    </a>
                    <a href="sorgula.php" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-search me-2"></i>Takip Sorgula
                    </a>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block text-end">
                <div style="font-size:8rem;opacity:.15;"><i class="fas fa-city"></i></div>
            </div>
        </div>
    </div>
</section>

<!-- İSTATİSTİKLER -->
<section class="py-4 bg-white border-bottom">
    <div class="container">
        <div class="row g-3 justify-content-center">
            <div class="col-6 col-md-3">
                <div class="stat-card" style="border-left-color:#3b82f6;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon" style="background:#eff6ff;color:#3b82f6;"><i class="fas fa-file-alt"></i></div>
                        <div>
                            <div class="stat-num text-primary"><?= number_format($stats['toplam']) ?></div>
                            <div class="stat-label">Toplam Bildirim</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card" style="border-left-color:#f59e0b;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon" style="background:#fffbeb;color:#f59e0b;"><i class="fas fa-clock"></i></div>
                        <div>
                            <div class="stat-num text-warning"><?= number_format($stats['beklemede']) ?></div>
                            <div class="stat-label">Beklemede</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card" style="border-left-color:#06b6d4;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon" style="background:#ecfeff;color:#06b6d4;"><i class="fas fa-spinner"></i></div>
                        <div>
                            <div class="stat-num" style="color:#06b6d4;"><?= number_format($stats['devam']) ?></div>
                            <div class="stat-label">İşlem Sürecinde</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card" style="border-left-color:#10b981;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon" style="background:#f0fdf4;color:#10b981;"><i class="fas fa-check-circle"></i></div>
                        <div>
                            <div class="stat-num text-success"><?= number_format($stats['cozuldu']) ?></div>
                            <div class="stat-label">Çözüldü</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ANA İÇERİK -->
<section class="py-5">
    <div class="container">
        <div class="row g-4">

            <!-- Sol: Son Bildirimler -->
            <div class="col-lg-7">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="h5 fw-bold mb-0"><i class="fas fa-list text-primary me-2"></i>Son Bildirimler</h2>
                    <a href="harita.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-map me-1"></i>Haritada Gör</a>
                </div>
                <div class="d-flex flex-column gap-3">
                    <?php while ($b = $sonBildirimler->fetch_assoc()): ?>
                    <a href="bildirim-detay.php?id=<?= $b['id'] ?>" class="bildirim-card <?= $b['aciliyet'] ?>">
                        <div class="d-flex align-items-start gap-3">
                            <div class="flex-shrink-0" style="width:42px;height:42px;background:<?= h($b['renk'] ?? '#6b7280') ?>22;border-radius:10px;display:flex;align-items:center;justify-content:center;color:<?= h($b['renk'] ?? '#6b7280') ?>;">
                                <i class="<?= h($b['icon'] ?? 'fas fa-wrench') ?>"></i>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-semibold text-truncate" style="max-width:280px;"><?= h($b['baslik']) ?></span>
                                    <?= aciliyetEtiketi($b['aciliyet']) ?>
                                    <?= durumEtiketi($b['durum']) ?>
                                </div>
                                <div class="text-muted small mt-1">
                                    <span class="takip-no"><?= h($b['takip_no']) ?></span>
                                    <span class="ms-2"><i class="fas fa-map-marker-alt me-1"></i><?= h($b['ilce'] ?? 'İskenderun') ?></span>
                                    <span class="ms-2"><i class="fas fa-clock me-1"></i><?= zamanFarki($b['olusturma_tarihi']) ?></span>
                                </div>
                            </div>
                        </div>
                    </a>
                    <?php endwhile; ?>
                </div>
                <div class="text-center mt-4">
                    <a href="harita.php" class="btn btn-primary"><i class="fas fa-arrow-right me-2"></i>Tüm Bildirimleri Gör</a>
                </div>
            </div>

            <!-- Sağ: Hızlı Bildirim + Nasıl Çalışır -->
            <div class="col-lg-5">
                <!-- Hızlı Sorgula -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-search text-primary me-2"></i>Takip No ile Sorgula</h6>
                    </div>
                    <div class="card-body">
                        <form action="sorgula.php" method="GET">
                            <div class="input-group">
                                <input type="text" name="takip_no" class="form-control"
                                       placeholder="BLD-20260401-0001"
                                       pattern="BLD-\d{8}-\d{4}"
                                       oninput="this.value=this.value.toUpperCase()"
                                       style="font-family:monospace;font-size:.9rem;">
                                <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                            </div>
                            <small class="text-muted mt-1 d-block">Takip numaranız bildirim yapıldığında e-posta ile gönderilir.</small>
                        </form>
                    </div>
                </div>

                <!-- Nasıl Çalışır -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-info-circle text-primary me-2"></i>Nasıl Çalışır?</h6>
                    </div>
                    <div class="card-body p-0">
                        <?php
                        $adimlar = [
                            ['fas fa-user-plus','#3b82f6','1. Kayıt Olun','Ücretsiz hesap oluşturun.'],
                            ['fas fa-map-pin',  '#f59e0b','2. Konumu Belirleyin','Harita üzerinde arıza noktasını işaretleyin.'],
                            ['fas fa-camera',   '#10b981','3. Fotoğraf Çekin','Sorunun fotoğrafını yükleyin.'],
                            ['fas fa-paper-plane','#6366f1','4. Gönderin','Takip numaranız anında oluşturulsun.'],
                        ];
                        foreach ($adimlar as [$icon, $renk, $baslik, $acik]):
                        ?>
                        <div class="d-flex align-items-start gap-3 p-3 border-bottom">
                            <div style="width:36px;height:36px;background:<?= $renk ?>22;border-radius:8px;display:flex;align-items:center;justify-content:center;color:<?= $renk ?>;flex-shrink:0;">
                                <i class="<?= $icon ?> small"></i>
                            </div>
                            <div>
                                <div class="fw-semibold" style="font-size:.88rem;"><?= $baslik ?></div>
                                <div class="text-muted" style="font-size:.8rem;"><?= $acik ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <div class="p-3">
                            <a href="bildirim-yap.php" class="btn btn-primary w-100">
                                <i class="fas fa-plus-circle me-2"></i>Hemen Bildirim Yap
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php include 'inc/footer.php'; ?>
