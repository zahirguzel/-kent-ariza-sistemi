<?php
ob_start();
session_start();
require_once 'inc/config.php';

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Üye Ol - ' . $ayar['site_adi'];
$hata = '';

if (isset($_SESSION['kullanici_id'])) {
    header("Location: bildirimlerim.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adSoyad = trim($_POST['ad_soyad'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $sifre   = $_POST['sifre'] ?? '';
    $sifre2  = $_POST['sifre2'] ?? '';

    if (strlen($adSoyad) < 3) {
        $hata = 'Ad Soyad en az 3 karakter olmalıdır.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir e-posta adresi giriniz.';
    } elseif (strlen($sifre) < 8) {
        $hata = 'Şifre en az 8 karakter olmalıdır.';
    } elseif ($sifre !== $sifre2) {
        $hata = 'Şifreler uyuşmuyor.';
    } else {
        // Email benzersizlik kontrolü
        $chk = $baglanti->prepare("SELECT id FROM kullanicilar WHERE email=?");
        $chk->bind_param('s', $email);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $hata = 'Bu e-posta adresi zaten kayıtlı. Giriş yapın.';
        } else {
            $hash = password_hash($sifre, PASSWORD_BCRYPT, ['cost' => 12]);
            $st = $baglanti->prepare("INSERT INTO kullanicilar (ad_soyad, email, telefon, sifre) VALUES (?,?,?,?)");
            $st->bind_param('ssss', $adSoyad, $email, $telefon, $hash);
            if ($st->execute()) {
                $id = $baglanti->insert_id;
                session_regenerate_id(true);
                $_SESSION['kullanici_id'] = $id;
                $_SESSION['kullanici_ad'] = $adSoyad;
                $_SESSION['kullanici_email'] = $email;
                header("Location: bildirimlerim.php?hosgeldin=1");
                exit;
            } else {
                $hata = 'Kayıt sırasında bir hata oluştu.';
            }
            $st->close();
        }
        $chk->close();
    }
}

include 'inc/header.php';
?>
<div style="min-height:calc(100vh - 300px);display:flex;align-items:center;padding:2rem 0;">
<div class="container">
<div class="row justify-content-center">
<div class="col-sm-10 col-md-8 col-lg-5">

    <div class="text-center mb-4">
        <div style="width:64px;height:64px;background:linear-gradient(135deg,#1d4ed8,#3b82f6);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:1.6rem;color:white;">
            <i class="fas fa-user-plus"></i>
        </div>
        <h2 class="fw-bold">Üye Ol</h2>
        <p class="text-muted">İskenderun Kent Arıza Sistemi</p>
    </div>

    <?php if ($hata): ?>
    <div class="alert alert-danger auto-dismiss"><i class="fas fa-exclamation-circle me-2"></i><?= h($hata) ?></div>
    <?php endif; ?>

    <div class="card shadow-lg border-0" style="border-radius:16px;">
        <div class="card-body p-4">
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Ad Soyad <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-user text-muted"></i></span>
                        <input type="text" name="ad_soyad" class="form-control border-start-0" required
                               minlength="3" maxlength="100"
                               placeholder="Ahmet Yılmaz"
                               value="<?= h($_POST['ad_soyad'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">E-posta Adresi <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted"></i></span>
                        <input type="email" name="email" class="form-control border-start-0" required
                               placeholder="ornek@mail.com"
                               value="<?= h($_POST['email'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Telefon <small class="text-muted fw-normal">(İsteğe bağlı)</small></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-phone text-muted"></i></span>
                        <input type="tel" name="telefon" class="form-control border-start-0"
                               placeholder="05xx xxx xx xx"
                               value="<?= h($_POST['telefon'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Şifre <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                        <input type="password" name="sifre" id="sifre1" class="form-control border-start-0" required
                               minlength="8" placeholder="En az 8 karakter">
                        <button type="button" class="btn btn-light border border-start-0"
                                onclick="const i=document.getElementById('sifre1');i.type=i.type==='password'?'text':'password';">
                            <i class="fas fa-eye text-muted"></i>
                        </button>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Şifre Tekrar <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                        <input type="password" name="sifre2" id="sifre2" class="form-control border-start-0" required
                               minlength="8" placeholder="Şifreyi tekrar girin">
                    </div>
                </div>
                <p class="text-muted small mb-3">
                    Kaydolarak <a href="#" class="text-primary text-decoration-none">gizlilik politikamızı</a> ve
                    <a href="#" class="text-primary text-decoration-none">kullanım koşullarımızı</a> kabul etmiş olursunuz.
                </p>
                <button type="submit" class="btn btn-primary w-100 btn-lg">
                    <i class="fas fa-user-plus me-2"></i>Üye Ol
                </button>
            </form>
        </div>
    </div>
    <div class="text-center mt-4">
        <p class="text-muted mb-0">Zaten hesabınız var mı?
            <a href="giris.php" class="fw-bold text-primary text-decoration-none">Giriş Yapın</a>
        </p>
    </div>
</div>
</div>
</div>
</div>
<?php include 'inc/footer.php'; ?>
