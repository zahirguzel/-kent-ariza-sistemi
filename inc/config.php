<?php
// ================================================================
//  Veritabanı Bağlantı Ayarları
// ================================================================
$host       = "localhost";
$kullanici  = "root";
$sifre      = "";           // XAMPP default: boş
$veritabani = "iskenderun_ariza";

// Bağlantı
$baglanti = new mysqli($host, $kullanici, $sifre, $veritabani);
$baglanti->set_charset("utf8mb4");

if ($baglanti->connect_error) {
    die('<div style="font-family:sans-serif;padding:2rem;background:#fef2f2;border:2px solid #ef4444;border-radius:8px;margin:1rem;">
        <h2 style="color:#dc2626;">Veritabanı Bağlantı Hatası</h2>
        <p style="color:#7f1d1d;">Hata: ' . htmlspecialchars($baglanti->connect_error) . '</p>
        <p style="color:#6b7280;">Lütfen <code>inc/config.php</code> dosyasındaki bağlantı bilgilerini kontrol edin.</p>
    </div>');
}

// Timezone
date_default_timezone_set('Europe/Istanbul');

// ================================================================
//  Yardımcı Sabitler
// ================================================================
define('BASE_URL',     'http://localhost/kentariza_sistemi');
define('UPLOAD_PATH',  __DIR__ . '/../uploads/');
define('UPLOAD_URL',   BASE_URL . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// ================================================================
//  Yardımcı Fonksiyonlar
// ================================================================

/**
 * XSS koruması için HTML çıktısını temizle
 */
function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Takip numarası üret: BLD-YYYYMMDD-NNNN
 */
function takipNoUret($baglanti) {
    $bugun = date('Ymd');
    $prefix = 'BLD-' . $bugun . '-';
    $sql = "SELECT COUNT(*) AS adet FROM bildirimler WHERE takip_no LIKE ?";
    $like = $prefix . '%';
    $stmt = $baglanti->prepare($sql);
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $sira = str_pad($row['adet'] + 1, 4, '0', STR_PAD_LEFT);
    return $prefix . $sira;
}

/**
 * Durum etiketi HTML döndür
 */
function durumEtiketi($durum) {
    $map = [
        'beklemede'      => ['bg-secondary',          'Beklemede',       'fa-clock'],
        'incelemede'     => ['bg-warning text-dark',   'İncelemede',       'fa-search'],
        'birime_atandi'  => ['bg-purple text-white',   'Birime Atandı',    'fa-building'],
        'atandi'         => ['bg-info text-dark',       'Personele Atandı', 'fa-user-check'],
        'devam_ediyor'   => ['bg-primary',              'Devam Ediyor',     'fa-spinner'],
        'cozuldu'        => ['bg-success',              'Çözüldü',          'fa-check-circle'],
        'reddedildi'     => ['bg-danger',               'Reddedildi',       'fa-times-circle'],
    ];
    $d = $map[$durum] ?? ['bg-secondary', 'Bilinmiyor', 'fa-question'];
    // bg-purple Bootstrap'te yok, inline style ile çöz
    if ($durum === 'birime_atandi') {
        return '<span class="badge" style="background:#7c3aed;"><i class="fas fa-building me-1"></i>Birime Atandı</span>';
    }
    return '<span class="badge ' . $d[0] . '"><i class="fas ' . $d[2] . ' me-1"></i>' . $d[1] . '</span>';
}

/**
 * Aciliyet etiketi HTML döndür
 */
function aciliyetEtiketi($aciliyet) {
    $map = [
        'dusuk'   => ['bg-success',  'Düşük',  'fa-arrow-down'],
        'orta'    => ['bg-warning text-dark', 'Orta', 'fa-minus'],
        'yuksek'  => ['bg-danger',   'Yüksek', 'fa-arrow-up'],
        'acil'    => ['bg-dark',     'ACİL',   'fa-exclamation-circle'],
    ];
    $a = $map[$aciliyet] ?? ['bg-secondary', 'Bilinmiyor', 'fa-question'];
    return '<span class="badge ' . $a[0] . '"><i class="fas ' . $a[2] . ' me-1"></i>' . $a[1] . '</span>';
}

/**
 * Zaman farkı okunabilir formatta
 */
function zamanFarki($tarih) {
    if (!$tarih) return 'Belirtilmedi';
    $fark = time() - strtotime($tarih);
    if ($fark < 60)         return $fark . ' saniye önce';
    if ($fark < 3600)       return floor($fark / 60) . ' dakika önce';
    if ($fark < 86400)      return floor($fark / 3600) . ' saat önce';
    if ($fark < 2592000)    return floor($fark / 86400) . ' gün önce';
    return date('d.m.Y H:i', strtotime($tarih));
}

/**
 * Güvenli dosya yükleme
 */
function dosyaYukle($file, $klasor = 'bildirim') {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > MAX_FILE_SIZE) return false;
    if (!in_array($file['type'], ALLOWED_TYPES)) return false;

    $uzanti = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $yeniAd = uniqid('img_', true) . '.' . $uzanti;
    $hedef  = UPLOAD_PATH . $klasor . '/' . $yeniAd;

    if (!is_dir(UPLOAD_PATH . $klasor)) {
        mkdir(UPLOAD_PATH . $klasor, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $hedef)) {
        return $klasor . '/' . $yeniAd;
    }
    return false;
}

/**
 * Sistem ayarlarını çek (tek satır)
 */
function getAyar($baglanti) {
    static $ayar = null;
    if ($ayar === null) {
        $r = $baglanti->query("SELECT * FROM ayarlar WHERE id=1");
        $ayar = $r ? $r->fetch_assoc() : [];
    }
    return $ayar;
}
