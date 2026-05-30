<?php
/**
 * Haritada Gösterilecek Aktif Bildirimler API'si
 */
header('Content-Type: application/json; charset=utf-8');
// Sadece GET isteği
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([]);
    exit;
}

require_once dirname(__DIR__) . '/inc/config.php';

// 'cozuldu' veya 'reddedildi' olmayan bildirimleri getir
// Aynı zamanda kategorinin icon ve rengini de çekebiliriz
$sql = "
    SELECT b.id, b.takip_no, b.baslik, b.durum, b.lat, b.lng, k.icon, k.renk
    FROM bildirimler b
    LEFT JOIN kategoriler k ON b.kategori_id = k.id
    WHERE b.durum NOT IN ('cozuldu','reddedildi') AND b.lat IS NOT NULL AND b.lng IS NOT NULL
";

$result = $baglanti->query($sql);
$bildirimler = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $bildirimler[] = [
            'id'       => (int)$row['id'],
            'takip_no' => $row['takip_no'],
            'baslik'   => $row['baslik'],
            'durum'    => $row['durum'],
            'lat'      => (float)$row['lat'],
            'lng'      => (float)$row['lng'],
            'icon'     => $row['icon'] ?? 'fas fa-map-marker-alt',
            'renk'     => $row['renk'] ?? '#dc3545',
        ];
    }
}

echo json_encode($bildirimler);
