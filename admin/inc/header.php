<?php
$ayar = isset($baglanti) ? getAyar($baglanti) : [];
$adminAd = $_SESSION['admin_ad'] ?? 'Admin';
$adminRol = $_SESSION['admin_rol'] ?? 'admin';
$aktifSayfa = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($sayfa_basligi ?? 'Admin Paneli') ?> | <?= h($ayar['site_adi'] ?? '') ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Ana CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <!-- Admin CSS -->
    <link href="<?= BASE_URL ?>/assets/css/admin.css" rel="stylesheet">
</head>
<body class="admin-body">

<!-- SIDEBAR -->
<nav class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
        <div class="d-flex align-items-center gap-2">
            <div style="width:36px;height:36px;background:rgba(59,130,246,.3);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#93c5fd;">
                <i class="fas fa-city"></i>
            </div>
            <div>
                <div class="text-white fw-bold" style="font-size:.85rem;line-height:1.2;">İskenderun Arıza</div>
                <div class="text-muted" style="font-size:.7rem;">Yönetim Paneli</div>
            </div>
        </div>
    </div>

    <div class="py-2">
        <div class="px-4 py-2" style="font-size:.65rem;font-weight:700;letter-spacing:.1em;color:rgba(255,255,255,.3);text-transform:uppercase;">ANA MENÜ</div>
        <?php
        $menuItems = [
            ['index.php',       'fa-tachometer-alt', 'Gösterge Paneli'],
            ['bildirimler.php', 'fa-list-alt',        'Bildirimler'],
            ['harita.php',      'fa-map-marked-alt',  'Harita Görünümü'],
            ['istatistikler.php','fa-chart-bar',      'İstatistikler'],
        ];
        foreach ($menuItems as [$href, $icon, $label]):
        $aktif = ($aktifSayfa === pathinfo($href, PATHINFO_FILENAME)) ? 'active' : '';
        ?>
        <a href="<?= BASE_URL ?>/admin/<?= $href ?>" class="nav-link <?= $aktif ?>">
            <i class="fas <?= $icon ?>"></i><?= $label ?>
        </a>
        <?php endforeach; ?>

        <div class="px-4 py-2 mt-3" style="font-size:.65rem;font-weight:700;letter-spacing:.1em;color:rgba(255,255,255,.3);text-transform:uppercase;">YÖNETİM</div>
        <?php
        $yonetimItems = [
            ['kullanicilar.php', 'fa-users',          'Kullanıcılar'],
            ['personel.php',     'fa-hard-hat',        'Personel'],
            ['birimler.php',     'fa-building',        'Birimler'],
            ['kategoriler.php',  'fa-tags',            'Kategoriler'],
            ['ayarlar.php',      'fa-cog',             'Sistem Ayarları'],
        ];
        foreach ($yonetimItems as [$href, $icon, $label]):
        $aktif = ($aktifSayfa === pathinfo($href, PATHINFO_FILENAME)) ? 'active' : '';
        ?>
        <a href="<?= BASE_URL ?>/admin/<?= $href ?>" class="nav-link <?= $aktif ?>">
            <i class="fas <?= $icon ?>"></i><?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div style="position:absolute;bottom:0;left:0;right:0;padding:1rem;border-top:1px solid rgba(255,255,255,.08);">
        <div class="d-flex align-items-center gap-2">
            <div style="width:32px;height:32px;background:#3b82f6;border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:.8rem;flex-shrink:0;">
                <?= strtoupper(substr($adminAd, 0, 1)) ?>
            </div>
            <div class="flex-grow-1" style="min-width:0;">
                <div class="text-white fw-semibold" style="font-size:.8rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= h($adminAd) ?></div>
                <div class="text-muted" style="font-size:.7rem;">Sistem Yöneticisi</div>
            </div>
            <a href="<?= BASE_URL ?>/admin/logout.php" class="text-danger" title="Çıkış Yap"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</nav>
<!-- /SIDEBAR -->

<div class="admin-content">
    <!-- TOP BAR -->
    <div class="admin-topbar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <button id="sidebarToggle" class="btn btn-sm btn-light d-lg-none">
                <i class="fas fa-bars"></i>
            </button>
            <h6 class="mb-0 fw-bold text-muted" style="font-size:.85rem;"><?= h($sayfa_basligi ?? '') ?></h6>
        </div>
        <div class="d-flex align-items-center gap-3">
            <?php
            $bekleyen = $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE durum='beklemede'")->fetch_assoc()['c'];
            if ($bekleyen > 0):
            ?>
            <a href="<?= BASE_URL ?>/admin/bildirimler.php?durum=beklemede" class="btn btn-sm btn-warning text-dark position-relative">
                <i class="fas fa-bell me-1"></i>
                <span class="badge bg-danger position-absolute top-0 start-100 translate-middle rounded-pill" style="font-size:.65rem;"><?= $bekleyen ?></span>
                <?= $bekleyen ?> Yeni
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/index.php" target="_blank" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-external-link-alt me-1"></i>Siteyi Gör
            </a>
        </div>
    </div>
    <!-- /TOP BAR -->

    <!-- Ana İçerik Başlangıç -->
    <div class="p-4">
