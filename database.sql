-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Anamakine: 127.0.0.1
-- Üretim Zamanı: 30 May 2026, 23:09:04
-- Sunucu sürümü: 10.4.32-MariaDB
-- PHP Sürümü: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `iskenderun_ariza`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `ayarlar`
--

CREATE TABLE `ayarlar` (
  `id` int(10) UNSIGNED NOT NULL,
  `site_adi` varchar(200) NOT NULL DEFAULT 'İskenderun Kent Arıza Sistemi',
  `site_slogan` varchar(300) DEFAULT 'Şehrinizi daha yaşanabilir yapın',
  `iletisim_email` varchar(150) DEFAULT 'ariza@iskenderun.bel.tr',
  `telefon` varchar(30) DEFAULT '0326 000 00 00',
  `adres` varchar(500) DEFAULT 'İskenderun Belediyesi, Hatay',
  `harita_lat` decimal(10,7) NOT NULL DEFAULT 36.5870000,
  `harita_lng` decimal(10,7) NOT NULL DEFAULT 36.1647000,
  `harita_zoom` int(11) NOT NULL DEFAULT 13,
  `maps_api_key` varchar(255) DEFAULT '' COMMENT 'Google Maps API Key buraya girilecek',
  `mail_gonderici` varchar(150) DEFAULT '',
  `mail_sifre` varchar(255) DEFAULT '',
  `mail_smtp` varchar(150) DEFAULT 'smtp.gmail.com',
  `mail_port` int(11) DEFAULT 587
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `ayarlar`
--

INSERT INTO `ayarlar` (`id`, `site_adi`, `site_slogan`, `iletisim_email`, `telefon`, `adres`, `harita_lat`, `harita_lng`, `harita_zoom`, `maps_api_key`, `mail_gonderici`, `mail_sifre`, `mail_smtp`, `mail_port`) VALUES
(1, 'İskenderun Kent Arıza Sistemi', 'Şehrinizi birlikte daha yaşanabilir yapın', 'ariza@iskenderun.bel.tr', '0326 613 00 00', 'İskenderun Belediyesi, Atatürk Cd., İskenderun / Hatay', 36.5870000, 36.1647000, 13, '', '', '', 'smtp.gmail.com', 587);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `bildirimler`
--

CREATE TABLE `bildirimler` (
  `id` int(10) UNSIGNED NOT NULL,
  `takip_no` varchar(20) NOT NULL COMMENT 'BLD-YYYYMMDD-NNNN formatı',
  `kullanici_id` int(10) UNSIGNED DEFAULT NULL,
  `kategori_id` int(10) UNSIGNED DEFAULT NULL,
  `atanan_birim_id` int(10) UNSIGNED DEFAULT NULL,
  `baslik` varchar(250) NOT NULL,
  `aciklama` text NOT NULL,
  `aciliyet` enum('dusuk','orta','yuksek','acil') NOT NULL DEFAULT 'orta',
  `durum` enum('beklemede','incelemede','birime_atandi','atandi','devam_ediyor','cozuldu','reddedildi') NOT NULL DEFAULT 'beklemede',
  `tekrar_sayisi` int(11) NOT NULL DEFAULT 1,
  `red_nedeni` text DEFAULT NULL,
  `lat` decimal(10,7) DEFAULT NULL,
  `lng` decimal(10,7) DEFAULT NULL,
  `adres` varchar(500) DEFAULT NULL,
  `ilce` varchar(100) DEFAULT NULL,
  `mahalle` varchar(100) DEFAULT NULL,
  `olusturma_tarihi` datetime NOT NULL DEFAULT current_timestamp(),
  `guncelleme_tarihi` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `cozulme_tarihi` datetime DEFAULT NULL,
  `admin_notu` text DEFAULT NULL,
  `degerlendirme_puan` tinyint(3) UNSIGNED DEFAULT NULL COMMENT '1-5 arası vatandaş puanı',
  `degerlendirme_yorum` text DEFAULT NULL,
  `degerlendirme_tarihi` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `bildirimler`
--

INSERT INTO `bildirimler` (`id`, `takip_no`, `kullanici_id`, `kategori_id`, `atanan_birim_id`, `baslik`, `aciklama`, `aciliyet`, `durum`, `tekrar_sayisi`, `red_nedeni`, `lat`, `lng`, `adres`, `ilce`, `mahalle`, `olusturma_tarihi`, `guncelleme_tarihi`, `cozulme_tarihi`, `admin_notu`, `degerlendirme_puan`, `degerlendirme_yorum`, `degerlendirme_tarihi`) VALUES
(1, 'BLD-20260401-0001', 1, 1, NULL, 'Atatürk Caddesi üzerinde büyük çukur', 'Atatürk Caddesi ile Cumhuriyet Sokağı kesişiminde yaklaşık 50cm derinliğinde tehlikeli bir çukur oluşmuştur. Araçlar hasar görmektedir.', 'yuksek', 'incelemede', 2, NULL, 36.5872000, 36.1645000, 'Atatürk Cd., İskenderun', 'İskenderun', 'Merkez', '2026-04-09 10:55:08', '2026-05-15 14:49:33', NULL, NULL, NULL, NULL, NULL),
(2, 'BLD-20260402-0002', 2, 9, NULL, 'Sökülen sokak lambası tehlike oluşturuyor', 'Barbaros Mahallesi 5. Sokak\'ta lamba direği devrilmiş, kablolar açıkta kalmıştır. Acil müdahale gerekmektedir.', 'acil', 'cozuldu', 1, NULL, 36.5890000, 36.1680000, 'Barbaros Mah. 5. Sk., İskenderun', 'İskenderun', 'Barbaros', '2026-04-09 10:55:08', '2026-04-09 12:10:55', '2026-04-09 12:10:55', NULL, NULL, NULL, NULL),
(3, 'BLD-20260403-0003', 1, 6, NULL, 'Su borusu patladı, yol su altında', 'Özgürlük Mahallesi 3. Cadde\'de su borusu patlamış, cadde su altında kalmıştır.', 'acil', 'cozuldu', 1, NULL, 36.5850000, 36.1620000, 'Özgürlük Mah. 3. Cd., İskenderun', 'İskenderun', 'Özgürlük', '2026-04-09 10:55:08', '2026-04-09 10:55:08', '2026-04-09 10:55:08', NULL, NULL, NULL, NULL),
(4, 'BLD-20260404-0004', 2, 4, 1, 'Merkez Parkı\'nda bakımsız çalılar', 'Merkez Parkı içindeki çalıların budanması gerekmektedir. Yolları kapatmaktadır.', 'dusuk', 'birime_atandi', 2, '', 36.5865000, 36.1660000, 'Merkez Parkı, İskenderun', 'İskenderun', 'Merkez', '2026-04-09 10:55:08', '2026-05-15 14:51:27', NULL, '', NULL, NULL, NULL),
(5, 'BLD-20260405-0005', 1, 12, NULL, 'Çöp konteynerleri haftadır boşaltılmadı', 'Şehit Pamir Mahallesi\'nde birden fazla konteyner haftadır boşaltılmamış, çevre sağlığını tehdit etmektedir.', 'yuksek', 'devam_ediyor', 1, NULL, 36.5855000, 36.1700000, 'Şehit Pamir Mah., İskenderun', 'İskenderun', 'Şehit Pamir', '2026-04-09 10:55:08', NULL, NULL, NULL, NULL, NULL, NULL),
(6, 'BLD-20260409-0001', 3, 11, NULL, '0', 'sdaggqagrgqwrgrgwrgwgwrgwrgwawgwqr r  rgrqw qrw', 'yuksek', 'atandi', 1, '', 36.5557487, 36.1145550, '', 'İskenderun', '', '2026-04-09 11:13:26', '2026-04-09 11:49:45', NULL, 'en akın zamanda iletişime geçilecektir', NULL, NULL, NULL),
(7, 'BLD-20260409-0002', 3, 9, 4, '0', 'mahllemizdeki sokak lambası 3 gündür çalışmıyor her yer çok karanlık', 'dusuk', 'cozuldu', 1, '', 36.5896464, 36.1743554, '5 Temmuz Caddesi, Savaş Mah., İskenderun, Hatay, Akdeniz Bölgesi, 31300, Türkiye', 'İskenderun', 'Savaş Mah. 5 temmuz cadd no 12', '2026-04-09 12:57:57', '2026-04-09 13:08:05', '2026-04-09 13:08:05', 'ilgili birimlere atandı', NULL, NULL, NULL),
(8, 'BLD-20260409-0003', 3, 1, 1, '0', 'ycrpycptypcttpycttpyctypcy', 'orta', 'cozuldu', 1, NULL, 36.5843750, 36.1744337, 'Dumlupınar Mah., İskenderun, Hatay, Akdeniz Bölgesi, 31300, Türkiye', 'İskenderun', 'Dumlupınar Mah.', '2026-04-09 17:19:27', '2026-04-09 17:25:36', '2026-04-09 17:25:36', NULL, NULL, NULL, NULL),
(9, 'BLD-20260410-0001', 3, 1, 1, '0', 'iskenderun da bozuk yol insanlara sıkıntı yaşatıyor', 'orta', 'cozuldu', 1, NULL, 36.5904329, 36.1748543, 'Atatürk Bulvarı, Yenişehir Mah., İskenderun, Hatay, Akdeniz Bölgesi, 31300, Türkiye', 'İskenderun', 'Yenişehir Mah.', '2026-04-10 16:02:59', '2026-04-10 16:17:45', '2026-04-10 16:17:45', NULL, NULL, NULL, NULL),
(10, 'BLD-20260413-0001', 3, 1, 1, '0', 'kerem çalışma var yol kapalı', 'orta', 'cozuldu', 1, NULL, 36.5572157, 36.1132321, 'Akdeniz Caddesi, Karaağaç Şarkkonak, Arsuz, Hatay, Akdeniz Bölgesi, 31290, Türkiye', 'İskenderun', 'Karaağaç Şarkkonak', '2026-04-13 12:46:53', '2026-05-08 13:52:09', '2026-04-13 12:57:52', NULL, 5, '', '2026-05-08 13:52:09'),
(11, 'BLD-20260512-0001', 3, 1, 1, '0', 'karağaçta yol sfaasrbaaeetbs', 'orta', 'atandi', 1, NULL, 36.5837685, 36.1679192, 'Lava Lighting, 6, 78. Sokak, Kurtuluş Mah., İskenderun, Hatay, Akdeniz Bölgesi, 31200, Türkiye', 'İskenderun', 'Kurtuluş Mah.', '2026-05-12 13:59:07', '2026-05-15 14:52:32', '2026-05-12 14:03:59', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `bildirim_fotograflar`
--

CREATE TABLE `bildirim_fotograflar` (
  `id` int(10) UNSIGNED NOT NULL,
  `bildirim_id` int(10) UNSIGNED NOT NULL,
  `dosya_yolu` varchar(500) NOT NULL,
  `tur` enum('bildirim','cozum') NOT NULL DEFAULT 'bildirim',
  `yukleyen_tip` enum('kullanici','personel','admin') DEFAULT 'kullanici',
  `yukleyen_id` int(10) UNSIGNED DEFAULT NULL,
  `olusturma_tarihi` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `bildirim_fotograflar`
--

INSERT INTO `bildirim_fotograflar` (`id`, `bildirim_id`, `dosya_yolu`, `tur`, `yukleyen_tip`, `yukleyen_id`, `olusturma_tarihi`) VALUES
(1, 6, 'bildirim/img_69d75fa6a5ade4.12632790.jpeg', 'bildirim', 'kullanici', 3, '2026-04-09 11:13:26'),
(2, 2, 'cozum/img_69d76d1fc0f698.37042127.jpg', 'cozum', 'personel', 4, '2026-04-09 12:10:55'),
(3, 7, 'bildirim/img_69d77825f3b130.93699406.jpg', 'bildirim', 'kullanici', 3, '2026-04-09 12:57:57'),
(4, 7, 'cozum/img_69d77a85b70c47.71341717.jpg', 'cozum', 'personel', 5, '2026-04-09 13:08:05'),
(5, 9, 'bildirim/img_69d8f50357a0d9.24890097.jpg', 'bildirim', 'kullanici', 3, '2026-04-10 16:02:59'),
(6, 10, 'bildirim/img_69dcbb8da8d033.47145452.jpeg', 'bildirim', 'kullanici', 3, '2026-04-13 12:46:53'),
(7, 10, 'cozum/img_69dcbe20ee90a0.16643572.jpeg', 'cozum', 'personel', 2, '2026-04-13 12:57:52'),
(8, 11, 'bildirim/img_6a0307fbdd8ab0.70814929.jpeg', 'bildirim', 'kullanici', 3, '2026-05-12 13:59:07'),
(9, 11, 'cozum/img_6a03091f7de493.09520435.jpeg', 'cozum', 'personel', 2, '2026-05-12 14:03:59');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `bildirim_yorumlar`
--

CREATE TABLE `bildirim_yorumlar` (
  `id` int(10) UNSIGNED NOT NULL,
  `bildirim_id` int(10) UNSIGNED NOT NULL,
  `yorum` text NOT NULL,
  `yazan_tip` enum('kullanici','personel','admin') NOT NULL DEFAULT 'admin',
  `yazan_id` int(10) UNSIGNED NOT NULL,
  `olusturma_tarihi` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `bildirim_yorumlar`
--

INSERT INTO `bildirim_yorumlar` (`id`, `bildirim_id`, `yorum`, `yazan_tip`, `yazan_id`, `olusturma_tarihi`) VALUES
(1, 6, 'en akın zamanda iletişime geçilecektir', 'admin', 1, '2026-04-09 11:49:45'),
(2, 2, 'Müdahale tamamlandı. Çözüm: işlem tamamlandı', 'personel', 4, '2026-04-09 12:10:55'),
(3, 7, 'ilgili birimlere atandı', 'admin', 1, '2026-04-09 12:59:08'),
(4, 7, 'Bildirim Elektrik İşleri Müdürlüğü birimine yönlendirildi.', 'admin', 1, '2026-04-09 13:06:14'),
(5, 7, 'Bildirim personele atandı: Ali Çelik', 'personel', 9, '2026-04-09 13:06:57'),
(6, 7, 'Saha müdahalesi başlatıldı.', 'personel', 5, '2026-04-09 13:07:41'),
(7, 7, 'Müdahale tamamlandı. Çözüm: tadilat yapıldı', 'personel', 5, '2026-04-09 13:08:05'),
(8, 8, 'Bildirim Fen İşleri Müdürlüğü birimine yönlendirildi.', 'admin', 1, '2026-04-09 17:22:03'),
(9, 8, 'Bildirim personele atandı: Ahmet Yılmaz', 'personel', 6, '2026-04-09 17:23:08'),
(10, 8, 'Saha müdahalesi başlatıldı.', 'personel', 2, '2026-04-09 17:25:25'),
(11, 8, 'Müdahale tamamlandı. Çözüm: xfyxfyfxfx', 'personel', 2, '2026-04-09 17:25:36'),
(12, 9, 'Bildirim Fen İşleri Müdürlüğü birimine yönlendirildi.', 'admin', 1, '2026-04-10 16:09:59'),
(13, 9, 'Bildirim personele atandı: Ahmet Yılmaz', 'personel', 6, '2026-04-10 16:16:52'),
(14, 9, 'Saha müdahalesi başlatıldı.', 'personel', 2, '2026-04-10 16:17:27'),
(15, 9, 'Müdahale tamamlandı. Çözüm: görev tamam', 'personel', 2, '2026-04-10 16:17:45'),
(16, 10, 'Bildirim Fen İşleri Müdürlüğü birimine yönlendirildi.', 'admin', 1, '2026-04-13 12:48:19'),
(17, 10, 'Bildirim personele atandı: Ahmet Yılmaz', 'personel', 6, '2026-04-13 12:53:47'),
(18, 10, 'Saha müdahalesi başlatıldı.', 'personel', 2, '2026-04-13 12:57:33'),
(19, 10, 'Müdahale tamamlandı. Çözüm: işlem tamam yol açıldı', 'personel', 2, '2026-04-13 12:57:52'),
(20, 11, 'Bildirim Fen İşleri Müdürlüğü birimine yönlendirildi.', 'admin', 1, '2026-05-12 14:01:08'),
(21, 11, 'Bildirim personele atandı: Ahmet Yılmaz', 'personel', 6, '2026-05-12 14:02:20'),
(22, 11, 'Saha müdahalesi başlatıldı.', 'personel', 2, '2026-05-12 14:03:37'),
(23, 11, 'Müdahale tamamlandı. Çözüm: işlem bitii', 'personel', 2, '2026-05-12 14:03:59'),
(24, 4, 'Bildirim Fen İşleri Müdürlüğü birimine yönlendirildi.', 'admin', 1, '2026-05-15 14:51:27'),
(25, 11, 'Bildirim personele atandı: Ahmet Yılmaz', 'personel', 6, '2026-05-15 14:52:32');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `birimler`
--

CREATE TABLE `birimler` (
  `id` int(10) UNSIGNED NOT NULL,
  `birim_adi` varchar(150) NOT NULL,
  `aciklama` text DEFAULT NULL,
  `renk` varchar(10) NOT NULL DEFAULT '#3B82F6' COMMENT 'Bootstrap badge rengi (hex)',
  `icon` varchar(50) NOT NULL DEFAULT 'fas fa-building',
  `aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `birimler`
--

INSERT INTO `birimler` (`id`, `birim_adi`, `aciklama`, `renk`, `icon`, `aktif`) VALUES
(1, 'Fen İşleri Müdürlüğü', 'Yol, kaldırım, köprü ve altyapı çalışmaları', '#3B82F6', 'fas fa-road', 1),
(2, 'Park ve Bahçeler Müdürlüğü', 'Park, yeşil alan ve peyzaj düzenlemeleri', '#10B981', 'fas fa-tree', 1),
(3, 'Su ve Kanalizasyon Müdürlüğü', 'Su tesisatı, kanalizasyon ve içme suyu hizmetleri', '#06B6D4', 'fas fa-tint', 1),
(4, 'Elektrik İşleri Müdürlüğü', 'Aydınlatma, trafik ışıkları ve elektrik altyapısı', '#F59E0B', 'fas fa-bolt', 1),
(5, 'Çevre Koruma Müdürlüğü', 'Çöp toplama, çevre kirliliği ve atık yönetimi', '#8B5CF6', 'fas fa-recycle', 1),
(6, 'Zabıta Müdürlüğü', 'Düzen, gürültü ve işgal şikayetleri', '#EF4444', 'fas fa-shield-alt', 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `gorevler`
--

CREATE TABLE `gorevler` (
  `id` int(10) UNSIGNED NOT NULL,
  `bildirim_id` int(10) UNSIGNED NOT NULL,
  `personel_id` int(10) UNSIGNED DEFAULT NULL,
  `atayan_admin_id` int(10) UNSIGNED DEFAULT NULL,
  `atayan_birim_sefi_id` int(10) UNSIGNED DEFAULT NULL,
  `atama_tarihi` datetime NOT NULL DEFAULT current_timestamp(),
  `baslama_tarihi` datetime DEFAULT NULL,
  `tamamlanma_tarihi` datetime DEFAULT NULL,
  `durum` enum('atandi','devam','tamamlandi') NOT NULL DEFAULT 'atandi',
  `personel_notu` text DEFAULT NULL,
  `cozum_aciklamasi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `gorevler`
--

INSERT INTO `gorevler` (`id`, `bildirim_id`, `personel_id`, `atayan_admin_id`, `atayan_birim_sefi_id`, `atama_tarihi`, `baslama_tarihi`, `tamamlanma_tarihi`, `durum`, `personel_notu`, `cozum_aciklamasi`) VALUES
(1, 2, 4, 1, NULL, '2026-04-09 10:55:08', NULL, '2026-04-09 12:10:55', 'tamamlandi', NULL, 'işlem tamamlandı'),
(2, 3, 3, 1, NULL, '2026-04-09 10:55:08', NULL, NULL, 'tamamlandi', NULL, NULL),
(3, 7, 5, NULL, 9, '2026-04-09 13:06:57', '2026-04-09 13:07:41', '2026-04-09 13:08:05', 'tamamlandi', NULL, 'tadilat yapıldı'),
(4, 8, 2, NULL, 6, '2026-04-09 17:23:08', '2026-04-09 17:25:25', '2026-04-09 17:25:36', 'tamamlandi', NULL, 'xfyxfyfxfx'),
(5, 9, 2, NULL, 6, '2026-04-10 16:16:52', '2026-04-10 16:17:27', '2026-04-10 16:17:45', 'tamamlandi', NULL, 'görev tamam'),
(6, 10, 2, NULL, 6, '2026-04-13 12:53:47', '2026-04-13 12:57:33', '2026-04-13 12:57:52', 'tamamlandi', NULL, 'işlem tamam yol açıldı'),
(7, 11, 2, NULL, 6, '2026-05-12 14:02:20', '2026-05-12 14:03:37', '2026-05-12 14:03:59', 'tamamlandi', NULL, 'işlem bitii'),
(8, 11, 2, NULL, 6, '2026-05-15 14:52:32', NULL, NULL, 'atandi', NULL, NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kategoriler`
--

CREATE TABLE `kategoriler` (
  `id` int(10) UNSIGNED NOT NULL,
  `kategori_adi` varchar(150) NOT NULL,
  `birim_id` int(10) UNSIGNED DEFAULT NULL,
  `icon` varchar(50) NOT NULL DEFAULT 'fas fa-wrench',
  `renk` varchar(10) NOT NULL DEFAULT '#6B7280',
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `oncelik` tinyint(3) UNSIGNED NOT NULL DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `kategoriler`
--

INSERT INTO `kategoriler` (`id`, `kategori_adi`, `birim_id`, `icon`, `renk`, `aktif`, `oncelik`) VALUES
(1, 'Çukur / Bozuk Yol', 1, 'fas fa-exclamation-triangle', '#EF4444', 1, 5),
(2, 'Kaldırım Hasarı', 1, 'fas fa-walking', '#F97316', 1, 5),
(3, 'Köprü / Geçit Sorunu', 1, 'fas fa-archway', '#8B5CF6', 1, 5),
(4, 'Park Bakımsızlığı', 2, 'fas fa-leaf', '#10B981', 1, 5),
(5, 'Çocuk Oyun Alanı Hasarı', 2, 'fas fa-child', '#06B6D4', 1, 5),
(6, 'Su Borusu Patlaması', 3, 'fas fa-water', '#3B82F6', 1, 5),
(7, 'Kanalizasyon Tıkanıklığı', 3, 'fas fa-toilet', '#78716C', 1, 5),
(8, 'Su Kesintisi', 3, 'fas fa-tint-slash', '#6B7280', 1, 5),
(9, 'Arızalı Sokak Lambası', 4, 'fas fa-lightbulb', '#F59E0B', 1, 5),
(10, 'Trafik Işığı Arızası', 4, 'fas fa-traffic-light', '#F97316', 1, 5),
(11, 'Elektrik Kesintisi', 4, 'fas fa-plug', '#EF4444', 1, 5),
(12, 'Çöp Toplama Sorunu', 5, 'fas fa-trash', '#6B7280', 1, 5),
(13, 'İzinsiz Çöp Dökümü', 5, 'fas fa-dumpster-fire', '#DC2626', 1, 5),
(14, 'Ağaç Devrilmesi / Tehlikesi', 2, 'fas fa-tree', '#065F46', 1, 5),
(15, 'İşgaliye / İzinsiz Yapı', 6, 'fas fa-store-slash', '#EF4444', 1, 5),
(16, 'Gürültü Şikayeti', 6, 'fas fa-volume-up', '#7C3AED', 1, 5);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kullanicilar`
--

CREATE TABLE `kullanicilar` (
  `id` int(10) UNSIGNED NOT NULL,
  `ad_soyad` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telefon` varchar(20) DEFAULT NULL,
  `sifre` varchar(255) NOT NULL COMMENT 'password_hash ile saklanır',
  `avatar` varchar(255) DEFAULT 'default.png',
  `aktif` tinyint(1) NOT NULL DEFAULT 1 COMMENT '0=Engellenmiş',
  `kayit_tarihi` datetime NOT NULL DEFAULT current_timestamp(),
  `son_giris` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `kullanicilar`
--

INSERT INTO `kullanicilar` (`id`, `ad_soyad`, `email`, `telefon`, `sifre`, `avatar`, `aktif`, `kayit_tarihi`, `son_giris`) VALUES
(1, 'Ayşe Öztürk', 'ayse@example.com', '0555 123 45 67', '$2y$12$XiXPrlhqV...', 'default.png', 1, '2026-04-09 10:55:08', NULL),
(2, 'Hasan Bulut', 'hasan@example.com', '0555 987 65 43', '$2y$12$XiXPrlhqV...', 'default.png', 1, '2026-04-09 10:55:08', NULL),
(3, 'Zahir Güzel', 'fbzahurfr@gmail.com', '05318967852', '$2y$12$DMIcGW9z0WDJbOms0eO2l.XrSv2IZbgToMchUk9MwDjxVgNn1SESy', 'default.png', 1, '2026-04-09 11:10:25', '2026-05-30 23:29:33'),
(4, 'izzet', 'izzet@gmail.com', '055 555555', '$2y$12$Y51D2nMNVJXEIfRnrDwwoeHh9vG3S3IxGv6IpUvX/KgrO1dSJAike', 'default.png', 1, '2026-04-13 12:51:17', NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `yoneticiler`
--

CREATE TABLE `yoneticiler` (
  `id` int(10) UNSIGNED NOT NULL,
  `ad_soyad` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `sifre` varchar(255) NOT NULL,
  `telefon` varchar(20) DEFAULT NULL,
  `rol` enum('admin','birim_sefi','personel') NOT NULL DEFAULT 'personel',
  `birim_id` int(10) UNSIGNED DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `kayit_tarihi` datetime NOT NULL DEFAULT current_timestamp(),
  `son_giris` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `yoneticiler`
--

INSERT INTO `yoneticiler` (`id`, `ad_soyad`, `email`, `sifre`, `telefon`, `rol`, `birim_id`, `aktif`, `kayit_tarihi`, `son_giris`) VALUES
(1, 'Sistem Yöneticisi', 'admin@iskenderun.bel.tr', '$2y$12$ZyoWO1Nk3SniBgCMujCmWe0wtjx5hqF8NyYDP6rftWTGogw3Y1L.a', '0326 613 00 00', 'admin', NULL, 1, '2026-04-09 10:55:07', '2026-05-30 23:41:05'),
(2, 'Ahmet Yılmaz', 'ahmet.yilmaz@iskenderun.bel.tr', '$2y$12$ZyoWO1Nk3SniBgCMujCmWe0wtjx5hqF8NyYDP6rftWTGogw3Y1L.a', '0530 111 22 33', 'personel', 1, 1, '2026-04-09 10:55:07', '2026-05-30 23:44:37'),
(3, 'Mehmet Demir', 'mehmet.demir@iskenderun.bel.tr', '$2y$12$ZyoWO1Nk3SniBgCMujCmWe0wtjx5hqF8NyYDP6rftWTGogw3Y1L.a', '0530 222 33 44', 'personel', 2, 1, '2026-04-09 10:55:07', NULL),
(4, 'Fatma Kaya', 'fatma.kaya@iskenderun.bel.tr', '$2y$12$ZyoWO1Nk3SniBgCMujCmWe0wtjx5hqF8NyYDP6rftWTGogw3Y1L.a', '0530 333 44 55', 'personel', 3, 1, '2026-04-09 10:55:07', '2026-04-09 12:10:28'),
(5, 'Ali Çelik', 'ali.celik@iskenderun.bel.tr', '$2y$12$ZyoWO1Nk3SniBgCMujCmWe0wtjx5hqF8NyYDP6rftWTGogw3Y1L.a', '0530 444 55 66', 'personel', 4, 1, '2026-04-09 10:55:07', '2026-04-09 17:23:56'),
(6, 'Fen İşleri Müdürlüğü Şefi', 'sef.fenislerimudurlugu@iskenderun.bel.tr', '$2y$12$VyoOn2r.3SOXwhbunbO5Very7x09W1/aQHJLc.Ybd8hINrz6bN/o6', NULL, 'birim_sefi', 1, 1, '2026-04-09 12:15:29', '2026-05-30 23:42:36'),
(7, 'Park ve Bahçeler Müdürlüğü Şefi', 'sef.parkvebahcelermudurlugu@iskenderun.bel.tr', '$2y$12$VyoOn2r.3SOXwhbunbO5Very7x09W1/aQHJLc.Ybd8hINrz6bN/o6', NULL, 'birim_sefi', 2, 1, '2026-04-09 12:15:29', NULL),
(8, 'Su ve Kanalizasyon Müdürlüğü Şefi', 'sef.suvekanalizasyonmudurlugu@iskenderun.bel.tr', '$2y$12$VyoOn2r.3SOXwhbunbO5Very7x09W1/aQHJLc.Ybd8hINrz6bN/o6', NULL, 'birim_sefi', 3, 1, '2026-04-09 12:15:29', NULL),
(9, 'Elektrik İşleri Müdürlüğü Şefi', 'sef.elektrikislerimudurlugu@iskenderun.bel.tr', '$2y$12$VyoOn2r.3SOXwhbunbO5Very7x09W1/aQHJLc.Ybd8hINrz6bN/o6', NULL, 'birim_sefi', 4, 1, '2026-04-09 12:15:29', '2026-04-09 13:06:23'),
(10, 'Çevre Koruma Müdürlüğü Şefi', 'sef.cevrekorumamudurlugu@iskenderun.bel.tr', '$2y$12$VyoOn2r.3SOXwhbunbO5Very7x09W1/aQHJLc.Ybd8hINrz6bN/o6', NULL, 'birim_sefi', 5, 1, '2026-04-09 12:15:29', '2026-04-09 13:04:52');

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `ayarlar`
--
ALTER TABLE `ayarlar`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `bildirimler`
--
ALTER TABLE `bildirimler`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `takip_no` (`takip_no`),
  ADD UNIQUE KEY `uk_takip_no` (`takip_no`),
  ADD KEY `kullanici_id` (`kullanici_id`),
  ADD KEY `kategori_id` (`kategori_id`),
  ADD KEY `idx_durum` (`durum`),
  ADD KEY `idx_aciliyet` (`aciliyet`),
  ADD KEY `idx_tarih` (`olusturma_tarihi`);

--
-- Tablo için indeksler `bildirim_fotograflar`
--
ALTER TABLE `bildirim_fotograflar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bildirim_id` (`bildirim_id`);

--
-- Tablo için indeksler `bildirim_yorumlar`
--
ALTER TABLE `bildirim_yorumlar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bildirim` (`bildirim_id`);

--
-- Tablo için indeksler `birimler`
--
ALTER TABLE `birimler`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `gorevler`
--
ALTER TABLE `gorevler`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bildirim_id` (`bildirim_id`),
  ADD KEY `atayan_admin_id` (`atayan_admin_id`),
  ADD KEY `idx_personel` (`personel_id`),
  ADD KEY `idx_durum` (`durum`);

--
-- Tablo için indeksler `kategoriler`
--
ALTER TABLE `kategoriler`
  ADD PRIMARY KEY (`id`),
  ADD KEY `birim_id` (`birim_id`);

--
-- Tablo için indeksler `kullanicilar`
--
ALTER TABLE `kullanicilar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uk_email` (`email`);

--
-- Tablo için indeksler `yoneticiler`
--
ALTER TABLE `yoneticiler`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uk_email` (`email`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `ayarlar`
--
ALTER TABLE `ayarlar`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `bildirimler`
--
ALTER TABLE `bildirimler`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Tablo için AUTO_INCREMENT değeri `bildirim_fotograflar`
--
ALTER TABLE `bildirim_fotograflar`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Tablo için AUTO_INCREMENT değeri `bildirim_yorumlar`
--
ALTER TABLE `bildirim_yorumlar`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Tablo için AUTO_INCREMENT değeri `birimler`
--
ALTER TABLE `birimler`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Tablo için AUTO_INCREMENT değeri `gorevler`
--
ALTER TABLE `gorevler`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Tablo için AUTO_INCREMENT değeri `kategoriler`
--
ALTER TABLE `kategoriler`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Tablo için AUTO_INCREMENT değeri `kullanicilar`
--
ALTER TABLE `kullanicilar`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Tablo için AUTO_INCREMENT değeri `yoneticiler`
--
ALTER TABLE `yoneticiler`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `bildirimler`
--
ALTER TABLE `bildirimler`
  ADD CONSTRAINT `bildirimler_ibfk_1` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bildirimler_ibfk_2` FOREIGN KEY (`kategori_id`) REFERENCES `kategoriler` (`id`) ON DELETE SET NULL;

--
-- Tablo kısıtlamaları `bildirim_fotograflar`
--
ALTER TABLE `bildirim_fotograflar`
  ADD CONSTRAINT `bildirim_fotograflar_ibfk_1` FOREIGN KEY (`bildirim_id`) REFERENCES `bildirimler` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `bildirim_yorumlar`
--
ALTER TABLE `bildirim_yorumlar`
  ADD CONSTRAINT `bildirim_yorumlar_ibfk_1` FOREIGN KEY (`bildirim_id`) REFERENCES `bildirimler` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `gorevler`
--
ALTER TABLE `gorevler`
  ADD CONSTRAINT `gorevler_ibfk_1` FOREIGN KEY (`bildirim_id`) REFERENCES `bildirimler` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `gorevler_ibfk_2` FOREIGN KEY (`personel_id`) REFERENCES `yoneticiler` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `gorevler_ibfk_3` FOREIGN KEY (`atayan_admin_id`) REFERENCES `yoneticiler` (`id`) ON DELETE SET NULL;

--
-- Tablo kısıtlamaları `kategoriler`
--
ALTER TABLE `kategoriler`
  ADD CONSTRAINT `kategoriler_ibfk_1` FOREIGN KEY (`birim_id`) REFERENCES `birimler` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
