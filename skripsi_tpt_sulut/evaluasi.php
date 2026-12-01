<?php
require __DIR__ . '/config.php';
$pdo = db();

$gab    = $pdo->query('SELECT urutan, model, skenario, mae_mean, mae_sd, rmse_mean, rmse_sd, mape_mean, mape_sd FROM evaluasi_gabungan ORDER BY urutan')->fetchAll();
$minMae = $gab ? min(array_map(fn($r) => (float) $r['mae_mean'], $gab)) : null;

$fold = $pdo->query('SELECT f.model, f.skenario, f.tahun_uji, f.mae_mean, f.mae_sd
                     FROM evaluasi_per_fold f JOIN evaluasi_gabungan g ON g.model = f.model AND g.skenario = f.skenario
                     ORDER BY g.urutan, f.tahun_uji')->fetchAll();
$perFold = [];
$tahunUji = [];
foreach ($fold as $r) {
    $perFold[$r['model'] . '|' . $r['skenario']][(int) $r['tahun_uji']] = $r;
    $tahunUji[(int) $r['tahun_uji']] = true;
}
ksort($tahunUji);
$tahunUji = array_keys($tahunUji);

$galatRows = $pdo->query('SELECT g.urutan, p.model, p.skenario, p.tahun, AVG(p.prediksi - p.aktual) AS galat
                          FROM hasil_prediksi p JOIN evaluasi_gabungan g ON g.model = p.model AND g.skenario = p.skenario
                          GROUP BY g.urutan, p.model, p.skenario, p.tahun ORDER BY g.urutan, p.tahun')->fetchAll();
$galat = [];
foreach ($galatRows as $r) { $galat[$r['model'] . '|' . $r['skenario']][(int) $r['tahun']] = (float) $r['galat']; }

// Pengaruh variabel sosial ekonomi: MAE univariat vs multivariat per model.
$maeSkenario = [];
foreach ($gab as $r) { $maeSkenario[$r['model']][$r['skenario']] = (float) $r['mae_mean']; }

$warna = ['Naif' => '#7f7f7f', 'Regresi linear' => '#7f7f7f', 'LSTM' => '#1f5fa8', 'CNN' => '#d9731a'];
$chartLabels = []; $chartData = []; $chartColors = [];
foreach ($gab as $r) {
    $chartLabels[] = MODEL_LABEL[$r['model'] . '|' . $r['skenario']] ?? ($r['model'] . ' – ' . $r['skenario']);
    $chartData[]   = (float) $r['mae_mean'];
    $chartColors[] = $warna[$r['model']] ?? '#7f7f7f';
}

$judul_halaman = 'Perbandingan Model';
$menu_aktif = 'evaluasi';
include __DIR__ . '/partials/header.php';
?>
<h1>Perbandingan Model</h1>
<p class="lead">Kinerja pada gabungan 45 titik uji (15 kabupaten/kota × tahun uji 2023, 2024, 2025). Makin kecil error, makin baik.</p>

<h2>Kinerja gabungan</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Model</th><th>MAE</th><th>RMSE</th><th>MAPE (%)</th></tr></thead>
        <tbody>
        <?php foreach ($gab as $r): ?>
            <tr<?= $minMae !== null && abs((float) $r['mae_mean'] - $minMae) < 1e-9 ? ' class="terbaik"' : '' ?>>
                <td><?= e(MODEL_LABEL[$r['model'] . '|' . $r['skenario']] ?? ($r['model'] . ' – ' . $r['skenario'])) ?></td>
                <td><?= e(pm($r['mae_mean'], $r['mae_sd'])) ?></td>
                <td><?= e(pm($r['rmse_mean'], $r['rmse_sd'])) ?></td>
                <td><?= e(pm($r['mape_mean'], $r['mape_sd'], 2)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="kecil">CNN dan LSTM: rata-rata ± simpangan baku dari 10 kali pelatihan dengan <em>seed</em> berbeda. Naif dan regresi linear deterministik sehingga tidak memiliki simpangan baku. Baris hijau = MAE terendah.</p>

<div class="card">
    <div class="chart-box"><canvas id="grafikMae" role="img" aria-label="Diagram batang MAE tujuh model; model naif paling rendah"></canvas></div>
</div>

<h2>MAE per tahun uji</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Model</th><?php foreach ($tahunUji as $th): ?><th>Uji <?= e($th) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach (MODEL_LABEL as $key => $label): if (!isset($perFold[$key])) { continue; } ?>
            <tr><td><?= e($label) ?></td>
            <?php foreach ($tahunUji as $th): $r = $perFold[$key][$th] ?? null; ?>
                <td><?= $r ? e(pm($r['mae_mean'], $r['mae_sd'])) : '-' ?></td>
            <?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="kecil">Tidak ada satu model pembanding yang terbaik pada semua tahun uji. Error CNN dan LSTM menurun pada fold yang lebih akhir (data latih lebih banyak), tetapi hanya ada tiga fold dan tiap fold memiliki tahun uji berbeda, sehingga sebabnya belum dapat dipastikan.</p>

<h2>Pengaruh variabel sosial ekonomi (univariat vs multivariat)</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Model</th><th>MAE univariat</th><th>MAE multivariat</th><th>Selisih</th></tr></thead>
        <tbody>
        <?php foreach ($maeSkenario as $m => $s): if (!isset($s['Univariat'], $s['Multivariat'])) { continue; } $d = $s['Multivariat'] - $s['Univariat']; ?>
            <tr><td><?= e($m) ?></td><td><?= fmt($s['Univariat'], 3) ?></td><td><?= fmt($s['Multivariat'], 3) ?></td><td class="<?= $d > 0 ? 'pos' : 'neg' ?>"><?= fmt($d, 3) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="kecil">Selisih positif berarti penambahan variabel justru menaikkan error. Ini tidak membuktikan variabel sosial ekonomi tidak berguna, hanya bahwa pada rancangan dan data ini variabel tersebut tidak memperbaiki prediksi.</p>

<h2>Rata-rata galat bertanda per tahun uji</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Model</th><?php foreach ($tahunUji as $th): ?><th><?= e($th) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach (MODEL_LABEL as $key => $label): if (!isset($galat[$key])) { continue; } ?>
            <tr><td><?= e($label) ?></td>
            <?php foreach ($tahunUji as $th): $v = $galat[$key][$th] ?? null; ?>
                <td class="<?= $v !== null && $v > 0 ? 'pos' : 'neg' ?>"><?= $v === null ? '-' : fmt($v, 2) ?></td>
            <?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="kecil">Galat = prediksi − aktual (poin persen). Nilai positif = prediksi terlalu tinggi. Dihitung dari rata-rata prediksi 10 <em>seed</em>.</p>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var el = document.getElementById('grafikMae');
    if (typeof Chart === 'undefined') { el.parentNode.innerHTML = '<p class="kecil">Grafik tidak dapat dimuat (butuh koneksi internet untuk Chart.js).</p>'; return; }
    new Chart(el, {
        type: 'bar',
        data: { labels: <?= js($chartLabels) ?>, datasets: [{ label: 'MAE (poin persen)', data: <?= js($chartData) ?>, backgroundColor: <?= js($chartColors) ?> }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, title: { display: true, text: 'MAE (poin persen)' } } } }
    });
})();
</script>
<?php include __DIR__ . '/partials/footer.php'; ?>
