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
        $hata = 'Geçerli bir e-posta giriniz.';
    } else {
        $stmt = $baglanti->prepare("SELECT * FROM yoneticiler WHERE email=? AND aktif=1 AND rol='personel'");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $personel = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($personel && password_verify($sifre, $personel['sifre'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']    = $personel['id'];
            $_SESSION['admin_ad']    = $personel['ad_soyad'];
            $_SESSION['admin_rol']   = $personel['rol'];
            $_SESSION['admin_birim'] = $personel['birim_id'];
            $baglanti->query("UPDATE yoneticiler SET son_giris=NOW() WHERE id={$personel['id']}");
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
    <title>Personel Girişi | İskenderun Kent Arıza Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Inter',sans-serif; background:linear-gradient(135deg,#064e3b 0%,#065f46 100%); min-height:100vh; display:flex; align-items:center; }
        .card { border-radius:16px; }
        .form-control,.btn { border-radius:8px; }
    </style>
</head>
<body>
<div class="container py-5">
<div class="mx-auto" style="max-width:420px;">
    <div class="text-center mb-4">
        <div style="width:60px;height:60px;background:#059669;border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:1.5rem;color:white;">
            <i class="fas fa-hard-hat"></i>
        </div>
        <h4 class="text-white fw-bold">Personel Girişi</h4>
        <p class="text-white-50 small">İskenderun Kent Arıza Sistemi</p>
    </div>

    <?php if ($hata): ?>
    <div class="alert alert-danger small py-2"><?= htmlspecialchars($hata, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="card shadow-lg p-4">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-semibold">E-posta</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted small"></i></span>
                    <input type="email" name="email" class="form-control border-start-0" required placeholder="ornek@iskenderun.bel.tr"
                           value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>">
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">Şifre</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted small"></i></span>
                    <input type="password" name="sifre" id="sifreInp" class="form-control border-start-0" required placeholder="••••••••">
                    <button type="button" class="btn btn-light border border-start-0"
                            onclick="const i=document.getElementById('sifreInp');i.type=i.type==='password'?'text':'password';">
                        <i class="fas fa-eye text-muted small"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                <i class="fas fa-sign-in-alt me-2"></i>Giriş Yap
            </button>
        </form>
    </div>

    <div class="text-center mt-4">
        <a href="../index.php" class="text-white-50 small text-decoration-none">
            <i class="fas fa-arrow-left me-1"></i>Ana Sayfaya Dön
        </a>
        &nbsp;|&nbsp;
        <a href="../admin/signin.php" class="text-white-50 small text-decoration-none">
            <i class="fas fa-shield-alt me-1"></i>Admin Girişi
        </a>
    </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
