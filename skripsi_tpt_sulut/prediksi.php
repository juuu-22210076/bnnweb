<?php
require __DIR__ . '/config.php';
$pdo = db();

$kabList = $pdo->query('SELECT id, nama FROM kabupaten_kota ORDER BY id')->fetchAll();
$ids     = array_map('intval', array_column($kabList, 'id'));
$kabId   = (int) ($_GET['kab'] ?? 0);
if (!in_array($kabId, $ids, true)) { $kabId = $ids[0]; }
$namaKab = '';
foreach ($kabList as $k) { if ((int) $k['id'] === $kabId) { $namaKab = $k['nama']; } }

$mm = (string) ($_GET['model'] ?? 'LSTM|Univariat');
if (!isset(MODEL_LABEL[$mm])) { $mm = 'LSTM|Univariat'; }
[$model, $skenario] = explode('|', $mm);
$labelModel = MODEL_LABEL[$mm];

$st = $pdo->prepare("SELECT p.tahun, p.aktual, p.prediksi AS pred_model, n.prediksi AS pred_naif
                     FROM hasil_prediksi p
                     JOIN hasil_prediksi n ON n.kab_id = p.kab_id AND n.tahun = p.tahun AND n.model = 'Naif' AND n.skenario = 'Univariat'
                     WHERE p.kab_id = ? AND p.model = ? AND p.skenario = ?
                     ORDER BY p.tahun");
$st->execute([$kabId, $model, $skenario]);
$rows = $st->fetchAll();

$sumM = 0.0; $sumN = 0.0;
foreach ($rows as $r) {
    $sumM += abs((float) $r['pred_model'] - (float) $r['aktual']);
    $sumN += abs((float) $r['pred_naif'] - (float) $r['aktual']);
}
$n = count($rows);
$maeM = $n ? $sumM / $n : null;
$maeN = $n ? $sumN / $n : null;

$sulit = $pdo->prepare('SELECT k.nama, AVG(ABS(p.prediksi - p.aktual)) AS mae
                        FROM hasil_prediksi p JOIN kabupaten_kota k ON k.id = p.kab_id
                        WHERE p.model = ? AND p.skenario = ?
                        GROUP BY k.id, k.nama ORDER BY mae DESC LIMIT 5');
$sulit->execute([$model, $skenario]);
$sulit = $sulit->fetchAll();

$judul_halaman = 'Hasil Prediksi';
$menu_aktif = 'prediksi';
include __DIR__ . '/partials/header.php';
?>
<h1>Hasil Prediksi</h1>
<p class="lead">Nilai TPT aktual dan hasil prediksi pada tahun uji 2023–2025. Aplikasi ini tidak melatih model; prediksi diambil dari hasil eksperimen yang sudah tersimpan.</p>

<form class="filter" method="get">
    <label>Kabupaten/Kota
        <select name="kab">
            <?php foreach ($kabList as $k): ?>
                <option value="<?= (int) $k['id'] ?>"<?= (int) $k['id'] === $kabId ? ' selected' : '' ?>><?= e($k['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Model
        <select name="model">
            <?php foreach (MODEL_LABEL as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $key === $mm ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Tampilkan</button>
</form>

<h2><?= e($namaKab) ?> – <?= e($labelModel) ?></h2>
<div class="card">
    <div class="chart-box"><canvas id="grafikPred" role="img" aria-label="Grafik TPT aktual dibandingkan prediksi model terpilih dan model naif untuk <?= e($namaKab) ?>, tahun 2023 sampai 2025"></canvas></div>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Tahun</th><th>Aktual (%)</th><th>Prediksi model (%)</th><th>Galat model</th><th>Prediksi naif (%)</th><th>Galat naif</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
            $gm = (float) $r['pred_model'] - (float) $r['aktual'];
            $gn = (float) $r['pred_naif'] - (float) $r['aktual']; ?>
            <tr>
                <td><?= e($r['tahun']) ?></td><td><?= fmt($r['aktual']) ?></td>
                <td><?= fmt($r['pred_model']) ?></td><td class="<?= $gm > 0 ? 'pos' : 'neg' ?>"><?= fmt($gm) ?></td>
                <td><?= fmt($r['pred_naif']) ?></td><td class="<?= $gn > 0 ? 'pos' : 'neg' ?>"><?= fmt($gn) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="kecil">Galat = prediksi − aktual (poin persen). Untuk CNN dan LSTM, prediksi adalah rata-rata dari 10 kali pelatihan.
<?php if ($maeM !== null): ?>MAE wilayah ini: <?= e($labelModel) ?> <?= fmt($maeM, 3) ?>, naif <?= fmt($maeN, 3) ?>.<?php endif; ?></p>

<h2>Lima kabupaten/kota dengan error terbesar (<?= e($labelModel) ?>)</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Kabupaten/Kota</th><th>MAE (poin persen)</th></tr></thead>
        <tbody>
        <?php foreach ($sulit as $r): ?>
            <tr><td><?= e($r['nama']) ?></td><td><?= fmt($r['mae'], 3) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var el = document.getElementById('grafikPred');
    if (typeof Chart === 'undefined') { el.parentNode.innerHTML = '<p class="kecil">Grafik tidak dapat dimuat (butuh koneksi internet untuk Chart.js).</p>'; return; }
    var rows = <?= js($rows) ?>;
    var datasets = [
        { label: 'Aktual', data: rows.map(function (r) { return r.aktual; }), borderColor: '#1d2430', backgroundColor: '#1d2430', tension: 0.2 },
        { label: <?= js($labelModel) ?>, data: rows.map(function (r) { return r.pred_model; }), borderColor: '#1f5fa8', backgroundColor: '#1f5fa8', tension: 0.2 }
    ];
    <?php if ($mm !== 'Naif|Univariat'): ?>
    datasets.push({ label: 'Naif (persistence)', data: rows.map(function (r) { return r.pred_naif; }), borderColor: '#7f7f7f', backgroundColor: '#7f7f7f', borderDash: [6, 4], tension: 0.2 });
    <?php endif; ?>
    new Chart(el, {
        type: 'line',
        data: { labels: rows.map(function (r) { return r.tahun; }), datasets: datasets },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { title: { display: true, text: 'TPT (%)' } } } }
    });
})();
</script>
<?php include __DIR__ . '/partials/footer.php'; ?>
