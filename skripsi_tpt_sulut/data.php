<?php
require __DIR__ . '/config.php';
$pdo = db();

$kabList = $pdo->query('SELECT id, nama FROM kabupaten_kota ORDER BY id')->fetchAll();
$ids     = array_map('intval', array_column($kabList, 'id'));
$kabId   = (int) ($_GET['kab'] ?? 0);
if (!in_array($kabId, $ids, true)) { $kabId = $ids[0]; }
$namaKab = '';
foreach ($kabList as $k) { if ((int) $k['id'] === $kabId) { $namaKab = $k['nama']; } }

$st = $pdo->prepare('SELECT tahun, tpt, tpak, penduduk_ribu, rls, ipm, pdrb, miskin, ump, covid FROM data_historis WHERE kab_id = ? ORDER BY tahun');
$st->execute([$kabId]);
$rows = $st->fetchAll();
$rata = $pdo->query('SELECT tahun, AVG(tpt) AS rata FROM data_historis GROUP BY tahun ORDER BY tahun')->fetchAll(PDO::FETCH_KEY_PAIR);
$rank = $pdo->query('SELECT k.nama, AVG(h.tpt) AS rata, MIN(h.tpt) AS minimum, MAX(h.tpt) AS maksimum
                     FROM data_historis h JOIN kabupaten_kota k ON k.id = h.kab_id
                     GROUP BY k.id, k.nama ORDER BY rata DESC')->fetchAll();

$labels = array_column($rows, 'tahun');
$tptKab = array_column($rows, 'tpt');
$tptRata = [];
foreach ($labels as $th) { $tptRata[] = $rata[$th] ?? null; }

$judul_halaman = 'Data Historis';
$menu_aktif = 'data';
include __DIR__ . '/partials/header.php';
?>
<h1>Data Historis</h1>
<p class="lead">Data panel 15 kabupaten/kota, 2017–2025 (Sakernas Agustus untuk TPT dan TPAK).</p>

<form class="filter" method="get">
    <label>Kabupaten/Kota
        <select name="kab" onchange="this.form.submit()">
            <?php foreach ($kabList as $k): ?>
                <option value="<?= (int) $k['id'] ?>"<?= (int) $k['id'] === $kabId ? ' selected' : '' ?>><?= e($k['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Tampilkan</button>
</form>

<h2>TPT <?= e($namaKab) ?></h2>
<div class="card">
    <div class="chart-box"><canvas id="grafikTpt" role="img" aria-label="Grafik garis TPT <?= e($namaKab) ?> dibandingkan rata-rata 15 kabupaten/kota, 2017 sampai 2025"></canvas></div>
</div>

<h2>Seluruh variabel</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Tahun</th><th>TPT (%)</th><th>TPAK (%)</th><th>Penduduk (ribu jiwa)</th><th>RLS (tahun)</th><th>IPM</th><th>Laju PDRB (%)</th><th>Penduduk miskin (%)</th><th>UMP (Rp)</th><th>Pandemi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['tahun']) ?></td>
                <td><?= fmt($r['tpt']) ?></td><td><?= fmt($r['tpak']) ?></td><td><?= fmt($r['penduduk_ribu']) ?></td>
                <td><?= fmt($r['rls']) ?></td><td><?= fmt($r['ipm']) ?></td><td><?= fmt($r['pdrb']) ?></td>
                <td><?= fmt($r['miskin']) ?></td><td><?= fmt($r['ump'], 0) ?></td><td><?= (int) $r['covid'] === 1 ? 'Ya' : 'Tidak' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="kecil">Catatan: jumlah penduduk dan IPM memiliki seri yang terputus pada 2020 (perubahan sumber dan metode), sehingga lompatan pada 2019 ke 2020 bukan perubahan riil. Lihat halaman Metode &amp; Catatan.</p>

<h2>Peringkat rata-rata TPT 2017–2025</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Kabupaten/Kota</th><th>Rata-rata (%)</th><th>Minimum (%)</th><th>Maksimum (%)</th></tr></thead>
        <tbody>
        <?php foreach ($rank as $r): ?>
            <tr><td><?= e($r['nama']) ?></td><td><?= fmt($r['rata']) ?></td><td><?= fmt($r['minimum']) ?></td><td><?= fmt($r['maksimum']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var el = document.getElementById('grafikTpt');
    if (typeof Chart === 'undefined') { el.parentNode.innerHTML = '<p class="kecil">Grafik tidak dapat dimuat (butuh koneksi internet untuk Chart.js).</p>'; return; }
    new Chart(el, {
        type: 'line',
        data: {
            labels: <?= js($labels) ?>,
            datasets: [
                { label: <?= js($namaKab) ?>, data: <?= js($tptKab) ?>, borderColor: '#1f5fa8', backgroundColor: '#1f5fa8', tension: 0.2 },
                { label: 'Rata-rata 15 kabupaten/kota', data: <?= js($tptRata) ?>, borderColor: '#7f7f7f', backgroundColor: '#7f7f7f', borderDash: [6, 4], tension: 0.2 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { title: { display: true, text: 'TPT (%)' } } } }
    });
})();
</script>
<?php include __DIR__ . '/partials/footer.php'; ?>
