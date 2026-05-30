<?php
ob_start();
session_start();
require_once 'inc/config.php';
birimSefiKontrolB();

$birimId  = $_SESSION['admin_birim_id'] ?? 0;
$birimAdi = $_SESSION['admin_birim_adi'] ?? '';
$sayfa_basligi = 'Gösterge Paneli';

// İstatistikler
$toplam    = $baglanti->query("SELECT COUNT(*) FROM bildirimler WHERE atanan_birim_id=$birimId")->fetch_row()[0] ?? 0;
$bekleyen  = $baglanti->query("SELECT COUNT(*) FROM bildirimler WHERE atanan_birim_id=$birimId AND durum='birime_atandi'")->fetch_row()[0] ?? 0;
$devamEden = $baglanti->query("SELECT COUNT(*) FROM bildirimler WHERE atanan_birim_id=$birimId AND durum IN ('atandi','devam_ediyor')")->fetch_row()[0] ?? 0;
$cozulen   = $baglanti->query("SELECT COUNT(*) FROM bildirimler WHERE atanan_birim_id=$birimId AND durum='cozuldu'")->fetch_row()[0] ?? 0;

// Son bildirimler
$sonBildirimler = $baglanti->query("
    SELECT b.*, k.kategori_adi, k.renk AS kat_renk, k.icon AS kat_icon
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    WHERE b.atanan_birim_id = $birimId
    ORDER BY b.olusturma_tarihi DESC LIMIT 8
");

include 'inc/header.php';
?>

<!-- İstatistik Kartlar -->
<div class="row g-3 mb-4">
    <?php
    $kartlar = [
        ['Toplam Bildirim',   $toplam,    'fa-list-alt',    '#7c3aed', '#ede9fe'],
        ['Atanmayı Bekleyen', $bekleyen,  'fa-clock',       '#dc2626', '#fef2f2'],
        ['Devam Eden',        $devamEden, 'fa-spinner',     '#2563eb', '#eff6ff'],
        ['Çözülen',           $cozulen,   'fa-check-circle','#16a34a', '#f0fdf4'],
    ];
    foreach ($kartlar as [$lbl, $val, $ico, $renk, $bg]): ?>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body d-flex align-items-center gap-3">
                <div style="width:48px;height:48px;border-radius:12px;background:<?= $bg ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="fas <?= $ico ?>" style="color:<?= $renk ?>;font-size:1.2rem;"></i>
                </div>
                <div>
                    <div class="fw-bold fs-4" style="color:<?= $renk ?>;"><?= $val ?></div>
                    <div class="text-muted small"><?= $lbl ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Son Bildirimler -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-bold"><i class="fas fa-list text-primary me-2"></i>Son Bildirimler</h6>
        <a href="bildirimler.php" class="btn btn-sm btn-outline-primary">Tümünü Gör</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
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
                    <?php if ($sonBildirimler->num_rows === 0): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Henüz bildirim yok</td></tr>
                    <?php else: ?>
                    <?php while ($r = $sonBildirimler->fetch_assoc()): ?>
                    <tr>
                        <td><span class="takip-no text-xs"><?= h($r['takip_no']) ?></span></td>
                        <td class="fw-semibold small"><?= h(mb_strimwidth($r['baslik'],0,50,'...','UTF-8')) ?></td>
                        <td>
                            <span class="badge" style="background:<?= h($r['kat_renk']??'#6b7280') ?>22;color:<?= h($r['kat_renk']??'#6b7280') ?>;">
                                <i class="<?= h($r['kat_icon']??'fas fa-wrench') ?> me-1"></i><?= h($r['kategori_adi']??'-') ?>
                            </span>
                        </td>
                        <td><?= aciliyetEtiketi($r['aciliyet']) ?></td>
                        <td><?= durumEtiketi($r['durum']) ?></td>
                        <td><small class="text-muted"><?= date('d.m.Y', strtotime($r['olusturma_tarihi'])) ?></small></td>
                        <td>
                            <a href="bildirim-detay.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'inc/footer.php'; ?>
