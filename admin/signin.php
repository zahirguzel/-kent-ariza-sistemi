<?php
ob_start();
session_start();
require_once 'inc/config.php';

$mesaj = $hata = '';

if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $sifre = trim($_POST['sifre'] ?? '');

    if (!$email || !$sifre) {
        $hata = 'E-posta ve şifre zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir e-posta adresi giriniz.';
    } else {
        $stmt = $baglanti->prepare("SELECT * FROM yoneticiler WHERE email=? AND aktif=1 AND rol='admin'");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($sifre, $admin['sifre'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']  = $admin['id'];
            $_SESSION['admin_ad']  = $admin['ad_soyad'];
            $_SESSION['admin_rol'] = $admin['rol'];
            $_SESSION['admin_email'] = $admin['email'];
            $baglanti->query("UPDATE yoneticiler SET son_giris=NOW() WHERE id={$admin['id']}");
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
    <title>Admin Girişi | İskenderun Kent Arıza Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%); min-height: 100vh; display: flex; align-items: center; }
        .login-card { background: white; border-radius: 16px; max-width: 420px; width: 100%; margin: 0 auto; box-shadow: 0 25px 50px rgba(0,0,0,.4); }
        .form-control { border-radius: 8px; }
        .btn { border-radius: 8px; }
    </style>
</head>
<body>
<div class="container py-5">
<div class="login-card p-4">
    <div class="text-center mb-4">
        <div style="width:60px;height:60px;background:linear-gradient(135deg,#1e293b,#334155);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:1.5rem;color:#3b82f6;">
            <i class="fas fa-shield-alt"></i>
        </div>
        <h4 class="fw-bold">Yönetici Girişi</h4>
        <p class="text-muted small">İskenderun Kent Arıza Sistemi</p>
    </div>

    <?php if ($hata): ?>
    <div class="alert alert-danger small py-2 mb-3"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($hata, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label class="form-label small fw-semibold">E-posta</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted small"></i></span>
                <input type="email" name="email" class="form-control border-start-0" required
                       placeholder="admin@iskenderun.bel.tr"
                       value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label small fw-semibold">Şifre</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted small"></i></span>
                <input type="password" name="sifre" id="sifreInp" class="form-control border-start-0" required placeholder="••••••••">
                <button type="button" class="btn btn-light border border-start-0 px-3"
                        onclick="const i=document.getElementById('sifreInp');i.type=i.type==='password'?'text':'password';">
                    <i class="fas fa-eye text-muted small"></i>
                </button>
            </div>
        </div>
        <button type="submit" class="btn btn-dark w-100 py-2 fw-semibold">
            <i class="fas fa-sign-in-alt me-2"></i>Giriş Yap
        </button>
    </form>

    <div class="text-center mt-4 pt-3 border-top">
        <a href="../index.php" class="text-muted small text-decoration-none">
            <i class="fas fa-arrow-left me-1"></i>Ana Sayfaya Dön
        </a>
    </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
