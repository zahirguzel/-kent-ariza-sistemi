<?php
ob_start();
session_start();
require_once 'inc/config.php';
adminKontrol();

$ayar = getAyar($baglanti);
$sayfa_basligi = 'İstatistikler';

// Genel istatistikler
$toplam      = $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler")->fetch_assoc()['c'];
$cozuldu     = $baglanti->query("SELECT COUNT(*) AS c FROM bildirimler WHERE durum='cozuldu'")->fetch_assoc()['c'];
$cozumOrani  = $toplam > 0 ? round(($cozuldu / $toplam) * 100, 1) : 0;

// Ort. çözüm süresi (saat)
$ortalama = $baglanti->query("
    SELECT AVG(TIMESTAMPDIFF(HOUR, olusturma_tarihi, cozulme_tarihi)) AS avg_saat
    FROM bildirimler WHERE durum='cozuldu' AND cozulme_tarihi IS NOT NULL
")->fetch_assoc()['avg_saat'];
$ortCoz = round($ortalama ?? 0, 1);

// Son 30 günlük bildirim trendi
$trend = $baglanti->query("
    SELECT DATE(olusturma_tarihi) AS gun, COUNT(*) AS adet
    FROM bildirimler
    WHERE olusturma_tarihi >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(olusturma_tarihi) ORDER BY gun ASC
");
$trendData = ['labels'=>[], 'data'=>[]];
while ($r = $trend->fetch_assoc()) {
    $trendData['labels'][] = date('d.m', strtotime($r['gun']));
    $trendData['data'][] = (int)$r['adet'];
}

// Durum dağılımı
$durumDagilim = $baglanti->query("SELECT durum, COUNT(*) AS adet FROM bildirimler GROUP BY durum ORDER BY adet DESC");
$durumData = ['labels'=>[], 'data'=>[], 'colors'=>[]];
$durumRenkler = ['beklemede'=>'#f59e0b','incelemede'=>'#06b6d4','atandi'=>'#3b82f6','devam_ediyor'=>'#8b5cf6','cozuldu'=>'#10b981','reddedildi'=>'#ef4444'];
$durumEtiketler = ['beklemede'=>'Beklemede','incelemede'=>'İncelemede','atandi'=>'Atandı','devam_ediyor'=>'Devam Ediyor','cozuldu'=>'Çözüldü','reddedildi'=>'Reddedildi'];
while ($r = $durumDagilim->fetch_assoc()) {
    $durumData['labels'][] = $durumEtiketler[$r['durum']] ?? $r['durum'];
    $durumData['data'][] = (int)$r['adet'];
    $durumData['colors'][] = $durumRenkler[$r['durum']] ?? '#6b7280';
}

// Kategori Top 10
$katTop = $baglanti->query("
    SELECT k.kategori_adi, COUNT(b.id) AS adet
    FROM bildirimler b LEFT JOIN kategoriler k ON b.kategori_id=k.id
    GROUP BY k.id ORDER BY adet DESC LIMIT 10
");
$katData = ['labels'=>[],'data'=>[]];
while ($r = $katTop->fetch_assoc()) {
    $katData['labels'][] = $r['kategori_adi'] ?? 'Tanımsız';
    $katData['data'][] = (int)$r['adet'];
}

// Aciliyet dağılımı
$acilDagilim = $baglanti->query("SELECT aciliyet, COUNT(*) AS adet FROM bildirimler GROUP BY aciliyet");
$acilData = ['dusuk'=>0,'orta'=>0,'yuksek'=>0,'acil'=>0];
while ($r = $acilDagilim->fetch_assoc()) $acilData[$r['aciliyet']] = (int)$r['adet'];

include 'inc/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">İstatistikler & Raporlar</h4>
</div>

<!-- Özet -->
<div class="row g-3 mb-4">
    <?php
    $ozet = [
        ['Toplam Bildirim', $toplam, '#3b82f6'],
        ['Çözüm Oranı', $cozumOrani.'%', '#10b981'],
        ['Ort. Çözüm Süresi', $ortCoz.' saat', '#f59e0b'],
        ['Çözülen', $cozuldu, '#10b981'],
    ];
    foreach ($ozet as [$lbl, $val, $renk]): ?>
    <div class="col-6 col-md-3">
        <div class="card text-center p-3">
            <div style="font-size:1.8rem;font-weight:800;color:<?= $renk ?>;"><?= $val ?></div>
            <div class="text-muted small"><?= $lbl ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <!-- Trend Grafiği -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-chart-line text-primary me-2"></i>Son 30 Günlük Bildirim Trendi</h6></div>
            <div class="card-body"><canvas id="trendChart" height="100"></canvas></div>
        </div>
        <!-- Kategori Grafiği -->
        <div class="card">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-chart-bar text-primary me-2"></i>En Çok Bildirilen Kategoriler</h6></div>
            <div class="card-body"><canvas id="katChart" height="120"></canvas></div>
        </div>
    </div>
    <!-- Pasta Grafikler -->
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-chart-pie text-primary me-2"></i>Durum Dağılımı</h6></div>
            <div class="card-body"><canvas id="durumChart" height="200"></canvas></div>
        </div>
        <div class="card">
            <div class="card-header"><h6 class="mb-0 fw-bold"><i class="fas fa-exclamation-triangle text-warning me-2"></i>Aciliyet Dağılımı</h6></div>
            <div class="card-body">
                <?php
                $acilLbl = ['dusuk'=>'Düşük','orta'=>'Orta','yuksek'=>'Yüksek','acil'=>'ACİL'];
                $acilRenk = ['dusuk'=>'#10b981','orta'=>'#f59e0b','yuksek'=>'#ef4444','acil'=>'#1f2937'];
                $toplAmAcil = array_sum($acilData);
                foreach ($acilData as $key => $say):
                    $pct2 = $toplAmAcil > 0 ? round(($say/$toplAmAcil)*100,1) : 0;
                ?>
                <div class="mb-2">
                    <div class="d-flex justify-content-between small mb-1">
                        <span style="color:<?= $acilRenk[$key] ?>;font-weight:600;"><?= $acilLbl[$key] ?></span>
                        <span><?= $say ?> (%<?= $pct2 ?>)</span>
                    </div>
                    <div class="progress" style="height:6px;border-radius:3px;">
                        <div class="progress-bar" style="width:<?= $pct2 ?>%;background:<?= $acilRenk[$key] ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php
$ekstra_js = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>';
$ekstra_js .= '<script>
const trendLabels  = ' . json_encode($trendData['labels']) . ';
const trendData    = ' . json_encode($trendData['data']) . ';
const durumLabels  = ' . json_encode($durumData['labels']) . ';
const durumDataAr  = ' . json_encode($durumData['data']) . ';
const durumColors  = ' . json_encode($durumData['colors']) . ';
const katLabels    = ' . json_encode($katData['labels']) . ';
const katDataAr    = ' . json_encode($katData['data']) . ';

new Chart(document.getElementById("trendChart"), {
    type:"line",
    data:{ labels:trendLabels, datasets:[{ label:"Bildirim Sayısı", data:trendData,
        borderColor:"#3b82f6", backgroundColor:"rgba(59,130,246,.1)", tension:.4, fill:true, pointRadius:4 }]},
    options:{ plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, ticks:{stepSize:1}}}}
});
new Chart(document.getElementById("durumChart"), {
    type:"doughnut",
    data:{ labels:durumLabels, datasets:[{data:durumDataAr, backgroundColor:durumColors, borderWidth:2}]},
    options:{ plugins:{legend:{position:"bottom",labels:{boxWidth:12,font:{size:11}}}}, cutout:"60%" }
});
new Chart(document.getElementById("katChart"), {
    type:"bar",
    data:{ labels:katLabels, datasets:[{label:"Adet", data:katDataAr,
        backgroundColor:"rgba(59,130,246,.7)", borderColor:"#3b82f6", borderWidth:1, borderRadius:4}]},
    options:{ indexAxis:"y", plugins:{legend:{display:false}}, scales:{x:{beginAtZero:true}} }
});
</script>';
include 'inc/footer.php'; ?>
