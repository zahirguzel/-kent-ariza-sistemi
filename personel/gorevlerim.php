<?php
ob_start();
session_start();
require_once 'inc/config.php';
personelKontrolP();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Görevlerim';
$pid = $_SESSION['admin_id'];

$durum = $_GET['durum'] ?? '';
$durumCond = '';
$durumlar = ['atandi','devam','tamamlandi'];
if ($durum && in_array($durum, $durumlar)) $durumCond = "AND g.durum='$durum'";

$gorevler = $baglanti->query("
    SELECT g.*, b.takip_no, b.baslik, b.aciliyet, b.durum AS b_durum, b.lat, b.lng, b.adres, b.mahalle, b.ilce,
           k.kategori_adi, k.icon, k.renk
    FROM gorevler g
    JOIN bildirimler b ON g.bildirim_id = b.id
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    WHERE g.personel_id=$pid $durumCond
    ORDER BY FIELD(b.aciliyet,'acil','yuksek','orta','dusuk'), g.atama_tarihi DESC
");

include 'inc/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0"><i class="fas fa-tasks text-primary me-2"></i>Görevlerim</h4>
</div>

<!-- Filtre -->
<div class="d-flex gap-2 flex-wrap mb-4">
    <a href="gorevlerim.php" class="btn btn-sm <?= !$durum ? 'btn-primary' : 'btn-outline-secondary' ?>">Tümü</a>
    <a href="?durum=atandi" class="btn btn-sm <?= $durum==='atandi' ? 'btn-warning' : 'btn-outline-warning' ?> text-dark">Yeni Atanan</a>
    <a href="?durum=devam" class="btn btn-sm <?= $durum==='devam' ? 'btn-primary' : 'btn-outline-primary' ?>">Devam Eden</a>
    <a href="?durum=tamamlandi" class="btn btn-sm <?= $durum==='tamamlandi' ? 'btn-success' : 'btn-outline-success' ?>">Tamamlanan</a>
</div>

<?php if ($gorevler->num_rows === 0): ?>
<div class="text-center py-5">
    <div style="font-size:3rem;color:#d1d5db;"><i class="fas fa-clipboard-check"></i></div>
    <p class="text-muted mt-3">Bu filtrede görev bulunamadı.</p>
</div>
<?php else: ?>
<div class="d-flex flex-column gap-3">
    <?php while ($g = $gorevler->fetch_assoc()): ?>
    <div class="card <?= in_array($g['aciliyet'],['acil','yuksek']) ? 'border-danger' : '' ?>">
        <div class="card-body">
            <div class="row align-items-start g-3">
                <div class="col-md-8">
                    <div class="d-flex align-items-start gap-3">
                        <div style="width:42px;height:42px;background:<?= h($g['renk']??'#6b7280') ?>22;border-radius:10px;display:flex;align-items:center;justify-content:center;color:<?= h($g['renk']??'#6b7280') ?>;flex-shrink:0;">
                            <i class="<?= h($g['icon']??'fas fa-wrench') ?>"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="fw-bold"><?= h($g['baslik']) ?></span>
                                <?= aciliyetEtiketi($g['aciliyet']) ?>
                            </div>
                            <div class="d-flex flex-wrap gap-2 text-muted small">
                                <span class="takip-no"><?= h($g['takip_no']) ?></span>
                                <span><i class="fas fa-tag me-1"></i><?= h($g['kategori_adi']??'-') ?></span>
                                <?php if ($g['adres']): ?><span><i class="fas fa-map-marker-alt me-1"></i><?= h(mb_substr($g['adres'],0,50)) ?></span><?php endif; ?>
                                <span><i class="fas fa-calendar me-1"></i>Atanma: <?= zamanFarki($g['atama_tarihi']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 d-flex align-items-center justify-content-md-end gap-2 flex-wrap">
                    <?php
                    $gDurumBadge = match($g['durum']) {
                        'atandi'     => '<span class="badge bg-warning text-dark">Yeni Atandı</span>',
                        'devam'      => '<span class="badge bg-primary">Devam Ediyor</span>',
                        'tamamlandi' => '<span class="badge bg-success">Tamamlandı</span>',
                        default      => '<span class="badge bg-secondary">' . h($g['durum']) . '</span>',
                    };
                    echo $gDurumBadge;
                    ?>
                    <a href="gorev-detay.php?id=<?= $g['id'] ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-eye me-1"></i>Detay & Güncelle
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<?php include 'inc/footer.php'; ?>
