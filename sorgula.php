<?php
ob_start();
session_start();
require_once 'inc/config.php';

$ayar = getAyar($baglanti);
$sayfa_basligi = 'Takip Sorgula - ' . $ayar['site_adi'];
$bildirim = null;
$hata = '';

if (isset($_GET['takip_no']) || isset($_POST['takip_no'])) {
    $takipNo = strtoupper(trim($_GET['takip_no'] ?? $_POST['takip_no'] ?? ''));
    $takipNo = preg_replace('/[^A-Z0-9\-]/', '', $takipNo);

    if (!preg_match('/^BLD-\d{8}-\d{4}$/', $takipNo)) {
        $hata = 'Geçersiz takip numarası formatı. Örnek: BLD-20260401-0001';
    } else {
        $stmt = $baglanti->prepare("
            SELECT b.*, k.kategori_adi, k.icon, k.renk, bi.birim_adi
            FROM bildirimler b
            LEFT JOIN kategoriler k ON b.kategori_id = k.id
            LEFT JOIN birimler bi ON k.birim_id = bi.id
            WHERE b.takip_no = ?
        ");
        $stmt->bind_param('s', $takipNo);
        $stmt->execute();
        $bildirim = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$bildirim) $hata = "\"$takipNo\" numaralı bildirim bulunamadı.";
    }
}

include 'inc/header.php';
?>
<div class="page-header">
    <div class="container">
        <h1><i class="fas fa-search text-primary me-2"></i>Bildirim Takip Sorgulama</h1>
        <p class="text-muted mb-0 small">Bildiriminizin güncel durumunu öğrenin</p>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <!-- Arama Kutusu -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="">
                        <label class="form-label fw-bold">Takip Numarası Girin</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-light"><i class="fas fa-barcode text-muted"></i></span>
                            <input type="text" name="takip_no" class="form-control"
                                   placeholder="BLD-20260401-0001"
                                   value="<?= isset($takipNo) ? h($takipNo) : '' ?>"
                                   oninput="this.value=this.value.toUpperCase()"
                                   style="font-family:monospace;letter-spacing:.05em;"
                                   pattern="BLD-[0-9]{8}-[0-9]{4}"
                                   title="Format: BLD-YYYYMMDD-NNNN">
                            <button class="btn btn-primary" type="submit">
                                <i class="fas fa-search me-1"></i>Sorgula
                            </button>
                        </div>
                        <small class="text-muted mt-1 d-block">Takip numaranız bildirim yapıldığında bildirim detay sayfasında gösterilmektedir.</small>
                    </form>
                </div>
            </div>

            <?php if ($hata): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?= h($hata) ?></div>
            <?php endif; ?>

            <?php if ($bildirim): ?>
            <!-- Sonuç -->
            <div class="card border-0 shadow-lg" style="border-radius:16px;">
                <div class="card-header" style="background:linear-gradient(135deg,#1d4ed8,#3b82f6);color:white;border-radius:16px 16px 0 0;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="takip-no" style="background:rgba(255,255,255,.2);color:white;border:1px solid rgba(255,255,255,.3);">
                            <?= h($bildirim['takip_no']) ?>
                        </span>
                        <span><?= durumEtiketi($bildirim['durum']) ?></span>
                    </div>
                </div>
                <div class="card-body">
                    <h5 class="fw-bold mb-1"><?= h($bildirim['baslik']) ?></h5>
                    <p class="text-muted small mb-3"><?= h(mb_substr($bildirim['aciklama'], 0, 200)) ?>...</p>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <div class="bg-light rounded p-2 text-center">
                                <div class="text-muted small">Kategori</div>
                                <div class="fw-semibold small"><?= h($bildirim['kategori_adi'] ?? '-') ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light rounded p-2 text-center">
                                <div class="text-muted small">Aciliyet</div>
                                <div><?= aciliyetEtiketi($bildirim['aciliyet']) ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light rounded p-2 text-center">
                                <div class="text-muted small">Bildirim Tarihi</div>
                                <div class="fw-semibold small"><?= date('d.m.Y H:i', strtotime($bildirim['olusturma_tarihi'])) ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light rounded p-2 text-center">
                                <div class="text-muted small">İlgili Birim</div>
                                <div class="fw-semibold small"><?= h($bildirim['birim_adi'] ?? '-') ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Adım Göstergesi -->
                    <?php
                    $adimlar3 = ['beklemede'=>1,'incelemede'=>2,'atandi'=>3,'devam_ediyor'=>4,'cozuldu'=>5,'reddedildi'=>0];
                    $aktifAdim = $adimlar3[$bildirim['durum']] ?? 1;
                    if ($bildirim['durum'] !== 'reddedildi'):
                    ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between position-relative" style="padding:0 .5rem;">
                            <div style="position:absolute;top:12px;left:.5rem;right:.5rem;height:2px;background:#e2e8f0;z-index:0;">
                                <div style="height:100%;background:#3b82f6;width:<?= max(0, min(100, ($aktifAdim-1)*25)) ?>%;transition:width .5s;"></div>
                            </div>
                            <?php
                            $surecAdimlar = ['Alındı','İnceleniyor','Atandı','Devam','Çözüldü'];
                            foreach ($surecAdimlar as $i => $ad):
                                $no = $i + 1;
                                $aktif = $no <= $aktifAdim;
                                $renk = $aktif ? '#3b82f6' : '#d1d5db';
                            ?>
                            <div class="text-center position-relative" style="z-index:1;flex:1;">
                                <div style="width:24px;height:24px;background:<?= $renk ?>;border-radius:50%;color:white;font-size:.75rem;display:flex;align-items:center;justify-content:center;margin:0 auto;">
                                    <?= $aktif ? '<i class="fas fa-check" style="font-size:.65rem;"></i>' : $no ?>
                                </div>
                                <div class="mt-1" style="font-size:.7rem;color:<?= $aktif ? '#1d4ed8' : '#9ca3af' ?>;font-weight:<?= $aktif ? '600' : '400' ?>;"><?= $ad ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php elseif ($bildirim['durum'] === 'reddedildi'): ?>
                    <div class="alert alert-danger small">
                        <i class="fas fa-times-circle me-2"></i><strong>Red Nedeni:</strong> <?= h($bildirim['red_nedeni'] ?? 'Belirtilmedi') ?>
                    </div>
                    <?php endif; ?>

                    <a href="bildirim-detay.php?id=<?= $bildirim['id'] ?>" class="btn btn-primary w-100">
                        <i class="fas fa-external-link-alt me-2"></i>Detaylı Görüntüle
                    </a>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include 'inc/footer.php'; ?>
