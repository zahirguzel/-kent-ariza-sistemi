<?php
ob_start();
session_start();
require_once 'inc/config.php';
adminKontrol();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Birim Yönetimi';
$mesaj = $hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem    = $_POST['islem'] ?? '';
    $birimAdi = trim($_POST['birim_adi'] ?? '');
    $aciklama = trim($_POST['aciklama'] ?? '');
    $renk     = trim($_POST['renk'] ?? '#3b82f6');
    $icon     = trim($_POST['icon'] ?? 'fas fa-building');
    $bid      = intval($_POST['bid'] ?? 0);

    if (in_array($islem, ['ekle','guncelle']) && !$birimAdi) {
        $hata = 'Birim adı zorunludur.';
    } elseif ($islem === 'ekle') {
        $st = $baglanti->prepare("INSERT INTO birimler (birim_adi,aciklama,renk,icon) VALUES (?,?,?,?)");
        $st->bind_param('ssss', $birimAdi, $aciklama, $renk, $icon);
        if ($st->execute()) $mesaj = 'Birim eklendi.'; else $hata = 'Eklenemedi.';
        $st->close();
    } elseif ($islem === 'guncelle' && $bid) {
        $st = $baglanti->prepare("UPDATE birimler SET birim_adi=?,aciklama=?,renk=?,icon=? WHERE id=?");
        $st->bind_param('ssssi', $birimAdi, $aciklama, $renk, $icon, $bid);
        if ($st->execute()) $mesaj = 'Birim güncellendi.'; else $hata = 'Güncellenemedi.';
        $st->close();
    } elseif ($islem === 'sil' && $bid) {
        $katSay = $baglanti->query("SELECT COUNT(*) AS c FROM kategoriler WHERE birim_id=$bid")->fetch_assoc()['c'];
        if ($katSay > 0) $hata = "Bu birime ait $katSay kategori var. Önce kategorileri silun veya farklı birime taşıyın.";
        else { $baglanti->query("DELETE FROM birimler WHERE id=$bid"); $mesaj = 'Birim silindi.'; }
    }
}

$birimler = $baglanti->query("
    SELECT b.*, (SELECT COUNT(*) FROM kategoriler k WHERE k.birim_id=b.id) AS kat_sayi,
                (SELECT COUNT(*) FROM bildirimler bi JOIN kategoriler k2 ON bi.kategori_id=k2.id WHERE k2.birim_id=b.id) AS bil_sayi
    FROM birimler b
    ORDER BY b.birim_adi ASC
");

include 'inc/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0"><i class="fas fa-building text-primary me-2"></i>Birim Yönetimi</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#birimModal">
        <i class="fas fa-plus me-1"></i>Yeni Birim
    </button>
</div>

<?php if ($mesaj): ?><div class="alert alert-success auto-dismiss"><?= h($mesaj) ?></div><?php endif; ?>
<?php if ($hata):  ?><div class="alert alert-danger auto-dismiss"><?= h($hata) ?></div><?php endif; ?>

<div class="row g-3">
    <?php while ($b = $birimler->fetch_assoc()): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <div style="width:44px;height:44px;background:<?= h($b['renk']) ?>22;border-radius:10px;display:flex;align-items:center;justify-content:center;color:<?= h($b['renk']) ?>;flex-shrink:0;font-size:1.1rem;">
                        <i class="<?= h($b['icon']) ?>"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0"><?= h($b['birim_adi']) ?></h6>
                        <?php if ($b['aciklama']): ?><p class="small text-muted mb-0"><?= h($b['aciklama']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="d-flex gap-3 mb-3 small text-muted">
                    <span><i class="fas fa-tags me-1"></i><?= $b['kat_sayi'] ?> kategori</span>
                    <span><i class="fas fa-file-alt me-1"></i><?= $b['bil_sayi'] ?> bildirim</span>
                </div>
                <div class="d-flex gap-2 mt-auto">
                    <button class="btn btn-sm btn-outline-primary flex-grow-1" 
                            onclick="duzenleBirim(<?= $b['id']?>,<?= htmlspecialchars(json_encode($b['birim_adi']),ENT_QUOTES)?>,<?= htmlspecialchars(json_encode($b['aciklama']??''),ENT_QUOTES)?>,<?= htmlspecialchars(json_encode($b['renk']),ENT_QUOTES)?>,<?= htmlspecialchars(json_encode($b['icon']),ENT_QUOTES)?>)">
                        <i class="fas fa-edit me-1"></i>Düzenle
                    </button>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="islem" value="sil">
                        <input type="hidden" name="bid" value="<?= $b['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Birimi silmek istediğinize emin misiniz?')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<!-- Modal -->
<div class="modal fade" id="birimModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalBaslik">Yeni Birim Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="islem" id="formIslem" value="ekle">
                <input type="hidden" name="bid" id="formBid" value="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Birim Adı *</label>
                        <input type="text" name="birim_adi" id="fBirimAdi" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Açıklama</label>
                        <textarea name="aciklama" id="fAciklama" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Renk</label>
                            <input type="color" name="renk" id="fRenk" class="form-control form-control-sm form-control-color" value="#3b82f6">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Font Awesome Icon</label>
                            <input type="text" name="icon" id="fIcon" class="form-control form-control-sm" value="fas fa-building" placeholder="fas fa-building">
                            <small class="text-muted"><a href="https://fontawesome.com/icons" target="_blank" rel="noopener">İcon Bul →</a></small>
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

<script>
function duzenleBirim(id, adi, aciklama, renk, icon) {
    document.getElementById('modalBaslik').textContent = 'Birimi Düzenle';
    document.getElementById('formIslem').value = 'guncelle';
    document.getElementById('formBid').value = id;
    document.getElementById('fBirimAdi').value = adi;
    document.getElementById('fAciklama').value = aciklama;
    document.getElementById('fRenk').value = renk || '#3b82f6';
    document.getElementById('fIcon').value = icon || 'fas fa-building';
    new bootstrap.Modal(document.getElementById('birimModal')).show();
}
</script>

<?php include 'inc/footer.php'; ?>
