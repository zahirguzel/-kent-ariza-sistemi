<?php
ob_start();
session_start();
require_once 'inc/config.php';
birimSefiKontrolB();

$birimId  = $_SESSION['admin_birim_id'] ?? 0;
$sayfa_basligi = 'Gelen Bildirimler';

// Filtreler
$durum    = $_GET['durum'] ?? '';
$aciliyet = $_GET['aciliyet'] ?? '';
$sayfa    = max(1, intval($_GET['sayfa'] ?? 1));
$perSayfa = 15;
$offset   = ($sayfa - 1) * $perSayfa;

$where = ["b.atanan_birim_id = $birimId"];
if ($durum)    $where[] = "b.durum='" . $baglanti->real_escape_string($durum) . "'";
if ($aciliyet) $where[] = "b.aciliyet='" . $baglanti->real_escape_string($aciliyet) . "'";
$whereStr = implode(' AND ', $where);

$toplam = $baglanti->query("SELECT COUNT(*) FROM bildirimler b WHERE $whereStr")->fetch_row()[0];
$toplamSayfa = max(1, ceil($toplam / $perSayfa));

$bildirimler = $baglanti->query("
    SELECT b.*, k.kategori_adi, k.renk AS kat_renk, k.icon AS kat_icon,
           u.ad_soyad AS kullanici_adi,
           (SELECT y.ad_soyad FROM gorevler g JOIN yoneticiler y ON g.personel_id=y.id
            WHERE g.bildirim_id=b.id ORDER BY g.id DESC LIMIT 1) AS atanan_personel
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id=k.id
    LEFT JOIN kullanicilar u ON b.kullanici_id=u.id
    WHERE $whereStr
    ORDER BY FIELD(b.aciliyet,'acil','yuksek','orta','dusuk'), b.olusturma_tarihi DESC
    LIMIT $perSayfa OFFSET $offset
");

include 'inc/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <h4 class="fw-bold mb-0"><i class="fas fa-list-alt text-primary me-2"></i>Gelen Bildirimler
        <span class="badge bg-secondary ms-2"><?= $toplam ?></span>
    </h4>
</div>

<!-- Filtreler -->
<div class="card mb-4">
    <div class="card-body py-2">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label class="form-label small mb-1">Durum</label>
                <select name="durum" class="form-select form-select-sm" style="width:160px;" onchange="this.form.submit()">
                    <option value="">Tüm Durumlar</option>
                    <?php foreach (['birime_atandi'=>'Atanmayı Bekleyen','atandi'=>'Personele Atandı','devam_ediyor'=>'Devam Ediyor','cozuldu'=>'Çözüldü','reddedildi'=>'Reddedildi'] as $v=>$l): ?>
                    <option value="<?= $v ?>" <?= $durum===$v?'selected':'' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label small mb-1">Aciliyet</label>
                <select name="aciliyet" class="form-select form-select-sm" style="width:140px;" onchange="this.form.submit()">
                    <option value="">Tümü</option>
                    <?php foreach (['acil'=>'ACİL','yuksek'=>'Yüksek','orta'=>'Orta','dusuk'=>'Düşük'] as $v=>$l): ?>
                    <option value="<?= $v ?>" <?= $aciliyet===$v?'selected':'' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($durum || $aciliyet): ?>
            <a href="bildirimler.php" class="btn btn-sm btn-outline-secondary mt-3">Temizle</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Takip No</th>
                        <th>Başlık</th>
                        <th>Kategori</th>
                        <th>Aciliyet</th>
                        <th>Durum</th>
                        <th>Atanan Personel</th>
                        <th>Tarih</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($bildirimler->num_rows === 0): ?>
                    <tr><td colspan="8" class="text-center text-muted py-5">Bildirim bulunamadı</td></tr>
                    <?php else: ?>
                    <?php while ($r = $bildirimler->fetch_assoc()): ?>
                    <tr>
                        <td><span class="takip-no"><?= h($r['takip_no']) ?></span></td>
                        <td class="fw-semibold small" style="max-width:200px;"><?= h(mb_strimwidth($r['baslik'],0,60,'...','UTF-8')) ?></td>
                        <td>
                            <span class="badge" style="background:<?= h($r['kat_renk']??'#6b7280') ?>22;color:<?= h($r['kat_renk']??'#6b7280') ?>;">
                                <i class="<?= h($r['kat_icon']??'fas fa-wrench') ?> me-1"></i><?= h($r['kategori_adi']??'-') ?>
                            </span>
                        </td>
                        <td><?= aciliyetEtiketi($r['aciliyet']) ?></td>
                        <td><?= durumEtiketi($r['durum']) ?></td>
                        <td>
                            <?php if ($r['atanan_personel']): ?>
                            <small class="text-success"><i class="fas fa-user-check me-1"></i><?= h($r['atanan_personel']) ?></small>
                            <?php else: ?>
                            <small class="text-warning"><i class="fas fa-clock me-1"></i>Atanmadı</small>
                            <?php endif; ?>
                        </td>
                        <td><small class="text-muted"><?= date('d.m.Y H:i', strtotime($r['olusturma_tarihi'])) ?></small></td>
                        <td>
                            <a href="bildirim-detay.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye me-1"></i>İncele
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($toplamSayfa > 1): ?>
    <div class="card-footer">
        <nav><ul class="pagination pagination-sm mb-0">
            <?php for ($i = 1; $i <= $toplamSayfa; $i++): ?>
            <li class="page-item <?= $i===$sayfa?'active':'' ?>">
                <a class="page-link" href="?sayfa=<?= $i ?>&durum=<?= urlencode($durum) ?>&aciliyet=<?= urlencode($aciliyet) ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>

<?php include 'inc/footer.php'; ?>
