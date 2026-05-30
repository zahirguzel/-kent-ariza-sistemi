<?php
ob_start();
session_start();
require_once 'inc/config.php';
personelKontrolP();

$ayar = getAyar($baglanti);
$pid  = $_SESSION['admin_id'];
$id   = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: gorevlerim.php"); exit; }

// Görevi çek - sadece kendi görevi
$stmt = $baglanti->prepare("
    SELECT g.*, b.id AS bil_id, b.takip_no, b.baslik, b.aciklama, b.aciliyet, b.durum AS b_durum,
           b.lat, b.lng, b.adres, b.mahalle, b.ilce,
           k.kategori_adi, k.icon AS kat_icon, k.renk AS kat_renk, bi.birim_adi
    FROM gorevler g
    JOIN bildirimler b ON g.bildirim_id = b.id
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    LEFT JOIN birimler bi ON k.birim_id = bi.id
    WHERE g.id = ? AND g.personel_id = ?
");
$stmt->bind_param('ii', $id, $pid);
$stmt->execute();
$g = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$g) { header("Location: gorevlerim.php"); exit; }

$sayfa_basligi = 'Görev #' . $id;
$mesaj = $hata = '';

// Bildirim fotoğrafları
$fotolar = $baglanti->query("SELECT * FROM bildirim_fotograflar WHERE bildirim_id={$g['bil_id']} ORDER BY id ASC");

// Yorumlar
$yorumlar = $baglanti->query("SELECT * FROM bildirim_yorumlar WHERE bildirim_id={$g['bil_id']} ORDER BY olusturma_tarihi ASC");

// İŞLEMLER
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';

    if ($islem === 'baslat') {
        $baglanti->query("UPDATE gorevler SET durum='devam', baslama_tarihi=NOW() WHERE id=$id AND personel_id=$pid");
        $baglanti->query("UPDATE bildirimler SET durum='devam_ediyor' WHERE id={$g['bil_id']}");
        // Yorum ekle
        $not = 'Saha müdahalesi başlatıldı.';
        $st = $baglanti->prepare("INSERT INTO bildirim_yorumlar (bildirim_id, yorum, yazan_tip, yazan_id) VALUES (?,'$not','personel',?)");
        $st->bind_param('ii', $g['bil_id'], $pid);
        $st->execute(); $st->close();
        header("Location: gorev-detay.php?id=$id&msg=ok");
        exit;
    }

    if ($islem === 'tamamla') {
        $cozumAciklama = trim($_POST['cozum_aciklamasi'] ?? '');
        if (strlen($cozumAciklama) < 10) {
            $hata = 'Çözüm açıklaması en az 10 karakter olmalıdır.';
        } else {
            $st = $baglanti->prepare("UPDATE gorevler SET durum='tamamlandi', tamamlanma_tarihi=NOW(), cozum_aciklamasi=? WHERE id=? AND personel_id=?");
            $acikEsc = $cozumAciklama;
            $st->bind_param('sii', $acikEsc, $id, $pid);
            $st->execute(); $st->close();
            $baglanti->query("UPDATE bildirimler SET durum='cozuldu', cozulme_tarihi=NOW() WHERE id={$g['bil_id']}");

            // Çözüm fotoğrafı yükle
            if (!empty($_FILES['cozum_foto']['name'])) {
                foreach ($_FILES['cozum_foto']['name'] as $i => $fname) {
                    if ($_FILES['cozum_foto']['error'][$i] !== UPLOAD_ERR_OK) continue;
                    $file = ['name'=>$fname,'type'=>$_FILES['cozum_foto']['type'][$i],'tmp_name'=>$_FILES['cozum_foto']['tmp_name'][$i],'error'=>$_FILES['cozum_foto']['error'][$i],'size'=>$_FILES['cozum_foto']['size'][$i]];
                    $yol = dosyaYukle($file, 'cozum');
                    if ($yol) {
                        $st2 = $baglanti->prepare("INSERT INTO bildirim_fotograflar (bildirim_id, dosya_yolu, tur, yukleyen_tip, yukleyen_id) VALUES (?,'$yol','cozum','personel',?)");
                        $st2->bind_param('ii', $g['bil_id'], $pid);
                        $st2->execute(); $st2->close();
                    }
                }
            }
            // Yorum ekle
            $yorum = "Müdahale tamamlandı. Çözüm: " . $cozumAciklama;
            $st3 = $baglanti->prepare("INSERT INTO bildirim_yorumlar (bildirim_id, yorum, yazan_tip, yazan_id) VALUES (?,?,'personel',?)");
            $st3->bind_param('isi', $g['bil_id'], $yorum, $pid);
            $st3->execute(); $st3->close();

            header("Location: gorev-detay.php?id=$id&msg=tamamlandi");
            exit;
        }
    }

    if ($islem === 'yorum') {
        $yorum = trim($_POST['yorum'] ?? '');
        if (strlen($yorum) >= 5) {
            $st = $baglanti->prepare("INSERT INTO bildirim_yorumlar (bildirim_id, yorum, yazan_tip, yazan_id) VALUES (?,?,'personel',?)");
            $st->bind_param('isi', $g['bil_id'], $yorum, $pid);
            $st->execute(); $st->close();
            header("Location: gorev-detay.php?id=$id&msg=ok");
            exit;
        }
    }
}

if (isset($_GET['msg'])) $mesaj = match($_GET['msg']) {
    'ok'          => 'İşlem başarıyla tamamlandı.',
    'tamamlandi'  => '✅ Görev tamamlandı olarak işaretlendi!',
    default       => 'İşlem yapıldı.'
};

include 'inc/header.php';
?>

<?php if ($mesaj): ?><div class="alert alert-success auto-dismiss mb-4"><i class="fas fa-check-circle me-2"></i><?= h($mesaj) ?></div><?php endif; ?>
<?php if ($hata):  ?><div class="alert alert-danger auto-dismiss mb-4"><?= h($hata) ?></div><?php endif; ?>

<div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
    <div>
        <a href="gorevlerim.php" class="btn btn-sm btn-outline-secondary mb-2"><i class="fas fa-arrow-left me-1"></i>Görevlerime Dön</a>
        <h5 class="fw-bold mb-1"><?= h($g['baslik']) ?></h5>
        <div class="d-flex gap-2 flex-wrap">
            <span class="takip-no"><?= h($g['takip_no']) ?></span>
            <?= aciliyetEtiketi($g['aciliyet']) ?>
            <?= durumEtiketi($g['b_durum']) ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">

        <!-- Bildirim Detayı -->
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center gap-2">
                <div style="width:34px;height:34px;background:<?= h($g['kat_renk']??'#6b7280') ?>22;border-radius:8px;display:flex;align-items:center;justify-content:center;color:<?= h($g['kat_renk']??'#6b7280') ?>;">
                    <i class="<?= h($g['kat_icon']??'fas fa-wrench') ?>"></i>
                </div>
                <span class="fw-semibold"><?= h($g['kategori_adi']??'-') ?></span>
                <?php if ($g['birim_adi']): ?><small class="text-muted">(<?= h($g['birim_adi']) ?>)</small><?php endif; ?>
            </div>
            <div class="card-body">
                <p style="white-space:pre-line;"><?= h($g['aciklama']) ?></p>
                <?php if ($g['adres']): ?>
                <p class="mb-0 small text-muted"><i class="fas fa-map-marker-alt me-1 text-danger"></i><?= h($g['adres']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Fotoğraflar -->
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-images text-primary me-2"></i>Bildirim Fotoğrafları</h6></div>
            <div class="card-body">
                <?php
                $hasFoto = false;
                while ($f = $fotolar->fetch_assoc()):
                    if ($f['tur'] === 'bildirim'):
                    $hasFoto = true;
                ?>
                <img src="<?= UPLOAD_URL . h($f['dosya_yolu']) ?>" alt="Bildirim fotoğrafı"
                     class="img-thumbnail me-2 mb-2" style="width:100px;height:80px;object-fit:cover;cursor:pointer;"
                     onclick="fotoGoster(this)">
                <?php endif; endwhile; ?>
                <?php if (!$hasFoto): ?><p class="text-muted small mb-0">Fotoğraf yüklenmemiş.</p><?php endif; ?>
            </div>
        </div>

        <!-- Güncellemeler -->
        <div class="card">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-comments text-primary me-2"></i>Notlar & Güncellemeler</h6></div>
            <div class="card-body">
                <?php if ($yorumlar->num_rows > 0): ?>
                <div class="timeline mb-3">
                    <?php while ($y = $yorumlar->fetch_assoc()): ?>
                    <div class="timeline-item">
                        <div class="d-flex justify-content-between">
                            <strong class="small">
                                <?php if ($y['yazan_tip'] === 'admin'): ?><i class="fas fa-user-shield text-success me-1"></i>Yönetici
                                <?php elseif ($y['yazan_tip'] === 'personel'): ?><i class="fas fa-hard-hat text-primary me-1"></i>Personel
                                <?php else: ?><i class="fas fa-user me-1"></i>Vatandaş<?php endif; ?>
                            </strong>
                            <small class="text-muted"><?= zamanFarki($y['olusturma_tarihi']) ?></small>
                        </div>
                        <p class="small mb-0 mt-1" style="white-space:pre-line;"><?= h($y['yorum']) ?></p>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="islem" value="yorum">
                    <div class="input-group">
                        <textarea name="yorum" class="form-control form-control-sm" rows="2" placeholder="Not ekle..." required></textarea>
                        <button type="submit" class="btn btn-success btn-sm px-3"><i class="fas fa-paper-plane"></i></button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <div class="col-lg-5">

        <!-- Görev Aksiyonları -->
        <?php if ($g['durum'] !== 'tamamlandi'): ?>
        <div class="card mb-4 border-primary">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0 fw-bold"><i class="fas fa-tools me-2"></i>Görev Güncelle</h6>
            </div>
            <div class="card-body">
                <?php if ($g['durum'] === 'atandi'): ?>
                <p class="text-muted small">Göreve başlamak için aşağıdaki butona tıklayın.</p>
                <form method="POST">
                    <input type="hidden" name="islem" value="baslat">
                    <button type="submit" class="btn btn-warning w-100 text-dark fw-bold">
                        <i class="fas fa-play me-2"></i>Göreve Başla
                    </button>
                </form>
                <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="islem" value="tamamla">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Çözüm Açıklaması <span class="text-danger">*</span></label>
                        <textarea name="cozum_aciklamasi" class="form-control form-control-sm" rows="4" required
                                  minlength="10" placeholder="Yapılan işlemleri, kullanılan malzemeleri ve çözüm yöntemini açıklayın..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Çözüm Fotoğrafı Yükle</label>
                        <input type="file" name="cozum_foto[]" class="form-control form-control-sm" accept="image/*" multiple
                               onchange="fotoOnizle(this,'cozumProview')">
                        <div id="cozumProview" class="d-flex flex-wrap gap-2 mt-2"></div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 fw-bold">
                        <i class="fas fa-check-circle me-2"></i>Görevi Tamamlandı Olarak İşaretle
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i><strong>Bu görev tamamlandı.</strong>
            <?php if ($g['tamamlanma_tarihi']): ?>
            <br><small>Tamamlanma: <?= date('d.m.Y H:i', strtotime($g['tamamlanma_tarihi'])) ?></small>
            <?php endif; ?>
        </div>
        <?php if ($g['cozum_aciklamasi']): ?>
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-check text-success me-2"></i>Çözüm Raporu</h6></div>
            <div class="card-body"><p class="small mb-0" style="white-space:pre-line;"><?= h($g['cozum_aciklamasi']) ?></p></div>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- Bilgi -->
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-info-circle text-primary me-2"></i>Görev Bilgileri</h6></div>
            <div class="card-body p-0">
                <?php
                $gBilgiler = [
                    ['Görev ID',     '#' . $g['id']],
                    ['Atanma',       zamanFarki($g['atama_tarihi'])],
                    ['Başlama',      $g['baslama_tarihi'] ? zamanFarki($g['baslama_tarihi']) : '-'],
                    ['Tamamlanma',   $g['tamamlanma_tarihi'] ? date('d.m.Y H:i', strtotime($g['tamamlanma_tarihi'])) : '-'],
                    ['İlçe',         h($g['ilce'] ?? '-')],
                    ['Mahalle',      h($g['mahalle'] ?? '-')],
                ];
                foreach ($gBilgiler as [$lbl, $val]):
                ?>
                <div class="d-flex justify-content-between px-3 py-2 border-bottom small">
                    <span class="text-muted"><?= $lbl ?></span>
                    <span class="fw-semibold"><?= $val ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Harita -->
        <?php if ($g['lat'] && $g['lng']): ?>
        <div class="card">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-map-marker-alt text-danger me-2"></i>Konum</h6></div>
            <div class="card-body p-0">
                <div id="detayMap" style="height:200px;border-radius:0 0 12px 12px;"></div>
                <div class="p-2 small text-muted">
                    <a href="https://maps.google.com/?q=<?= $g['lat'] ?>,<?= $g['lng'] ?>" target="_blank" rel="noopener" class="text-primary text-decoration-none">
                        <i class="fas fa-external-link-alt me-1"></i>Google Maps'te Aç
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php
$ekstra_js = '';
if ($g['lat'] && $g['lng']) {
    $lat = (float)$g['lat'];
    $lng = (float)$g['lng'];
    $ekstra_js  = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">';
    $ekstra_js .= '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>';
    $ekstra_js .= '<script>window.addEventListener("DOMContentLoaded",function(){';
    $ekstra_js .= 'var map=L.map("detayMap").setView([' . $lat . ',' . $lng . '],16);';
    $ekstra_js .= 'L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",{maxZoom:19,attribution:"&copy; OpenStreetMap"}).addTo(map);';
    $ekstra_js .= 'L.marker([' . $lat . ',' . $lng . ']).addTo(map);';
    $ekstra_js .= '});</script>';
}
include 'inc/footer.php'; ?>
