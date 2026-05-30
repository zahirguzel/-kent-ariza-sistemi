<?php
ob_start();
session_start();
require_once 'inc/config.php';

$mesaj = $hata = '';

if (isset($_SESSION['admin_id']) && $_SESSION['admin_rol'] === 'birim_sefi') {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $sifre = trim($_POST['sifre'] ?? '');

    if (!$email || !$sifre) {
        $hata = 'E-posta ve şifre zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir e-posta giriniz.';
    } else {
        $stmt = $baglanti->prepare("
            SELECT y.*, b.birim_adi
            FROM yoneticiler y
            LEFT JOIN birimler b ON y.birim_id = b.id
            WHERE y.email=? AND y.aktif=1 AND y.rol='birim_sefi'
        ");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $sef = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($sef && password_verify($sifre, $sef['sifre'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = $sef['id'];
            $_SESSION['admin_ad']       = $sef['ad_soyad'];
            $_SESSION['admin_rol']      = $sef['rol'];
            $_SESSION['admin_email']    = $sef['email'];
            $_SESSION['admin_birim_id'] = $sef['birim_id'];
            $_SESSION['admin_birim_adi']= $sef['birim_adi'] ?? '';
            $baglanti->query("UPDATE yoneticiler SET son_giris=NOW() WHERE id={$sef['id']}");
            header("Location: index.php");
            exit;
        } else {
            $hata = 'Geçersiz e-posta veya şifre.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Birim Şefi Girişi | İskenderun Kent Arıza Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Inter',sans-serif; background:linear-gradient(135deg,#1e1b4b 0%,#4c1d95 100%); min-height:100vh; display:flex; align-items:center; }
        .login-card { background:white; border-radius:16px; max-width:420px; width:100%; margin:0 auto; box-shadow:0 25px 50px rgba(0,0,0,.4); }
        .form-control,.btn { border-radius:8px; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="login-card p-5">
        <div class="text-center mb-4">
            <div style="width:64px;height:64px;background:#7c3aed;border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;color:white;font-size:1.8rem;">
                <i class="fas fa-building"></i>
            </div>
            <h4 class="fw-bold mb-1">Birim Şefi Girişi</h4>
            <p class="text-muted small">İskenderun Kent Arıza Sistemi</p>
        </div>

        <?php if ($hata): ?>
        <div class="alert alert-danger small"><i class="fas fa-exclamation-circle me-1"></i><?= h($hata) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-semibold">E-posta</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-envelope text-muted"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="birimsefisi@iskenderun.bel.tr"
                           value="<?= h($_POST['email'] ?? '') ?>" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">Şifre</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" name="sifre" class="form-control" placeholder="••••••••" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background:#7c3aed;border-color:#7c3aed;">
                <i class="fas fa-sign-in-alt me-2"></i>Giriş Yap
            </button>
        </form>

        <div class="text-center mt-4 pt-3 border-top">
            <small class="text-muted">
                <a href="<?= BASE_URL ?>/admin/signin.php" class="text-decoration-none me-3"><i class="fas fa-shield-alt me-1"></i>Admin Girişi</a>
                <a href="<?= BASE_URL ?>/personel/signin.php" class="text-decoration-none"><i class="fas fa-hard-hat me-1"></i>Personel Girişi</a>
            </small>
        </div>
    </div>
</div>
</body>
</html>
