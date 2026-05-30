<?php
ob_start();
session_start();
require_once 'inc/config.php';

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Giriş Yap - ' . $ayar['site_adi'];
$mesaj = $hata = '';

if (isset($_SESSION['kullanici_id'])) {
    header("Location: bildirimlerim.php");
    exit;
}

$redirect = trim($_GET['redirect'] ?? 'bildirimlerim.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $sifre = trim($_POST['sifre'] ?? '');

    if (!$email || !$sifre) {
        $hata = 'E-posta ve şifre alanları zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir e-posta adresi giriniz.';
    } else {
        $stmt = $baglanti->prepare("SELECT * FROM kullanicilar WHERE email = ? AND aktif = 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $kullanici = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($kullanici && password_verify($sifre, $kullanici['sifre'])) {
            session_regenerate_id(true);
            $_SESSION['kullanici_id'] = $kullanici['id'];
            $_SESSION['kullanici_ad'] = $kullanici['ad_soyad'];
            $_SESSION['kullanici_email'] = $kullanici['email'];

            // Son giriş güncelle
            $baglanti->query("UPDATE kullanicilar SET son_giris=NOW() WHERE id={$kullanici['id']}");

            header("Location: " . $redirect);
            exit;
        } else {
            $hata = 'E-posta veya şifre yanlış. Lütfen tekrar deneyin.';
        }
    }
}

include 'inc/header.php';
?>
<div style="min-height:calc(100vh - 300px);display:flex;align-items:center;padding:2rem 0;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-sm-10 col-md-7 col-lg-5">
                <div class="text-center mb-4">
                    <div style="width:64px;height:64px;background:linear-gradient(135deg,#1d4ed8,#3b82f6);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:1.6rem;color:white;">
                        <i class="fas fa-city"></i>
                    </div>
                    <h2 class="fw-bold">Giriş Yap</h2>
                    <p class="text-muted">İskenderun Kent Arıza Sistemi</p>
                </div>

                <?php if ($hata): ?>
                <div class="alert alert-danger auto-dismiss"><i class="fas fa-exclamation-circle me-2"></i><?= h($hata) ?></div>
                <?php endif; ?>

                <div class="card shadow-lg border-0" style="border-radius:16px;">
                    <div class="card-body p-4">
                        <form action="" method="POST">
                            <input type="hidden" name="redirect" value="<?= h($redirect) ?>">
                            <div class="mb-3">
                                <label class="form-label">E-posta Adresi</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted"></i></span>
                                    <input type="email" name="email" class="form-control border-start-0"
                                           placeholder="ornek@mail.com" required
                                           value="<?= h($_POST['email'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Şifre</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                                    <input type="password" name="sifre" id="sifreInp" class="form-control border-start-0" placeholder="••••••••" required>
                                    <button type="button" class="btn btn-light border border-start-0"
                                            onclick="const i=document.getElementById('sifreInp');i.type=i.type==='password'?'text':'password';">
                                        <i class="fas fa-eye text-muted"></i>
                                    </button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 btn-lg mt-2">
                                <i class="fas fa-sign-in-alt me-2"></i>Giriş Yap
                            </button>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <p class="text-muted mb-0">Hesabınız yok mu?
                        <a href="kayit.php" class="fw-bold text-primary text-decoration-none">Üye Olun</a>
                    </p>
                </div>

                <div class="text-center mt-2">
                    <a href="admin/signin.php" class="text-muted small text-decoration-none">
                        <i class="fas fa-lock me-1"></i>Yönetici Girişi
                    </a>
                    &nbsp;|&nbsp;
                    <a href="personel/signin.php" class="text-muted small text-decoration-none">
                        <i class="fas fa-hard-hat me-1"></i>Personel Girişi
                    </a>
                    &nbsp;|&nbsp;
                    <a href="birim/signin.php" class="text-muted small text-decoration-none">
                        <i class="fas fa-building me-1"></i>Birim Girişi
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'inc/footer.php'; ?>
