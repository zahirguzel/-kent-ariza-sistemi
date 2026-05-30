<?php
$ayar    = isset($baglanti) ? getAyar($baglanti) : [];
$sefAd   = $_SESSION['admin_ad']   ?? 'Birim Şefi';
$sefBirimId  = $_SESSION['admin_birim_id'] ?? 0;
$sefBirimAdi = $_SESSION['admin_birim_adi'] ?? 'Birim';
$aktifSayfa  = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($sayfa_basligi ?? 'Birim Paneli') ?> | <?= h($sefBirimAdi) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/admin.css" rel="stylesheet">
</head>
<body class="admin-body">

<nav class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
        <div class="d-flex align-items-center gap-2">
            <div style="width:36px;height:36px;background:rgba(124,58,237,.4);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#c4b5fd;">
                <i class="fas fa-building"></i>
            </div>
            <div>
                <div class="text-white fw-bold" style="font-size:.8rem;line-height:1.2;"><?= h($sefBirimAdi) ?></div>
                <div class="text-muted" style="font-size:.7rem;">Birim Şefi Paneli</div>
            </div>
        </div>
    </div>
    <div class="py-2">
        <?php
        $menuItems = [
            ['index.php',      'fa-tachometer-alt', 'Gösterge Paneli'],
            ['bildirimler.php','fa-list-alt',        'Gelen Bildirimler'],
        ];
        foreach ($menuItems as [$href, $icon, $label]):
            $aktif = ($aktifSayfa === pathinfo($href, PATHINFO_FILENAME)) ? 'active' : '';
        ?>
        <a href="<?= BASE_URL ?>/birim/<?= $href ?>" class="nav-link <?= $aktif ?>">
            <i class="fas <?= $icon ?>"></i><?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>
    <div style="position:absolute;bottom:0;left:0;right:0;padding:1rem;border-top:1px solid rgba(255,255,255,.08);">
        <div class="d-flex align-items-center gap-2">
            <div style="width:32px;height:32px;background:#7c3aed;border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:.8rem;flex-shrink:0;">
                <?= strtoupper(substr($sefAd,0,1)) ?>
            </div>
            <div class="flex-grow-1" style="min-width:0;">
                <div class="text-white fw-semibold" style="font-size:.8rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= h($sefAd) ?></div>
                <div class="text-muted" style="font-size:.7rem;"><?= h($sefBirimAdi) ?></div>
            </div>
            <a href="<?= BASE_URL ?>/birim/logout.php" class="text-danger" title="Çıkış"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</nav>

<div class="admin-content">
    <div class="admin-topbar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <button id="sidebarToggle" class="btn btn-sm btn-light d-lg-none"><i class="fas fa-bars"></i></button>
            <h6 class="mb-0 fw-bold text-muted" style="font-size:.85rem;"><?= h($sayfa_basligi ?? '') ?></h6>
        </div>
        <a href="<?= BASE_URL ?>/index.php" target="_blank" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-external-link-alt me-1"></i>Siteyi Gör
        </a>
    </div>
    <div class="p-4">
