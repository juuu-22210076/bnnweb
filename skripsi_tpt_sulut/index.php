<?php
require __DIR__ . '/config.php';
$pdo = db();

$jmlKab    = (int) $pdo->query('SELECT COUNT(*) FROM kabupaten_kota')->fetchColumn();
$jmlBaris  = (int) $pdo->query('SELECT COUNT(*) FROM data_historis')->fetchColumn();
$jmlUji    = (int) $pdo->query("SELECT COUNT(*) FROM hasil_prediksi WHERE model = 'Naif'")->fetchColumn();
$terbaik   = $pdo->query('SELECT model, skenario, mae_mean FROM evaluasi_gabungan ORDER BY mae_mean ASC LIMIT 1')->fetch();
$terbaikDl = $pdo->query("SELECT model, skenario, mae_mean, mae_sd FROM evaluasi_gabungan WHERE model IN ('CNN','LSTM') ORDER BY mae_mean ASC LIMIT 1")->fetch();
$naif      = $pdo->query("SELECT mae_mean, rmse_mean, mape_mean FROM evaluasi_gabungan WHERE model = 'Naif' AND skenario = 'Univariat'")->fetch();
$sdUni     = $pdo->query("SELECT model, mae_sd FROM evaluasi_gabungan WHERE skenario = 'Univariat' AND model IN ('CNN','LSTM')")->fetchAll(PDO::FETCH_KEY_PAIR);
$rataTahun = $pdo->query('SELECT tahun, AVG(tpt) AS rata FROM data_historis GROUP BY tahun ORDER BY tahun')->fetchAll();
$galat     = $pdo->query("SELECT tahun, AVG(prediksi - aktual) AS galat FROM hasil_prediksi WHERE model = 'LSTM' AND skenario = 'Univariat' GROUP BY tahun ORDER BY tahun")->fetchAll();

$rasio = ($naif && $terbaikDl && (float) $naif['mae_mean'] > 0) ? (float) $terbaikDl['mae_mean'] / (float) $naif['mae_mean'] : null;
$lab = fn(array $r) => MODEL_LABEL[$r['model'] . '|' . $r['skenario']] ?? ($r['model'] . ' – ' . $r['skenario']);

$judul_halaman = 'Beranda';
$menu_aktif = 'index';
include __DIR__ . '/partials/header.php';
?>
<h1>Prediksi Tingkat Pengangguran Terbuka (TPT) Kabupaten/Kota di Sulawesi Utara</h1>
<p class="lead">Perbandingan CNN dan LSTM dengan model pembanding sederhana, berdasarkan data panel BPS 2017–2025.</p>

<div class="grid">
    <div class="card stat"><div class="angka"><?= fmt($jmlKab, 0) ?></div><div class="ket">kabupaten/kota</div></div>
    <div class="card stat"><div class="angka"><?= fmt($jmlBaris, 0) ?></div><div class="ket">baris data panel (15 × 9 tahun)</div></div>
    <div class="card stat"><div class="angka"><?= fmt($jmlUji, 0) ?></div><div class="ket">titik uji (tahun uji 2023–2025)</div></div>
    <?php if ($terbaik): ?>
    <div class="card stat"><div class="angka"><?= e($lab($terbaik)) ?></div><div class="ket">error terendah (MAE <?= fmt($terbaik['mae_mean'], 3) ?>)</div></div>
    <?php endif; ?>
</div>

<h2>Temuan utama</h2>
<div class="card">
    <ul class="rapat">
        <?php if ($terbaik && $terbaikDl && $naif): ?>
        <li><strong>Model sederhana belum terkalahkan.</strong>
            Model terbaik adalah <?= e($lab($terbaik)) ?> (MAE <?= fmt($naif['mae_mean'], 3) ?>, RMSE <?= fmt($naif['rmse_mean'], 3) ?>, MAPE <?= fmt($naif['mape_mean'], 2) ?>%).
            Model <em>deep learning</em> terbaik adalah <?= e($lab($terbaikDl)) ?> dengan MAE <?= fmt($terbaikDl['mae_mean'], 3) ?>
            <?php if ($rasio !== null): ?>, sekitar <?= fmt($rasio, 1) ?> kali error model naif<?php endif; ?>.</li>
        <?php endif; ?>
        <?php if (isset($sdUni['LSTM'], $sdUni['CNN'])): ?>
        <li><strong>LSTM lebih stabil daripada CNN.</strong>
            Simpangan baku MAE antar 10 <em>seed</em> (skenario univariat): LSTM <?= fmt($sdUni['LSTM'], 3) ?>, CNN <?= fmt($sdUni['CNN'], 3) ?>.
            Selisih rata-rata akurasinya kecil dibanding variasi CNN, sehingga keunggulan akurasi LSTM belum dapat dipastikan.</li>
        <?php endif; ?>
        <li><strong>Variabel sosial ekonomi tidak membantu</strong> pada rancangan dan data ini: skenario multivariat menghasilkan error lebih besar daripada univariat
            (lihat halaman <a href="evaluasi.php">Perbandingan Model</a>).</li>
        <li><strong>Error terutama berupa kelebihan prediksi pada tahun uji awal</strong> (lihat tabel di bawah),
            kemungkinan karena data latih fold pertama hanya berisi tahun target 2020–2021 saat pandemi.</li>
    </ul>
</div>

<h2>Rata-rata TPT 15 kabupaten/kota per tahun</h2>
<div class="card">
    <div class="chart-box"><canvas id="grafikRata" role="img" aria-label="Grafik garis rata-rata TPT 15 kabupaten/kota Sulawesi Utara tahun 2017 sampai 2025; naik pada 2020 lalu turun kembali"></canvas></div>
    <p class="kecil">TPT naik pada 2020 saat pandemi COVID-19, lalu turun kembali. Sumber: BPS Provinsi Sulawesi Utara, diolah.</p>
</div>

<h2>Rata-rata kelebihan prediksi LSTM univariat</h2>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tahun uji</th><th>Rata-rata galat (prediksi − aktual), poin persen</th></tr></thead>
            <tbody>
            <?php foreach ($galat as $g): ?>
                <tr><td><?= e($g['tahun']) ?></td><td class="<?= (float) $g['galat'] > 0 ? 'pos' : 'neg' ?>"><?= fmt($g['galat'], 2) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="kecil">Nilai positif berarti prediksi lebih tinggi daripada TPT aktual. Dihitung dari rata-rata prediksi 10 <em>seed</em>.</p>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var el = document.getElementById('grafikRata');
    if (typeof Chart === 'undefined') { el.parentNode.innerHTML = '<p class="kecil">Grafik tidak dapat dimuat (butuh koneksi internet untuk Chart.js).</p>'; return; }
    var data = <?= js($rataTahun) ?>;
    new Chart(el, {
        type: 'line',
        data: {
            labels: data.map(function (d) { return d.tahun; }),
            datasets: [{ label: 'Rata-rata TPT (%)', data: data.map(function (d) { return d.rata; }), borderColor: '#1f5fa8', backgroundColor: '#1f5fa8', tension: 0.2 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { title: { display: true, text: 'TPT (%)' } } } }
    });
})();
</script>
<?php include __DIR__ . '/partials/footer.php'; ?>
