<?php
ob_start();
session_start();
require_once 'inc/config.php';
birimSefiKontrolB();

$birimId  = $_SESSION['admin_birim_id'] ?? 0;
$sefId    = $_SESSION['admin_id'] ?? 0;
$id       = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: bildirimler.php"); exit; }

// Bildirimi çek (sadece kendi birimi)
$stmt = $baglanti->prepare("
    SELECT b.*, k.kategori_adi, k.icon AS kat_icon, k.renk AS kat_renk,
           u.ad_soyad AS kullanici_adi, u.email AS kullanici_email, u.telefon AS kullanici_tel,
           ab.birim_adi AS atanan_birim_adi
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    LEFT JOIN birimler ab ON b.atanan_birim_id = ab.id
    LEFT JOIN kullanicilar u ON b.kullanici_id = u.id
    WHERE b.id = ? AND b.atanan_birim_id = ?
");
$stmt->bind_param('ii', $id, $birimId);
$stmt->execute();
$b = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$b) {
    header("Location: bildirimler.php");
    exit;
}

$sayfa_basligi = 'Bildirim #' . $id;

// Kendi birimindeki personeller
$personeller = $baglanti->query("
    SELECT id, ad_soyad, telefon FROM yoneticiler
    WHERE rol='personel' AND birim_id=$birimId AND aktif=1
    ORDER BY ad_soyad
");

// Mevcut görev
$gorev = $baglanti->query("
    SELECT g.*, y.ad_soyad AS personel_adi, y.telefon AS personel_tel, y.email AS personel_email
    FROM gorevler g
    LEFT JOIN yoneticiler y ON g.personel_id = y.id
    WHERE g.bildirim_id=$id ORDER BY g.id DESC LIMIT 1
")->fetch_assoc();

// Fotoğraflar
$fotolar = $baglanti->query("SELECT * FROM bildirim_fotograflar WHERE bildirim_id=$id ORDER BY id ASC");
$bilFotolar = $czFotolar = [];
while ($f = $fotolar->fetch_assoc()) {
    if ($f['tur'] === 'cozum') $czFotolar[] = $f;
    else $bilFotolar[] = $f;
}

// Yorumlar
$yorumlar = $baglanti->query("SELECT * FROM bildirim_yorumlar WHERE bildirim_id=$id ORDER BY olusturma_tarihi ASC");

$mesaj = $hata = '';

// POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';

    // Personele atama
    if ($islem === 'personel_ata') {
        $personelId = intval($_POST['personel_id'] ?? 0);
        // personelin bu birime ait olduğunu doğrula
        $kontrol = $baglanti->query("SELECT id FROM yoneticiler WHERE id=$personelId AND birim_id=$birimId AND aktif=1");
        if ($personelId < 1 || $kontrol->num_rows === 0) {
            $hata = 'Geçersiz personel seçimi.';
        } else {
            // Mevcut açık görev varsa kapat
            $baglanti->query("UPDATE gorevler SET durum='tamamlandi' WHERE bildirim_id=$id AND durum!='tamamlandi'");
            $st = $baglanti->prepare("INSERT INTO gorevler (bildirim_id, personel_id, atayan_birim_sefi_id, durum) VALUES (?,?,?,'atandi')");
            $st->bind_param('iii', $id, $personelId, $sefId);
            $st->execute();
            $st->close();
            $baglanti->query("UPDATE bildirimler SET durum='atandi' WHERE id=$id");
            // yorum
            $pAd = $baglanti->query("SELECT ad_soyad FROM yoneticiler WHERE id=$personelId")->fetch_assoc()['ad_soyad'] ?? '';
            $yorum = "Bildirim personele atandı: $pAd";
            $st2 = $baglanti->prepare("INSERT INTO bildirim_yorumlar (bildirim_id, yorum, yazan_tip, yazan_id) VALUES (?,?,'personel',?)");
            $st2->bind_param('isi', $id, $yorum, $sefId);
            $st2->execute();
            $st2->close();
            header("Location: bildirim-detay.php?id=$id&msg=ok");
            exit;
        }
    }

    // Not ekle
    if ($islem === 'not_ekle') {
        $yorum = trim($_POST['yorum'] ?? '');
        if (strlen($yorum) < 5) {
            $hata = 'Not çok kısa.';
        } else {
            $st = $baglanti->prepare("INSERT INTO bildirim_yorumlar (bildirim_id, yorum, yazan_tip, yazan_id) VALUES (?,?,'personel',?)");
            $st->bind_param('isi', $id, $yorum, $sefId);
            $st->execute();
            $st->close();
            header("Location: bildirim-detay.php?id=$id&msg=ok");
            exit;
        }
    }
}

if (isset($_GET['msg'])) $mesaj = 'İşlem başarıyla tamamlandı.';

include 'inc/header.php';
?>

<?php if ($mesaj): ?><div class="alert alert-success auto-dismiss"><i class="fas fa-check-circle me-2"></i><?= h($mesaj) ?></div><?php endif; ?>
<?php if ($hata):  ?><div class="alert alert-danger auto-dismiss"><i class="fas fa-exclamation-circle me-2"></i><?= h($hata) ?></div><?php endif; ?>

<!-- Başlık -->
<div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
    <div>
        <a href="bildirimler.php" class="btn btn-sm btn-outline-secondary mb-2"><i class="fas fa-arrow-left me-1"></i>Geri</a>
        <h4 class="fw-bold mb-1"><?= h($b['baslik']) ?></h4>
        <div class="d-flex gap-2 flex-wrap">
            <span class="takip-no"><?= h($b['takip_no']) ?></span>
            <?= durumEtiketi($b['durum']) ?>
            <?= aciliyetEtiketi($b['aciliyet']) ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Sol -->
    <div class="col-lg-8">

        <!-- Açıklama -->
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center gap-2">
                <div style="width:34px;height:34px;background:<?= h($b['kat_renk']??'#6b7280') ?>22;border-radius:8px;display:flex;align-items:center;justify-content:center;color:<?= h($b['kat_renk']??'#6b7280') ?>;">
                    <i class="<?= h($b['kat_icon']??'fas fa-wrench') ?>"></i>
                </div>
                <div>
                    <span class="fw-semibold"><?= h($b['kategori_adi'] ?? '-') ?></span>
                </div>
            </div>
            <div class="card-body">
                <p style="white-space:pre-line;"><?= h($b['aciklama']) ?></p>
                <small class="text-muted"><i class="fas fa-map-marker-alt me-1"></i><?= h($b['adres'] ?? 'Adres belirtilmedi') ?></small>
            </div>
        </div>

        <!-- Fotoğraflar -->
        <?php if ($bilFotolar || $czFotolar): ?>
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-images text-primary me-2"></i>Fotoğraflar</h6></div>
            <div class="card-body">
                <?php if ($bilFotolar): ?>
                <p class="text-muted small mb-2">Bildirim Fotoğrafları</p>
                <div class="foto-grid mb-3">
                    <?php foreach ($bilFotolar as $f): ?>
                    <img src="<?= UPLOAD_URL . h($f['dosya_yolu']) ?>" alt="Bildirim fotoğrafı" onclick="fotoGoster(this)">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php if ($czFotolar): ?>
                <p class="text-muted small mb-2">Çözüm Fotoğrafları</p>
                <div class="foto-grid">
                    <?php foreach ($czFotolar as $f): ?>
                    <img src="<?= UPLOAD_URL . h($f['dosya_yolu']) ?>" alt="Çözüm fotoğrafı" onclick="fotoGoster(this)">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Yorumlar -->
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-comments text-primary me-2"></i>Notlar & Süreç</h6></div>
            <div class="card-body">
                <?php if ($yorumlar->num_rows === 0): ?>
                <p class="text-muted small">Henüz not yok.</p>
                <?php else: ?>
                <div class="timeline mb-3">
                    <?php while ($y = $yorumlar->fetch_assoc()): ?>
                    <div class="timeline-item">
                        <div class="d-flex justify-content-between">
                            <strong class="small">
                                <?php if ($y['yazan_tip'] === 'admin'): ?><i class="fas fa-user-shield text-success me-1"></i>Yönetici
                                <?php elseif ($y['yazan_tip'] === 'personel'): ?><i class="fas fa-building text-primary me-1"></i>Birim / Personel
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
                    <input type="hidden" name="islem" value="not_ekle">
                    <div class="input-group">
                        <textarea name="yorum" class="form-control form-control-sm" rows="2" placeholder="Birim notu ekle..." required></textarea>
                        <button type="submit" class="btn btn-primary btn-sm px-3"><i class="fas fa-paper-plane"></i></button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- Sağ -->
    <div class="col-lg-4">

        <!-- Personele Ata -->
        <div class="card mb-4 border-primary">
            <div class="card-header bg-primary text-white"><h6 class="mb-0 fw-bold"><i class="fas fa-user-plus me-2"></i>Personele Ata</h6></div>
            <div class="card-body">
                <?php if ($gorev && $gorev['durum'] !== 'tamamlandi'): ?>
                <div class="alert alert-info small py-2 mb-3">
                    <i class="fas fa-hard-hat me-1"></i>
                    <strong>Atanmış:</strong> <?= h($gorev['personel_adi'] ?? '-') ?><br>
                    <?php if ($gorev['personel_tel']): ?>
                    <small><i class="fas fa-phone me-1"></i><?= h($gorev['personel_tel']) ?></small><br>
                    <?php endif; ?>
                    <small>Durum: <?= h($gorev['durum']) ?></small>
                </div>
                <?php endif; ?>

                <?php if ($personeller->num_rows === 0): ?>
                <div class="alert alert-warning small">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    Bu birime atanmış aktif personel bulunamadı.<br>
                    Admin panelinden personel ekleyin.
                </div>
                <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="islem" value="personel_ata">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Personel Seç</label>
                        <select name="personel_id" class="form-select form-select-sm" required>
                            <option value="">Personel seçin...</option>
                            <?php
                            $personeller->data_seek(0);
                            while ($p = $personeller->fetch_assoc()): ?>
                            <option value="<?= $p['id'] ?>" <?= ($gorev['personel_id'] ?? 0) == $p['id'] ? 'selected' : '' ?>>
                                <?= h($p['ad_soyad']) ?>
                                <?php if ($p['telefon']): ?>(<?= h($p['telefon']) ?>)<?php endif; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 btn-sm">
                        <i class="fas fa-user-check me-1"></i>Personele Ata
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bildirim Bilgileri -->
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-info-circle text-primary me-2"></i>Bildirim Bilgileri</h6></div>
            <div class="card-body p-0">
                <?php
                $bilgiler = [
                    ['Vatandaş',  h($b['kullanici_adi']    ?? 'Bilinmiyor')],
                    ['E-posta',   h($b['kullanici_email']  ?? '-')],
                    ['Telefon',   h($b['kullanici_tel']    ?? '-')],
                    ['İlçe',      h($b['ilce']             ?? '-')],
                    ['Mahalle',   h($b['mahalle']          ?? '-')],
                    ['Tarih',     date('d.m.Y H:i', strtotime($b['olusturma_tarihi']))],
                    ['Çözüm',     $b['cozulme_tarihi'] ? date('d.m.Y H:i', strtotime($b['cozulme_tarihi'])) : 'Henüz çözülmedi'],
                ];
                foreach ($bilgiler as [$lbl, $val]):
                ?>
                <div class="d-flex justify-content-between px-3 py-2 border-bottom small">
                    <span class="text-muted"><?= $lbl ?></span>
                    <span class="fw-semibold text-end ms-2" style="max-width:180px;overflow:hidden;text-overflow:ellipsis;"><?= $val ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Harita -->
        <?php if ($b['lat'] && $b['lng']): ?>
        <div class="card">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-map-marker-alt text-danger me-2"></i>Konum</h6></div>
            <div class="card-body p-0">
                <div id="detayMap" style="height:200px;border-radius:0 0 12px 12px;"></div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php
$lat = floatval($b['lat'] ?? 0);
$lng = floatval($b['lng'] ?? 0);
$ekstra_js = '';
if ($lat && $lng) {
    $ekstra_js = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">';
    $ekstra_js .= '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"><\/script>';
    $ekstra_js .= '<script>';
    $ekstra_js .= 'var map=L.map("detayMap",{zoomControl:false}).setView(['.$lat.','.$lng.'],16);';
    $ekstra_js .= 'L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",{attribution:"© OSM"}).addTo(map);';
    $ekstra_js .= 'L.marker(['.$lat.','.$lng.']).addTo(map);';
    $ekstra_js .= '<\/script>';
}
include 'inc/footer.php';
?>
