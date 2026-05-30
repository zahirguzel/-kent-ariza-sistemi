<?php
// Oturum ve bağlantı başlat
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($baglanti)) {
    $configPath = $_SERVER['DOCUMENT_ROOT'] . '/kentariza_sistemi/inc/config.php';
    require_once $configPath;
}
$ayar = getAyar($baglanti);
$aktifSayfa = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($sayfa_basligi ?? ($ayar['site_adi'] ?? 'Kent Arıza Sistemi')) ?></title>
    <meta name="description" content="<?= h($ayar['site_slogan'] ?? '') ?>">

    <!-- Favicon -->
    <link rel="icon" href="<?= BASE_URL ?>/assets/img/favicon.png" type="image/png">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
            <div class="brand-icon">
                <i class="fas fa-city"></i>
            </div>
            <div class="lh-sm">
                <span class="fw-bold d-block" style="font-size:1rem;">İskenderun</span>
                <small class="opacity-75" style="font-size:0.7rem;">Kent Arıza Sistemi</small>
            </div>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto ms-3">
                <li class="nav-item">
                    <a class="nav-link <?= $aktifSayfa == 'index' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">
                        <i class="fas fa-home me-1"></i>Ana Sayfa
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $aktifSayfa == 'bildirim-yap' ? 'active' : '' ?>" href="<?= BASE_URL ?>/bildirim-yap.php">
                        <i class="fas fa-plus-circle me-1"></i>Bildirim Yap
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $aktifSayfa == 'sorgula' ? 'active' : '' ?>" href="<?= BASE_URL ?>/sorgula.php">
                        <i class="fas fa-search me-1"></i>Takip Sorgula
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $aktifSayfa == 'harita' ? 'active' : '' ?>" href="<?= BASE_URL ?>/harita.php">
                        <i class="fas fa-map-marked-alt me-1"></i>Harita
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav gap-1">
                <?php if (isset($_SESSION['kullanici_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                            <div class="avatar-sm bg-white text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:32px;height:32px;font-size:0.8rem;font-weight:700;">
                                <?= strtoupper(substr($_SESSION['kullanici_ad'], 0, 1)) ?>
                            </div>
                            <span><?= h(explode(' ', $_SESSION['kullanici_ad'])[0]) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>/bildirimlerim.php"><i class="fas fa-list me-2 text-primary"></i>Bildirimlerim</a></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>/profilim.php"><i class="fas fa-user me-2 text-primary"></i>Profilim</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Çıkış Yap</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/giris.php"><i class="fas fa-sign-in-alt me-1"></i>Giriş Yap</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-warning btn-sm text-dark fw-semibold ms-1" href="<?= BASE_URL ?>/kayit.php">
                            <i class="fas fa-user-plus me-1"></i>Üye Ol
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<!-- /NAVBAR -->
