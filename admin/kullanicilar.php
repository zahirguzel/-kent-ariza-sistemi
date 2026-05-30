<?php
ob_start();
session_start();
require_once 'inc/config.php';
adminKontrol();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Kullanıcı Yönetimi';
$mesaj = $hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';
    $uid = intval($_POST['uid'] ?? 0);

    if ($islem === 'toggle' && $uid) {
        $row = $baglanti->query("SELECT aktif FROM kullanicilar WHERE id=$uid")->fetch_assoc();
        $yeni = $row['aktif'] ? 0 : 1;
        $baglanti->query("UPDATE kullanicilar SET aktif=$yeni WHERE id=$uid");
        $mesaj = $yeni ? 'Kullanıcı aktif edildi.' : 'Kullanıcı pasife alındı.';
    }
}

// Arama ve filtreleme
$arama = trim($_GET['arama'] ?? '');
$aktifFilter = $_GET['aktif'] ?? '';
$sayfa = max(1, intval($_GET['sayfa'] ?? 1));
$limit = 25;
$offset = ($sayfa - 1) * $limit;

$where = 'WHERE 1=1';
if ($arama) { $esc = $baglanti->real_escape_string($arama); $where .= " AND (ad_soyad LIKE '%$esc%' OR email LIKE '%$esc%' OR telefon LIKE '%$esc%')"; }
if ($aktifFilter !== '') { $where .= " AND aktif=" . intval($aktifFilter); }

$toplam = $baglanti->query("SELECT COUNT(*) AS c FROM kullanicilar $where")->fetch_assoc()['c'];
$toplamSayfa = max(1, ceil($toplam / $limit));

$kullanicilar = $baglanti->query("
    SELECT k.*, (SELECT COUNT(*) FROM bildirimler b WHERE b.kullanici_id=k.id) AS bil_sayi
    FROM kullanicilar k
    $where
    ORDER BY k.kayit_tarihi DESC
    LIMIT $limit OFFSET $offset
");

include 'inc/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0"><i class="fas fa-users text-primary me-2"></i>Kullanıcı Yönetimi</h4>
    <span class="badge bg-secondary">Toplam: <?= $toplam ?></span>
</div>

<?php if ($mesaj): ?><div class="alert alert-success auto-dismiss"><?= h($mesaj) ?></div><?php endif; ?>

<!-- Filtre -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Ad/E-posta/Telefon Ara</label>
                <input type="text" name="arama" class="form-control form-control-sm" placeholder="Arama..." value="<?= h($arama) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Durum</label>
                <select name="aktif" class="form-select form-select-sm">
                    <option value="">Tümü</option>
                    <option value="1" <?= $aktifFilter==='1'?'selected':'' ?>>Aktif</option>
                    <option value="0" <?= $aktifFilter==='0'?'selected':'' ?>>Pasif</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-search me-1"></i>Ara</button>
            </div>
            <?php if ($arama || $aktifFilter !== ''): ?>
            <div class="col-md-2">
                <a href="kullanicilar.php" class="btn btn-outline-secondary btn-sm w-100">Temizle</a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if ($kullanicilar->num_rows === 0): ?>
        <div class="text-center py-5 text-muted"><i class="fas fa-users fa-2x mb-3 d-block"></i>Kullanıcı bulunamadı.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:40px;">#</th>
                        <th>Ad Soyad</th>
                        <th>E-posta</th>
                        <th>Telefon</th>
                        <th class="text-center">Bildirim</th>
                        <th>Kayıt Tarihi</th>
                        <th class="text-center">Durum</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($u = $kullanicilar->fetch_assoc()): ?>
                    <tr class="<?= !$u['aktif'] ? 'table-light text-muted' : '' ?>">
                        <td><small class="text-muted"><?= $u['id'] ?></small></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:32px;height:32px;background:<?= $u['aktif']?'#3b82f6':'#9ca3af' ?>;border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:.75rem;flex-shrink:0;">
                                    <?= strtoupper(mb_substr($u['ad_soyad'],0,1)) ?>
                                </div>
                                <span class="fw-semibold small"><?= h($u['ad_soyad']) ?></span>
                            </div>
                        </td>
                        <td><small><?= h($u['email']) ?></small></td>
                        <td><small><?= h($u['telefon'] ?? '-') ?></small></td>
                        <td class="text-center">
                            <?php if ($u['bil_sayi'] > 0): ?>
                            <a href="bildirimler.php?kullanici_id=<?= $u['id'] ?>" class="badge bg-primary text-decoration-none">
                                <?= $u['bil_sayi'] ?>
                            </a>
                            <?php else: ?>
                            <span class="text-muted small">0</span>
                            <?php endif; ?>
                        </td>
                        <td><small class="text-muted"><?= zamanFarki($u['kayit_tarihi']) ?></small></td>
                        <td class="text-center">
                            <?= $u['aktif']
                                ? '<span class="badge bg-success-subtle text-success">Aktif</span>'
                                : '<span class="badge bg-danger-subtle text-danger">Pasif</span>' ?>
                        </td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="islem" value="toggle">
                                <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm <?= $u['aktif'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                        onclick="return confirm('<?= $u['aktif'] ? 'Pasife almak' : 'Aktif etmek' ?> istediğinize emin misiniz?')">
                                    <i class="fas <?= $u['aktif'] ? 'fa-ban' : 'fa-check' ?> me-1"></i><?= $u['aktif'] ? 'Pasife Al' : 'Aktif Et' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Sayfalama -->
        <?php if ($toplamSayfa > 1): ?>
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top">
            <small class="text-muted">Sayfa <?= $sayfa ?> / <?= $toplamSayfa ?> — Toplam <?= $toplam ?> kayıt</small>
            <div class="d-flex gap-1">
                <?php for ($s=1;$s<=$toplamSayfa;$s++): ?>
                <a href="?sayfa=<?= $s ?>&arama=<?= urlencode($arama) ?>&aktif=<?= urlencode($aktifFilter) ?>"
                   class="btn btn-sm <?= $s==$sayfa?'btn-primary':'btn-outline-secondary' ?>"><?= $s ?></a>
                <?php endfor; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'inc/footer.php'; ?>
