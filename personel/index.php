<?php
ob_start();
session_start();
require_once 'inc/config.php';
personelKontrolP();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Personel Paneli';
$pid = $_SESSION['admin_id'];

// Benim görevlerim - özet
$stats = [
    'atandi'     => $baglanti->query("SELECT COUNT(*) AS c FROM gorevler WHERE personel_id=$pid AND durum='atandi'")->fetch_assoc()['c'],
    'devam'      => $baglanti->query("SELECT COUNT(*) AS c FROM gorevler WHERE personel_id=$pid AND durum='devam'")->fetch_assoc()['c'],
    'tamamlandi' => $baglanti->query("SELECT COUNT(*) AS c FROM gorevler WHERE personel_id=$pid AND durum='tamamlandi'")->fetch_assoc()['c'],
];

// Son görevler
$sonGorevler = $baglanti->query("
    SELECT g.*, b.takip_no, b.baslik, b.aciliyet, b.durum AS b_durum, b.adres,
           k.kategori_adi, k.icon, k.renk
    FROM gorevler g
    JOIN bildirimler b ON g.bildirim_id = b.id
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    WHERE g.personel_id=$pid
    ORDER BY g.atama_tarihi DESC LIMIT 10
");

include 'inc/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Hoş Geldiniz, <?= h(explode(' ', $_SESSION['admin_ad'])[0]) ?> 👷</h4>
    <p class="text-muted small">Size atanan görevler ve bildirimler aşağıda listelenmektedir.</p>
</div>

<!-- Stat Kartları -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card" style="border-left-color:#f59e0b;">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:#fffbeb;color:#f59e0b;"><i class="fas fa-clock"></i></div>
                <div>
                    <div class="stat-num text-warning"><?= $stats['atandi'] ?></div>
                    <div class="stat-label">Yeni Atanan</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card" style="border-left-color:#3b82f6;">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:#eff6ff;color:#3b82f6;"><i class="fas fa-spinner"></i></div>
                <div>
                    <div class="stat-num text-primary"><?= $stats['devam'] ?></div>
                    <div class="stat-label">Devam Eden</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card" style="border-left-color:#10b981;">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:#f0fdf4;color:#10b981;"><i class="fas fa-check-circle"></i></div>
                <div>
                    <div class="stat-num text-success"><?= $stats['tamamlandi'] ?></div>
                    <div class="stat-label">Tamamlanan</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Son Görevler -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-bold"><i class="fas fa-tasks text-primary me-2"></i>Son Görevler</h6>
        <a href="gorevlerim.php" class="btn btn-sm btn-outline-primary">Tümünü Gör</a>
    </div>
    <div class="card-body p-0">
        <?php if ($sonGorevler->num_rows === 0): ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-clipboard-check fa-2x mb-3 d-block"></i>
            Henüz görev atanmamış.
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Takip No</th>
                        <th>Bildirim</th>
                        <th>Kategori</th>
                        <th>Aciliyet</th>
                        <th>Görev Durumu</th>
                        <th>Atanma</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($g = $sonGorevler->fetch_assoc()): ?>
                    <tr>
                        <td><span class="takip-no"><?= h($g['takip_no']) ?></span></td>
                        <td style="max-width:200px;">
                            <div class="text-truncate small fw-semibold"><?= h($g['baslik']) ?></div>
                            <?php if ($g['adres']): ?><small class="text-muted"><?= h(mb_substr($g['adres'],0,40)) ?></small><?php endif; ?>
                        </td>
                        <td>
                            <small style="color:<?= h($g['renk']??'#6b7280') ?>;">
                                <i class="<?= h($g['icon']??'fas fa-wrench') ?> me-1"></i><?= h($g['kategori_adi']??'-') ?>
                            </small>
                        </td>
                        <td><?= aciliyetEtiketi($g['aciliyet']) ?></td>
                        <td>
                            <?php
                            $gDurumBadge = match($g['durum']) {
                                'atandi'      => '<span class="badge bg-warning text-dark">Atandı</span>',
                                'devam'       => '<span class="badge bg-primary">Devam</span>',
                                'tamamlandi'  => '<span class="badge bg-success">Tamamlandı</span>',
                                default       => '<span class="badge bg-secondary">' . h($g['durum']) . '</span>',
                            };
                            echo $gDurumBadge;
                            ?>
                        </td>
                        <td><small class="text-muted"><?= zamanFarki($g['atama_tarihi']) ?></small></td>
                        <td>
                            <a href="gorev-detay.php?id=<?= $g['id'] ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye me-1"></i>İncele
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'inc/footer.php'; ?>
