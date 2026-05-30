<?php
ob_start();
session_start();
require_once 'inc/config.php';
adminKontrol();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Personel Yönetimi';
$mesaj = $hata = '';

// Birimleri çek
$birimler = $baglanti->query("SELECT * FROM birimler WHERE aktif=1 ORDER BY birim_adi");
$birimList = [];
while ($r = $birimler->fetch_assoc()) $birimList[] = $r;

// Personel Ekle / Güncelle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem    = $_POST['islem'] ?? '';
    $adSoyad  = trim($_POST['ad_soyad'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $telefon  = trim($_POST['telefon'] ?? '');
    $birimId  = intval($_POST['birim_id'] ?? 0);
    $rol      = $_POST['rol'] ?? 'personel';
    if (!in_array($rol, ['personel','birim_sefi'])) $rol = 'personel';
    $sifre    = $_POST['sifre'] ?? '';
    $aktif    = intval($_POST['aktif'] ?? 1);

    if ($islem === 'ekle') {
        if (strlen($adSoyad) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($sifre) < 8) {
            $hata = 'Tüm zorunlu alanları doldurun. Şifre en az 8 karakter olmalı.';
        } else {
            $chk = $baglanti->prepare("SELECT id FROM yoneticiler WHERE email=?");
            $chk->bind_param('s', $email);
            $chk->execute();
            if ($chk->get_result()->num_rows) {
                $hata = 'Bu e-posta zaten kayıtlı.';
            } else {
                $hash = password_hash($sifre, PASSWORD_BCRYPT, ['cost'=>12]);
                $st = $baglanti->prepare("INSERT INTO yoneticiler (ad_soyad, email, sifre, telefon, rol, birim_id, aktif) VALUES (?,?,?,?,?,?,?)");
                $st->bind_param('sssssii', $adSoyad, $email, $hash, $telefon, $rol, $birimId, $aktif);
                $ok = $st->execute();
                $st->close();
                if ($ok) $mesaj = ($rol === 'birim_sefi' ? 'Birim şefi' : 'Personel') . ' başarıyla eklendi.';
                else $hata = 'Kayıt hatası oluştu.';
            }
            $chk->close();
        }
    }

    if ($islem === 'sil') {
        $silId = intval($_POST['sil_id'] ?? 0);
        if ($silId) {
            $baglanti->query("UPDATE yoneticiler SET aktif=0 WHERE id=$silId AND rol IN ('personel','birim_sefi')");
            $mesaj = 'Hesap pasife alındı.';
        }
    }
}

// Personel + Birim şefi listesi
$personeller = $baglanti->query("
    SELECT y.*, bi.birim_adi,
           (SELECT COUNT(*) FROM gorevler g WHERE g.personel_id=y.id AND g.durum != 'tamamlandi') AS aktif_gorev
    FROM yoneticiler y
    LEFT JOIN birimler bi ON y.birim_id = bi.id
    WHERE y.rol IN ('personel','birim_sefi') ORDER BY y.rol ASC, y.aktif DESC, bi.birim_adi, y.ad_soyad
");

include 'inc/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Personel &amp; Birim şefi Yönetimi</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#ekleModal">
        <i class="fas fa-plus me-1"></i>Hesap Ekle
    </button>
</div>

<?php if ($mesaj): ?><div class="alert alert-success auto-dismiss"><?= h($mesaj) ?></div><?php endif; ?>
<?php if ($hata):  ?><div class="alert alert-danger auto-dismiss"><?= h($hata) ?></div><?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ad Soyad</th>
                        <th>Rol</th>
                        <th>E-posta</th>
                        <th>Telefon</th>
                        <th>Birim</th>
                        <th>Aktif Görev</th>
                        <th>Durum</th>
                        <th>Son Giriş</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($personeller->num_rows === 0): ?>
                    <tr><td colspan="8" class="text-center text-muted py-5">Henüz personel eklenmemiş</td></tr>
                    <?php else: while ($p = $personeller->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:34px;height:34px;background:<?= $p['rol']==='birim_sefi'?'#7c3aed22':'#3b82f622' ?>;border-radius:8px;display:flex;align-items:center;justify-content:center;color:<?= $p['rol']==='birim_sefi'?'#7c3aed':'#3b82f6' ?>;font-weight:700;font-size:.8rem;flex-shrink:0;">
                                    <?= strtoupper(substr($p['ad_soyad'],0,1)) ?>
                                </div>
                                <span class="fw-semibold"><?= h($p['ad_soyad']) ?></span>
                            </div>
                        </td>
                        <td>
                            <?php if ($p['rol']==='birim_sefi'): ?>
                            <span class="badge" style="background:#7c3aed;"><i class="fas fa-building me-1"></i>Birim Şefi</span>
                            <?php else: ?>
                            <span class="badge bg-info text-dark"><i class="fas fa-hard-hat me-1"></i>Personel</span>
                            <?php endif; ?>
                        </td>
                        <td><small><?= h($p['email']) ?></small></td>
                        <td><small><?= h($p['telefon'] ?? '-') ?></small></td>
                        <td><small><?= h($p['birim_adi'] ?? 'Birimsiz') ?></small></td>
                        <td>
                            <?php if ($p['aktif_gorev'] > 0): ?>
                            <span class="badge bg-warning text-dark"><?= $p['aktif_gorev'] ?> görev</span>
                            <?php else: ?><span class="text-muted small">-</span><?php endif; ?>
                        </td>
                        <td><?= $p['aktif'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Pasif</span>' ?></td>
                        <td><small class="text-muted"><?= $p['son_giris'] ? zamanFarki($p['son_giris']) : 'Giriş yok' ?></small></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Personeli pasife almak istediğinize emin misiniz?');" style="display:inline;">
                                <input type="hidden" name="islem" value="sil">
                                <input type="hidden" name="sil_id" value="<?= $p['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" <?= !$p['aktif'] ? 'disabled' : '' ?>>
                                    <i class="fas fa-ban"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Ekle Modal -->
<div class="modal fade" id="ekleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus text-primary me-2"></i>Hesap Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="islem" value="ekle">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Ad Soyad *</label>
                            <input type="text" name="ad_soyad" class="form-control form-control-sm" required minlength="3">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">E-posta *</label>
                            <input type="email" name="email" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Şifre * <small class="text-muted fw-normal">(min. 8 karakter)</small></label>
                            <input type="password" name="sifre" class="form-control form-control-sm" required minlength="8">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Telefon</label>
                            <input type="tel" name="telefon" class="form-control form-control-sm" placeholder="05xx xxx xx xx">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Birim *</label>
                            <select name="birim_id" class="form-select form-select-sm" required>
                                <option value="">Seçin...</option>
                                <?php foreach ($birimList as $bi): ?>
                                <option value="<?= $bi['id'] ?>"><?= h($bi['birim_adi']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Rol *</label>
                            <select name="rol" class="form-select form-select-sm" required>
                                <option value="personel">Saha Personeli</option>
                                <option value="birim_sefi">Birim Şefi (Bildirimleri atar)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save me-1"></i>Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'inc/footer.php'; ?>
