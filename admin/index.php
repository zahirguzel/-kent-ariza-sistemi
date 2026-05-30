<?php
ob_start();
session_start();
require_once 'inc/config.php';
adminKontrol();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Gösterge Paneli';

// İstatistikler
$stats = [
    'toplam'        => $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler")->fetch_assoc()['c'],
    'beklemede'     => $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE durum='beklemede'")->fetch_assoc()['c'],
    'devam'         => $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE durum IN('incelemede','atandi','devam_ediyor')")->fetch_assoc()['c'],
    'cozuldu'       => $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE durum='cozuldu'")->fetch_assoc()['c'],
    'reddedildi'    => $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE durum='reddedildi'")->fetch_assoc()['c'],
    'kullanici'     => $baglanti->query("SELECT COUNT(*) AS c FROM kullanicilar WHERE aktif=1")->fetch_assoc()['c'],
    'bugun'         => $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE DATE(olusturma_tarihi)=CURDATE()")->fetch_assoc()['c'],
    'acil'          => $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE aciliyet='acil' AND durum NOT IN('cozuldu','reddedildi')")->fetch_assoc()['c'],
];

// Son bildirimler
$sonBildirimler = $baglanti->query("
    SELECT b.*, k.kategori_adi, k.icon, k.renk, u.ad_soyad AS kullanici_adi
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    LEFT JOIN kullanicilar u ON b.kullanici_id = u.id
    ORDER BY b.olusturma_tarihi DESC LIMIT 8
");

// Kategori dağılımı
$katDagilim = $baglanti->query("
    SELECT k.kategori_adi, COUNT(b.id) AS adet
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    GROUP BY k.id ORDER BY adet DESC LIMIT 6
");

include 'inc/header.php';
?>

<!-- İSTATİSTİK KARTLARI -->
<div class="row g-3 mb-4">
    <?php
    $statKartlar = [
        ['Toplam Bildirim', $stats['toplam'],     'fa-file-alt',            '#3b82f6', 'blue'],
        ['Bekleyen',        $stats['beklemede'],  'fa-clock',               '#f59e0b', 'amber'],
        ['İşlem Sürecinde', $stats['devam'],      'fa-spinner',             '#06b6d4', 'blue'],
        ['Çözüldü',         $stats['cozuldu'],    'fa-check-circle',        '#10b981', 'green'],
        ['ACİL Bildirim',   $stats['acil'],       'fa-exclamation-triangle','#ef4444', 'red'],
        ['Bugün Gelen',     $stats['bugun'],      'fa-calendar-day',        '#8b5cf6', 'purple'],
        ['Kayıtlı Üye',     $stats['kullanici'],  'fa-users',               '#3b82f6', 'blue'],
        ['Reddedildi',      $stats['reddedildi'], 'fa-times-circle',        '#6b7280', ''],
    ];
    foreach ($statKartlar as [$lbl, $val, $ico, $renk, $cls]):
    ?>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card <?= $cls ?>">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:<?= $renk ?>22;color:<?= $renk ?>;">
                    <i class="fas <?= $ico ?>"></i>
                </div>
                <div>
                    <div class="stat-num" style="color:<?= $renk ?>;"><?= number_format($val) ?></div>
                    <div class="stat-label"><?= $lbl ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <!-- Son Bildirimler Tablosu -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold"><i class="fas fa-list text-primary me-2"></i>Son Bildirimler</h6>
                <a href="bildirimler.php" class="btn btn-sm btn-outline-primary">Tümü</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Takip No</th>
                                <th>Başlık</th>
                                <th>Kategori</th>
                                <th>Aciliyet</th>
                                <th>Durum</th>
                                <th>Tarih</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($b = $sonBildirimler->fetch_assoc()): ?>
                            <tr class="<?= in_array($b['aciliyet'],['acil','yuksek']) ? $b['aciliyet'].'-satir' : '' ?>">
                                <td><span class="takip-no"><?= h($b['takip_no']) ?></span></td>
                                <td style="max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    <?= h($b['baslik']) ?>
                                </td>
                                <td><small><?= h($b['kategori_adi'] ?? '-') ?></small></td>
                                <td><?= aciliyetEtiketi($b['aciliyet']) ?></td>
                                <td><?= durumEtiketi($b['durum']) ?></td>
                                <td><small class="text-muted"><?= zamanFarki($b['olusturma_tarihi']) ?></small></td>
                                <td class="actions">
                                    <a href="bildirim-detay.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary" title="Detay">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Sağ Kolon -->
    <div class="col-lg-4">
        <!-- Kategori Dağılımı -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0 fw-bold"><i class="fas fa-chart-pie text-primary me-2"></i>Kategori Dağılımı</h6>
            </div>
            <div class="card-body p-0">
                <?php
                $total = max($stats['toplam'], 1);
                while ($r = $katDagilim->fetch_assoc()):
                    $pct = round(($r['adet'] / $total) * 100, 1);
                ?>
                <div class="px-3 py-2 border-bottom">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-semibold"><?= h($r['kategori_adi'] ?? 'Tanımsız') ?></small>
                        <span class="badge bg-light text-dark border"><?= $r['adet'] ?></span>
                    </div>
                    <div class="progress" style="height:5px;border-radius:4px;">
                        <div class="progress-bar bg-primary" style="width:<?= $pct ?>%;"></div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Hızlı Eylemler -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0 fw-bold"><i class="fas fa-bolt text-primary me-2"></i>Hızlı Eylemler</h6>
            </div>
            <div class="card-body d-flex flex-column gap-2">
                <a href="bildirimler.php?durum=beklemede" class="btn btn-warning text-dark">
                    <i class="fas fa-clock me-2"></i>Bekleyen Bildirimleri İncele
                    <?php if ($stats['beklemede']): ?>
                    <span class="badge bg-dark ms-1"><?= $stats['beklemede'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="bildirimler.php?aciliyet=acil" class="btn btn-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>Acil Bildirimler
                    <?php if ($stats['acil']): ?>
                    <span class="badge bg-dark ms-1"><?= $stats['acil'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="personel.php" class="btn btn-outline-primary">
                    <i class="fas fa-hard-hat me-2"></i>Personel Yönetimi
                </a>
                <a href="istatistikler.php" class="btn btn-outline-secondary">
                    <i class="fas fa-chart-bar me-2"></i>Detaylı İstatistikler
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'inc/footer.php'; ?>
