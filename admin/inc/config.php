<?php
// Veritabanı Bağlantı Ayarları (Admin)
$host       = "localhost";
$kullanici  = "root";
$sifre      = "";
$veritabani = "iskenderun_ariza";

$baglanti = new mysqli($host, $kullanici, $sifre, $veritabani);
$baglanti->set_charset("utf8mb4");

if ($baglanti->connect_error) {
    die('<div style="padding:2rem;font-family:sans-serif;color:#dc2626;">
        Veritabanı Hatası: ' . htmlspecialchars($baglanti->connect_error) . '
    </div>');
}

date_default_timezone_set('Europe/Istanbul');

// ---- Ana inc/config.php'deki yardımcı fonksiyonları dahil et ----
require_once $_SERVER['DOCUMENT_ROOT'] . '/kentariza_sistemi/inc/config.php';

// Oturum güvenlik kontrolü (admin paneli için)
function adminKontrol() {
    if (!isset($_SESSION['admin_id']) || $_SESSION['admin_rol'] !== 'admin') {
        header("Location: signin.php");
        exit;
    }
}

function birimSefiKontrol() {
    if (!isset($_SESSION['admin_id']) || $_SESSION['admin_rol'] !== 'birim_sefi') {
        header("Location: ../birim/signin.php");
        exit;
    }
}

function personelKontrol() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: ../personel/signin.php");
        exit;
    }
}
