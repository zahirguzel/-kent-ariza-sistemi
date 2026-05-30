<?php
/**
 * Yakın Bildirim Kontrolü — Haversine 50m
 */
header('Content-Type: application/json; charset=utf-8');
// Sadece GET isteği
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['yakin' => []]);
    exit;
}

require_once dirname(__DIR__) . '/inc/config.php';

$lat = floatval($_GET['lat'] ?? 0);
$lng = floatval($_GET['lng'] ?? 0);

if (!$lat || !$lng) {
    echo json_encode(['yakin' => []]);
    exit;
}

// Haversine formülü — 50m yarıçap içindeki açık bildirimler
$sql = "
    SELECT id, takip_no, baslik, durum, lat, lng,
        ROUND(6371000 * ACOS(LEAST(1,
            COS(RADIANS(?)) * COS(RADIANS(lat)) * COS(RADIANS(lng) - RADIANS(?))
            + SIN(RADIANS(?)) * SIN(RADIANS(lat))
        ))) AS mesafe
    FROM bildirimler
    WHERE durum NOT IN ('cozuldu','reddedildi')
    HAVING mesafe < 50
    ORDER BY mesafe ASC
    LIMIT 3
";

$st = $baglanti->prepare($sql);
$st->bind_param('ddd', $lat, $lng, $lat);
$st->execute();
$result = $st->get_result();

$yakin = [];
while ($row = $result->fetch_assoc()) {
    $yakin[] = [
        'id'       => (int)$row['id'],
        'takip_no' => $row['takip_no'],
        'baslik'   => $row['baslik'],
        'durum'    => $row['durum'],
        'mesafe'   => (int)$row['mesafe'],
    ];
}
$st->close();

echo json_encode(['yakin' => $yakin]);
