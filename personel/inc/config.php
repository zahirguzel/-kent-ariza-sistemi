<?php
// Personel Paneli Config
$host       = "localhost";
$kullanici  = "root";
$sifre      = "";
$veritabani = "iskenderun_ariza";

$baglanti = new mysqli($host, $kullanici, $sifre, $veritabani);
$baglanti->set_charset("utf8mb4");

if ($baglanti->connect_error) {
    die('<div style="padding:2rem;font-family:sans-serif;color:#dc2626;">Veritabanı Hatası: ' . htmlspecialchars($baglanti->connect_error) . '</div>');
}

date_default_timezone_set('Europe/Istanbul');
require_once $_SERVER['DOCUMENT_ROOT'] . '/kentariza_sistemi/inc/config.php';

function personelKontrolP() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: signin.php");
        exit;
    }
    // Hem admin hem personel girebilir bu panele
}
