<?php
ob_start();
session_start();
require_once 'inc/config.php';
adminKontrol();

$ayar = getAyar($baglanti);
$id   = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: bildirimler.php"); exit; }

// Bildirimi çek
$stmt = $baglanti->prepare("
    SELECT b.*, k.kategori_adi, k.icon AS kat_icon, k.renk AS kat_renk,
           bi.birim_adi, bi.id AS birim_id,
           ab.birim_adi AS atanan_birim_adi,
           u.ad_soyad AS kullanici_adi, u.email AS kullanici_email, u.telefon AS kullanici_tel
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    LEFT JOIN birimler bi ON k.birim_id = bi.id
    LEFT JOIN birimler ab ON b.atanan_birim_id = ab.id
    LEFT JOIN kullanicilar u ON b.kullanici_id = u.id
    WHERE b.id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$b = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$b) { header("Location: bildirimler.php"); exit; }

$sayfa_basligi = 'Bildirim #' . $id;

// Tüm birimler listesi
$birimler = $baglanti->query("SELECT id, birim_adi FROM birimler ORDER BY birim_adi ASC");

// Aktif görev
$gorev = $baglanti->query("
    SELECT g.*, y.ad_soyad AS personel_adi, y.email AS personel_email, b2.birim_adi AS personel_birim
    FROM gorevler g
    LEFT JOIN yoneticiler y ON g.personel_id=y.id
    LEFT JOIN birimler b2 ON y.birim_id=b2.id
    WHERE g.bildirim_id=$id ORDER BY g.id DESC LIMIT 1
")->fetch_assoc();

// Fotoğraflar
$fotolar = $baglanti->query("SELECT * FROM bildirim_fotograflar WHERE bildirim_id=$id ORDER BY id ASC");

// Yorumlar
$yorumlar = $baglanti->query("SELECT * FROM bildirim_yorumlar WHERE bildirim_id=$id ORDER BY olusturma_tarihi ASC");

$mesaj = $hata = '';

// ----- FORM İŞLEMLERİ -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';

    // Durum güncelleme
    if ($islem === 'durum_guncelle') {
        $yeniDurum   = $_POST['yeni_durum'] ?? '';
        $yeniAciliyet= $_POST['yeni_aciliyet'] ?? '';
        $redNedeni   = trim($_POST['red_nedeni'] ?? '');
        $adminNotu   = trim($_POST['admin_notu'] ?? '');

        $durumlar    = ['beklemede','incelemede','birime_atandi','atandi','devam_ediyor','cozuldu','reddedildi'];
        $aciliyetler = ['dusuk','orta','yuksek','acil'];
        if (!in_array($yeniDurum, $durumlar)) {
            $hata = 'Geçersiz durum.';
        } elseif (!in_array($yeniAciliyet, $aciliyetler)) {
            $hata = 'Geçersiz aciliyet.';
        } else {
            $cozulmeTarihi = ($yeniDurum === 'cozuldu') ? "NOW()" : "NULL";
            $redStr  = $baglanti->real_escape_string($redNedeni);
            $notStr  = $baglanti->real_escape_string($adminNotu);
            $baglanti->query("UPDATE bildirimler SET durum='$yeniDurum', aciliyet='$yeniAciliyet', red_nedeni='$redStr', admin_notu='$notStr', cozulme_tarihi=$cozulmeTarihi WHERE id=$id");
            if ($adminNotu) {
                $adminId = $_SESSION['admin_id'];
                $st = $baglanti->prepare("INSERT INTO bildirim_yorumlar (bildirim_id, yorum, yazan_tip, yazan_id) VALUES (?,?,'admin',?)");
                $st->bind_param('isi', $id, $adminNotu, $adminId);
                $st->execute();
                $st->close();
            }
            $mesaj = 'Durum güncellendi.';
            header("Location: bildirim-detay.php?id=$id&msg=ok");
            exit;
        }
    }

    // Birime atama
    if ($islem === 'birime_ata') {
        $birimId = intval($_POST['birim_id'] ?? 0);
        if ($birimId < 1) {
            $hata = 'Lütfen bir birim seçin.';
        } else {
            $adminId = $_SESSION['admin_id'];
            $baglanti->query("UPDATE bildirimler SET atanan_birim_id=$birimId, durum='birime_atandi' WHERE id=$id");
            // otomatik yorum
            $birimAdi = $baglanti->query("SELECT birim_adi FROM birimler WHERE id=$birimId")->fetch_assoc()['birim_adi'] ?? '';
            $st = $baglanti->prepare("INSERT INTO bildirim_yorumlar (bildirim_id, yorum, yazan_tip, yazan_id) VALUES (?,'Bildirim birime yönlendirildi: ','admin',?)");
            $yorum = 'Bildirim ' . $birimAdi . ' birimine yönlendirildi.';
            $st = $baglanti->prepare("INSERT INTO bildirim_yorumlar (bildirim_id, yorum, yazan_tip, yazan_id) VALUES (?,?,'admin',?)");
            $st->bind_param('isi', $id, $yorum, $adminId);
            $st->execute();
            $st->close();
            $mesaj = 'Bildirim birime yönlendirildi.';
            header("Location: bildirim-detay.php?id=$id&msg=ok");
            exit;
        }
    }

    // Yorum ekle
    if ($islem === 'yorum_ekle') {
        $yorum = trim($_POST['yorum'] ?? '');
        if (strlen($yorum) < 5) {
            $hata = 'Yorum çok kısa.';
        } else {
            $adminId = $_SESSION['admin_id'];
            $st = $baglanti->prepare("INSERT INTO bildirim_yorumlar (bildirim_id, yorum, yazan_tip, yazan_id) VALUES (?,?,'admin',?)");
            $st->bind_param('isi', $id, $yorum, $adminId);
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

<?php if ($mesaj): ?>
<div class="alert alert-success auto-dismiss mb-4"><i class="fas fa-check-circle me-2"></i><?= h($mesaj) ?></div>
<?php endif; ?>
<?php if ($hata): ?>
<div class="alert alert-danger auto-dismiss mb-4"><i class="fas fa-exclamation-circle me-2"></i><?= h($hata) ?></div>
<?php endif; ?>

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

        <!-- Bildirim Detayı -->
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center gap-2">
                <div style="width:34px;height:34px;background:<?= h($b['kat_renk']??'#6b7280') ?>22;border-radius:8px;display:flex;align-items:center;justify-content:center;color:<?= h($b['kat_renk']??'#6b7280') ?>;">
                    <i class="<?= h($b['kat_icon']??'fas fa-wrench') ?>"></i>
                </div>
                <div>
                    <span class="fw-semibold"><?= h($b['kategori_adi'] ?? 'Kategori Yok') ?></span>
                    <small class="text-muted ms-2"><?= h($b['birim_adi'] ?? '') ?></small>
                </div>
            </div>
            <div class="card-body">
                <p style="white-space:pre-line;"><?= h($b['aciklama']) ?></p>
                <div class="row g-2 text-sm">
                    <div class="col-auto"><small class="text-muted"><i class="fas fa-map-marker-alt me-1"></i><?= h($b['adres'] ?? 'Adres yok') ?></small></div>
                </div>
            </div>
        </div>

        <!-- Fotoğraflar -->
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-images text-primary me-2"></i>Fotoğraflar</h6></div>
            <div class="card-body">
                <?php
                $bilFotolar = $czFotolar = [];
                while ($f = $fotolar->fetch_assoc()) {
                    if ($f['tur'] === 'cozum') $czFotolar[] = $f;
                    else $bilFotolar[] = $f;
                }
                ?>
                <?php if ($bilFotolar): ?>
                <p class="text-muted small mb-2">Bildirim Fotoğrafları</p>
                <div class="foto-grid mb-3">
                    <?php foreach ($bilFotolar as $f): ?>
                    <img src="<?= UPLOAD_URL . h($f['dosya_yolu']) ?>" alt="Bildirim fotoğrafı" onclick="fotoGoster(this)">
                    <?php endforeach; ?>
                </div>
                <?php else: ?><p class="text-muted small">Fotoğraf yok</p><?php endif; ?>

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

        <!-- Yorumlar -->
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-comments text-primary me-2"></i>Notlar & Güncellemeler</h6></div>
            <div class="card-body">
                <?php if ($yorumlar->num_rows === 0): ?>
                <p class="text-muted small">Henüz not yok.</p>
                <?php else: ?>
                <div class="timeline mb-3">
                    <?php while ($y = $yorumlar->fetch_assoc()):
                        $cls2 = match($y['yazan_tip']) { 'admin'=>'success','personel'=>'','default'=>'' };
                    ?>
                    <div class="timeline-item <?= $cls2 ?>">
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

                <!-- Yorum Formu -->
                <form method="POST">
                    <input type="hidden" name="islem" value="yorum_ekle">
                    <div class="input-group">
                        <textarea name="yorum" class="form-control form-control-sm" rows="2" placeholder="Admin notu ekle..." required></textarea>
                        <button type="submit" class="btn btn-primary btn-sm px-3"><i class="fas fa-paper-plane"></i></button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- Sağ -->
    <div class="col-lg-4">

        <!-- Durum & Aciliyet Güncelle -->
        <div class="card mb-4 border-primary">
            <div class="card-header bg-primary text-white"><h6 class="mb-0 fw-bold"><i class="fas fa-tasks me-2"></i>Değerlendirme & Güncelle</h6></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="islem" value="durum_guncelle">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Aciliyet Derecesi</label>
                        <div class="d-grid gap-1">
                            <?php
                            $aciliyetMap = [
                                'dusuk'  => ['bg-success','Düşük — Rutin bakım, acil değil'],
                                'orta'   => ['bg-warning text-dark','Orta — Normal öncelik'],
                                'yuksek' => ['bg-danger','Yüksek — Hızlı müdahale gerekli'],
                                'acil'   => ['bg-dark','ACİL — Tehlike var, anında müdahale!'],
                            ];
                            foreach ($aciliyetMap as $val => [$cls, $lbl]):
                            ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="yeni_aciliyet"
                                       id="ya_<?= $val ?>" value="<?= $val ?>"
                                       <?= $b['aciliyet'] === $val ? 'checked' : '' ?> required>
                                <label class="form-check-label small" for="ya_<?= $val ?>">
                                    <span class="badge <?= $cls ?> me-1"><?= explode(' ', $lbl)[0] ?></span>
                                    <?= htmlspecialchars(implode(' ', array_slice(explode(' ', $lbl), 1)), ENT_QUOTES) ?>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Durum</label>
                        <select name="yeni_durum" class="form-select form-select-sm" id="yeniDurumSel">
                            <?php foreach ([
                                'beklemede'     =>'Beklemede',
                                'incelemede'    =>'İncelemede',
                                'birime_atandi' =>'Birime Atandı',
                                'atandi'        =>'Personele Atandı',
                                'devam_ediyor'  =>'Devam Ediyor',
                                'cozuldu'       =>'Çözüldü',
                                'reddedildi'    =>'Reddedildi'
                            ] as $v => $l): ?>
                            <option value="<?= $v ?>" <?= $b['durum'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3" id="redAlan" style="display:<?= $b['durum']==='reddedildi' ? 'block' : 'none' ?>;">
                        <label class="form-label small fw-semibold">Red Nedeni</label>
                        <textarea name="red_nedeni" class="form-control form-control-sm" rows="2"
                                  placeholder="Reddetme gerekçesini belirtin..."><?= h($b['red_nedeni'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Vatandaşa Not</label>
                        <textarea name="admin_notu" class="form-control form-control-sm" rows="2"
                                  placeholder="Vatandaşa iletmek istediğiniz not..."><?= h($b['admin_notu'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 btn-sm">
                        <i class="fas fa-save me-1"></i>Kaydet
                    </button>
                </form>
            </div>
        </div>

        <!-- Birime Yönlendir -->
        <div class="card mb-4 border-success">
            <div class="card-header bg-success text-white"><h6 class="mb-0 fw-bold"><i class="fas fa-building me-2"></i>Birime Yönlendir</h6></div>
            <div class="card-body">
                <?php if ($b['atanan_birim_id']): ?>
                <div class="alert alert-success small py-2 mb-3">
                    <i class="fas fa-building me-1"></i>
                    <strong>Mevcut Birim:</strong> <?= h($b['atanan_birim_adi'] ?? '-') ?>
                    <?php if ($gorev): ?><br><small class="text-muted">Personel: <?= h($gorev['personel_adi'] ?? '-') ?> (<?= h($gorev['durum']) ?>)</small><?php endif; ?>
                </div>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="islem" value="birime_ata">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Birim Seç</label>
                        <select name="birim_id" class="form-select form-select-sm" required>
                            <option value="">Birim seçin...</option>
                            <?php
                            $birimler->data_seek(0);
                            while ($br = $birimler->fetch_assoc()): ?>
                            <option value="<?= $br['id'] ?>" <?= $b['atanan_birim_id'] == $br['id'] ? 'selected' : '' ?>><?= h($br['birim_adi']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-success w-100 btn-sm">
                        <i class="fas fa-paper-plane me-1"></i>Birime Gönder
                    </button>
                </form>
            </div>
        </div>

        <!-- Bilgi -->
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-info-circle text-primary me-2"></i>Bildirim Bilgileri</h6></div>
            <div class="card-body p-0">
                <?php
                $bilgiler = [
                    ['Vatandaş',  h($b['kullanici_adi'] ?? 'Bilinmiyor')],
                    ['E-posta',   h($b['kullanici_email'] ?? '-')],
                    ['Telefon',   h($b['kullanici_tel'] ?? '-')],
                    ['Tekrar',    $b['tekrar_sayisi'] > 1 ? '<span class="badge bg-danger">'.$b['tekrar_sayisi'].' Kez Bildirildi</span>' : '1'],
                    ['Koordinat', $b['lat'] && $b['lng'] ? h($b['lat'].',,'.$b['lng']) : '-'],
                    ['İlçe / Mahalle', h(($b['ilce']??'') . ' / ' . ($b['mahalle']??'-'))],
                    ['Tarih',     date('d.m.Y H:i', strtotime($b['olusturma_tarihi']))],
                    ['Güncelleme', $b['guncelleme_tarihi'] ? date('d.m.Y H:i', strtotime($b['guncelleme_tarihi'])) : '-'],
                    ['Çözüm',     $b['cozulme_tarihi'] ? date('d.m.Y H:i', strtotime($b['cozulme_tarihi'])) : '-'],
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
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-map-marker-alt text-danger me-2"></i>Konum</h6></div>
            <div class="card-body p-0">
                <div id="detayMap" style="height:200px;border-radius:0 0 12px 12px;"></div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Vatandaş Değerlendirmesi -->
        <?php if ($b['degerlendirme_puan']): ?>
        <div class="card border-0 bg-light">
            <div class="card-body py-3">
                <h6 class="fw-bold small mb-2"><i class="fas fa-star text-warning me-1"></i>Vatandaş Değerlendirmesi</h6>
                <div class="mb-1">
                    <?php for ($i=1; $i<=5; $i++): ?>
                    <i class="fas fa-star" style="color:<?= $i <= $b['degerlendirme_puan'] ? '#f59e0b' : '#d1d5db' ?>;"></i>
                    <?php endfor; ?>
                    <span class="ms-1 small fw-semibold"><?= ['','Çok Kötü','Kötü','Orta','İyi','Çok İyi!'][$b['degerlendirme_puan']] ?></span>
                    <span class="text-muted ms-2" style="font-size:.75rem;"><?= $b['degerlendirme_tarihi'] ? date('d.m.Y', strtotime($b['degerlendirme_tarihi'])) : '' ?></span>
                </div>
                <?php if ($b['degerlendirme_yorum']): ?>
                <p class="small text-muted mb-0 mt-1" style="white-space:pre-line;">"<?= h($b['degerlendirme_yorum']) ?>"</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php
$ekstra_js  = '<script>';
$ekstra_js .= 'document.getElementById("yeniDurumSel")?.addEventListener("change",function(){';
$ekstra_js .= 'document.getElementById("redAlan").style.display=this.value==="reddedildi"?"block":"none";});';
$ekstra_js .= '</script>';
if ($b['lat'] && $b['lng']) {
    $lat = (float)$b['lat'];
    $lng = (float)$b['lng'];
    $ekstra_js .= '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">';
    $ekstra_js .= '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>';
    $ekstra_js .= '<script>window.addEventListener("DOMContentLoaded",function(){';
    $ekstra_js .= 'var map=L.map("detayMap").setView([' . $lat . ',' . $lng . '],16);';
    $ekstra_js .= 'L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",{maxZoom:19,attribution:"&copy; OpenStreetMap"}).addTo(map);';
    $ekstra_js .= 'L.marker([' . $lat . ',' . $lng . ']).addTo(map);';
    $ekstra_js .= '});</script>';
}
include 'inc/footer.php'; ?>
