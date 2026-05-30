<?php
ob_start();
session_start();
require_once 'inc/config.php';
adminKontrol();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Bildirim Yönetimi';

// Filtreler
$durum    = $_GET['durum']    ?? '';
$aciliyet = $_GET['aciliyet'] ?? '';
$kategori = intval($_GET['kategori'] ?? 0);
$sayfa    = max(1, intval($_GET['sayfa'] ?? 1));
$limit    = 20;
$offset   = ($sayfa - 1) * $limit;

$where = ['1=1'];
$durumlar   = ['beklemede','incelemede','atandi','devam_ediyor','cozuldu','reddedildi'];
$aciliyetler = ['dusuk','orta','yuksek','acil'];
if ($durum && in_array($durum, $durumlar))        $where[] = "b.durum = '$durum'";
if ($aciliyet && in_array($aciliyet, $aciliyetler)) $where[] = "b.aciliyet = '$aciliyet'";
if ($kategori > 0) $where[] = "b.kategori_id = $kategori";

// Arama
$arama = trim($_GET['arama'] ?? '');
if ($arama) {
    $aramaEsc = $baglanti->real_escape_string($arama);
    $where[] = "(b.baslik LIKE '%$aramaEsc%' OR b.takip_no LIKE '%$aramaEsc%' OR b.adres LIKE '%$aramaEsc%')";
}

$whereStr = implode(' AND ', $where);

$toplam = $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler b WHERE $whereStr")->fetch_assoc()['c'];
$sayfaSayisi = ceil($toplam / $limit);

$bildirimler = $baglanti->query("
    SELECT b.*, k.kategori_adi, k.icon, k.renk, bi.birim_adi,
           u.ad_soyad AS kullanici_adi
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    LEFT JOIN birimler bi ON k.birim_id = bi.id
    LEFT JOIN kullanicilar u ON b.kullanici_id = u.id
    WHERE $whereStr
    ORDER BY FIELD(b.aciliyet,'acil','yuksek','orta','dusuk'), b.olusturma_tarihi DESC
    LIMIT $limit OFFSET $offset
");

// Kategorileri filtre için çek
$katFiltreler = $baglanti->query("SELECT id, kategori_adi FROM kategoriler WHERE aktif=1 ORDER BY kategori_adi");

include 'inc/header.php';
?>

<!-- Üst Çubuk -->
<div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Bildirim Yönetimi</h4>
        <p class="text-muted small mb-0">Toplam <strong><?= number_format($toplam) ?></strong> bildirim<?= $whereStr !== '1=1' ? ' (filtreli)' : '' ?></p>
    </div>
</div>

<!-- Filtreler -->
<div class="card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="arama" class="form-control form-control-sm"
                           placeholder="Ara: başlık, takip no, adres..." value="<?= h($arama) ?>">
                </div>
                <div class="col-md-2">
                    <select name="durum" class="form-select form-select-sm">
                        <option value="">Tüm Durumlar</option>
                        <?php foreach (['beklemede'=>'Beklemede','incelemede'=>'İncelemede','atandi'=>'Atandı','devam_ediyor'=>'Devam Ediyor','cozuldu'=>'Çözüldü','reddedildi'=>'Reddedildi'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $durum === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="aciliyet" class="form-select form-select-sm">
                        <option value="">Tüm Aciliyetler</option>
                        <?php foreach (['dusuk'=>'Düşük','orta'=>'Orta','yuksek'=>'Yüksek','acil'=>'ACİL'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $aciliyet === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="kategori" class="form-select form-select-sm">
                        <option value="">Tüm Kategoriler</option>
                        <?php while ($k = $katFiltreler->fetch_assoc()): ?>
                        <option value="<?= $k['id'] ?>" <?= $kategori === $k['id'] ? 'selected' : '' ?>><?= h($k['kategori_adi']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="fas fa-search me-1"></i>Ara</button>
                    <a href="bildirimler.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Hızlı Filtre Butonları -->
<div class="d-flex gap-2 flex-wrap mb-3">
    <?php
    $hizliFiltreler = [
        ['', '', 'Tümü', 'secondary'],
        ['beklemede', '', 'Beklemede', 'warning'],
        ['incelemede', '', 'İncelemede', 'info'],
        ['', 'acil', 'ACİL', 'danger'],
        ['atandi', '', 'Atandı', 'primary'],
        ['devam_ediyor', '', 'Devam', 'primary'],
        ['cozuldu', '', 'Çözüldü', 'success'],
    ];
    foreach ($hizliFiltreler as [$d, $a, $lbl, $renk]):
        $aktif = ($durum === $d && $aciliyet === $a);
        $href = 'bildirimler.php?' . http_build_query(array_filter(['durum'=>$d,'aciliyet'=>$a]));
    ?>
    <a href="<?= $href ?>" class="btn btn-sm btn-<?= $aktif ? '' : 'outline-' ?><?= $renk ?>"><?= $lbl ?></a>
    <?php endforeach; ?>
</div>

<!-- Tablo -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Takip No</th>
                        <th>Başlık</th>
                        <th>Kategori</th>
                        <th>Aciliyet</th>
                        <th>Durum</th>
                        <th>Vatandaş</th>
                        <th>Tarih</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($bildirimler->num_rows === 0): ?>
                    <tr><td colspan="9" class="text-center text-muted py-5"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>Sonuç bulunamadı</td></tr>
                    <?php else: while ($b = $bildirimler->fetch_assoc()): ?>
                    <tr class="<?= in_array($b['aciliyet'],['acil','yuksek']) ? $b['aciliyet'].'-satir' : '' ?>">
                        <td class="text-muted small"><?= $b['id'] ?></td>
                        <td><span class="takip-no"><?= h($b['takip_no']) ?></span></td>
                        <td style="max-width:200px;">
                            <div class="text-truncate fw-semibold small" title="<?= h($b['baslik']) ?>"><?= h($b['baslik']) ?></div>
                            <?php if ($b['tekrar_sayisi'] > 1): ?>
                            <span class="badge bg-danger mb-1"><?= $b['tekrar_sayisi'] ?> Kez Bildirildi</span><br>
                            <?php endif; ?>
                            <?php if ($b['ilce']): ?><small class="text-muted"><i class="fas fa-map-marker-alt me-1"></i><?= h($b['ilce']) ?></small><?php endif; ?>
                        </td>
                        <td>
                            <small style="color:<?= h($b['renk'] ?? '#6b7280') ?>;">
                                <i class="<?= h($b['icon'] ?? 'fas fa-wrench') ?> me-1"></i><?= h($b['kategori_adi'] ?? '-') ?>
                            </small>
                        </td>
                        <td><?= aciliyetEtiketi($b['aciliyet']) ?></td>
                        <td><?= durumEtiketi($b['durum']) ?></td>
                        <td><small><?= h($b['kullanici_adi'] ?? 'Misafir') ?></small></td>
                        <td><small class="text-muted"><?= zamanFarki($b['olusturma_tarihi']) ?></small></td>
                        <td class="actions">
                            <a href="bildirim-detay.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-primary" title="Detay &amp; Yönet">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($sayfaSayisi > 1): ?>
    <div class="card-footer bg-white border-top">
        <nav>
            <ul class="pagination pagination-sm mb-0 justify-content-center">
                <?php for ($s = 1; $s <= $sayfaSayisi; $s++):
                    $params = array_filter(['durum'=>$durum,'aciliyet'=>$aciliyet,'kategori'=>$kategori,'arama'=>$arama,'sayfa'=>$s]);
                ?>
                <li class="page-item <?= $sayfa === $s ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query($params) ?>"><?= $s ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php include 'inc/footer.php'; ?>
