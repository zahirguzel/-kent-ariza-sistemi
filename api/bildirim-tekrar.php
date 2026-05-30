<?php
/**
 * Bildirim Tekrarı API'si
 * Mevcut bir bildirimin tekrar_sayisi değerini artırır.
 */
header('Content-Type: application/json; charset=utf-8');
session_start();

// Sadece POST isteği
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Geçersiz istek türü']);
    exit;
}

require_once dirname(__DIR__) . '/inc/config.php';

// Giriş kontrolü (Kullanıcı veya admin yapabilir)
if (!isset($_SESSION['kullanici_id']) && !isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Oturum açmanız gerekiyor']);
    exit;
}

// Girdi kontrolü
$input = json_decode(file_get_contents('php://input'), true);
$bildirim_id = isset($input['bildirim_id']) ? intval($input['bildirim_id']) : 0;

if ($bildirim_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Geçersiz bildirim ID']);
    exit;
}

// Bildirimin var olup olmadığını kontrol et
$stmt = $baglanti->prepare("SELECT id FROM bildirimler WHERE id = ?");
$stmt->bind_param('i', $bildirim_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Bildirim bulunamadı']);
    exit;
}
$stmt->close();

// Tekrar sayısını artır
$update_stmt = $baglanti->prepare("UPDATE bildirimler SET tekrar_sayisi = tekrar_sayisi + 1 WHERE id = ?");
$update_stmt->bind_param('i', $bildirim_id);

if ($update_stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Bildirim tekrarınız kaydedildi.']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Bir hata oluştu, tekrar sayısı artırılamadı.']);
}

$update_stmt->close();
