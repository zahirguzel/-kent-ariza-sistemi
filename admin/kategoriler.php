<?php
ob_start();
session_start();
require_once 'inc/config.php';
adminKontrol();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Kategori Yönetimi';
$mesaj = $hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem      = $_POST['islem'] ?? '';
    $katAdi     = trim($_POST['kategori_adi'] ?? '');
    $birimId    = intval($_POST['birim_id'] ?? 0);
    $icon       = trim($_POST['icon'] ?? 'fas fa-wrench');
    $renk       = trim($_POST['renk'] ?? '#3b82f6');
    $oncelik    = intval($_POST['oncelik'] ?? 0);
    $kid        = intval($_POST['kid'] ?? 0);

    if (in_array($islem, ['ekle','guncelle']) && (!$katAdi || !$birimId)) {
        $hata = 'Kategori adı ve birim zorunludur.';
    } elseif ($islem === 'ekle') {
        $st = $baglanti->prepare("INSERT INTO kategoriler (kategori_adi,birim_id,icon,renk,oncelik) VALUES (?,?,?,?,?)");
        $st->bind_param('sissi', $katAdi, $birimId, $icon, $renk, $oncelik);
        if ($st->execute()) $mesaj = 'Kategori eklendi.'; else $hata = 'Eklenemedi.';
        $st->close();
    } elseif ($islem === 'guncelle' && $kid) {
        $st = $baglanti->prepare("UPDATE kategoriler SET kategori_adi=?,birim_id=?,icon=?,renk=?,oncelik=? WHERE id=?");
        $st->bind_param('sissii', $katAdi, $birimId, $icon, $renk, $oncelik, $kid);
        if ($st->execute()) $mesaj = 'Kategori güncellendi.'; else $hata = 'Güncellenemedi.';
        $st->close();
    } elseif ($islem === 'sil' && $kid) {
        $bilSay = $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE kategori_id=$kid")->fetch_assoc()['c'];
        if ($bilSay > 0) $hata = "Bu kategoriye atanmış $bilSay bildirim var. Önce bildirimleri farklı kategoriye taşıyın.";
        else { $baglanti->query("DELETE FROM kategoriler WHERE id=$kid"); $mesaj = 'Kategori silindi.'; }
    } elseif ($islem === 'toggle' && $kid) {
        $row = $baglanti->query("SELECT aktif FROM kategoriler WHERE id=$kid")->fetch_assoc();
        $yeni = $row['aktif'] ? 0 : 1;
        $baglanti->query("UPDATE kategoriler SET aktif=$yeni WHERE id=$kid");
        $mesaj = $yeni ? 'Aktif edildi.' : 'Pasife alındı.';
    }
}

$birimler = $baglanti->query("SELECT id, birim_adi FROM birimler ORDER BY birim_adi ASC");
$birimListesi = [];
while ($bRow = $birimler->fetch_assoc()) $birimListesi[$bRow['id']] = $bRow['birim_adi'];
$birimler->free();

$kategoriler = $baglanti->query("
    SELECT k.*, b.birim_adi,
           (SELECT COUNT(*) FROM bildirimler bi WHERE bi.kategori_id=k.id) AS bil_sayi
    FROM kategoriler k
    LEFT JOIN birimler b ON k.birim_id = b.id
    ORDER BY b.birim_adi ASC, k.oncelik ASC, k.kategori_adi ASC
");

include 'inc/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0"><i class="fas fa-tags text-primary me-2"></i>Kategori Yönetimi</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#katModal">
        <i class="fas fa-plus me-1"></i>Yeni Kategori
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
                        <th style="width:50px;"></th>
                        <th>Kategori Adı</th>
                        <th>Birim</th>
                        <th class="text-center">Bildirim</th>
                        <th class="text-center">Öncelik</th>
                        <th class="text-center">Durum</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($k = $kategoriler->fetch_assoc()): ?>
                    <tr class="<?= !$k['aktif'] ? 'table-light text-muted' : '' ?>">
                        <td>
                            <div style="width:36px;height:36px;background:<?= h($k['renk']) ?>22;border-radius:8px;display:flex;align-items:center;justify-content:center;color:<?= h($k['renk']) ?>;">
                                <i class="<?= h($k['icon']) ?>"></i>
                            </div>
                        </td>
                        <td class="fw-semibold small"><?= h($k['kategori_adi']) ?></td>
                        <td><small class="text-muted"><?= h($k['birim_adi'] ?? '-') ?></small></td>
                        <td class="text-center">
                            <?= $k['bil_sayi'] > 0
                                ? '<a href="bildirimler.php?kategori_id='.$k['id'].'" class="badge bg-primary text-decoration-none">'.$k['bil_sayi'].'</a>'
                                : '<span class="text-muted small">0</span>'; ?>
                        </td>
                        <td class="text-center"><small><?= $k['oncelik'] ?></small></td>
                        <td class="text-center">
                            <?= $k['aktif']
                                ? '<span class="badge bg-success-subtle text-success">Aktif</span>'
                                : '<span class="badge bg-danger-subtle text-danger">Pasif</span>' ?>
                        </td>
                        <td>
                            <div class="d-flex gap-1 justify-content-end">
                                <button class="btn btn-sm btn-outline-primary" title="Düzenle"
                                        onclick="duzenleKat(<?= $k['id']?>,<?= htmlspecialchars(json_encode($k['kategori_adi']),ENT_QUOTES) ?>,<?= intval($k['birim_id'])?>,<?= htmlspecialchars(json_encode($k['icon']),ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($k['renk']),ENT_QUOTES) ?>,<?= intval($k['oncelik'])?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="islem" value="toggle">
                                    <input type="hidden" name="kid" value="<?= $k['id'] ?>">
                                    <button type="submit" class="btn btn-sm <?= $k['aktif']?'btn-outline-warning':'btn-outline-success' ?>" title="<?= $k['aktif']?'Pasife Al':'Aktif Et' ?>">
                                        <i class="fas <?= $k['aktif']?'fa-pause':'fa-play' ?>"></i>
                                    </button>
                                </form>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="islem" value="sil">
                                    <input type="hidden" name="kid" value="<?= $k['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Sil"
                                            onclick="return confirm('Bu kategoriyi silmek istediğinize emin misiniz?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="katModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="katModalBaslik">Yeni Kategori Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="islem" id="katIslem" value="ekle">
                <input type="hidden" name="kid" id="katId" value="">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Kategori Adı *</label>
                        <input type="text" name="kategori_adi" id="fKatAdi" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Birim *</label>
                        <select name="birim_id" id="fBirimId" class="form-select form-select-sm" required>
                            <option value="">Birim Seç</option>
                            <?php foreach ($birimListesi as $bid => $bad): ?>
                            <option value="<?= $bid ?>"><?= h($bad) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Font Awesome Icon</label>
                        <input type="text" name="icon" id="fKatIcon" class="form-control form-control-sm" value="fas fa-wrench"
                               placeholder="fas fa-wrench">
                        <small class="text-muted"><a href="https://fontawesome.com/icons" target="_blank" rel="noopener">İcon Bul →</a></small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Renk</label>
                        <input type="color" name="renk" id="fKatRenk" class="form-control form-control-sm form-control-color" value="#3b82f6">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Öncelik</label>
                        <input type="number" name="oncelik" id="fKatOncelik" class="form-control form-control-sm" value="0" min="0">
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
function duzenleKat(id, adi, birimId, icon, renk, oncelik) {
    document.getElementById('katModalBaslik').textContent = 'Kategori Düzenle';
    document.getElementById('katIslem').value = 'guncelle';
    document.getElementById('katId').value = id;
    document.getElementById('fKatAdi').value = adi;
    document.getElementById('fBirimId').value = birimId;
    document.getElementById('fKatIcon').value = icon || 'fas fa-wrench';
    document.getElementById('fKatRenk').value = renk || '#3b82f6';
    document.getElementById('fKatOncelik').value = oncelik || 0;
    new bootstrap.Modal(document.getElementById('katModal')).show();
}
</script>

<?php include 'inc/footer.php'; ?>
