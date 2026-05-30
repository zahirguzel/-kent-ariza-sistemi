<?php
// Birim Şefi Paneli Config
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

function birimSefiKontrolB() {
    if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_rol'] !== 'birim_sefi' && $_SESSION['admin_rol'] !== 'admin')) {
        header("Location: signin.php");
        exit;
    }
}
