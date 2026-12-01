<?php
require __DIR__ . '/config.php';
$judul_halaman = 'Metode & Catatan';
$menu_aktif = 'tentang';
include __DIR__ . '/partials/header.php';
?>
<h1>Metode dan Catatan</h1>
<p class="lead">Ringkasan rancangan penelitian, catatan kualitas data, dan keterbatasan yang perlu diketahui saat membaca hasil.</p>

<h2>Rancangan penelitian</h2>
<div class="card">
    <ul class="rapat">
        <li><strong>Data:</strong> data panel 15 kabupaten/kota Sulawesi Utara, 2017–2025 (135 baris), dari BPS. Target: TPT (persen). Prediktor: TPAK, jumlah penduduk, rata-rata lama sekolah, IPM, laju pertumbuhan PDRB, persentase penduduk miskin, UMP, dan dummy pandemi (2020–2021).</li>
        <li><strong>Model global:</strong> seluruh kabupaten/kota dilatih bersama dalam satu model.</li>
        <li><strong>Jendela:</strong> 3 tahun masukan untuk memprediksi TPT tahun berikutnya, sehingga 6 sampel per kabupaten/kota (90 sampel).</li>
        <li><strong>Validasi <em>rolling-origin</em>:</strong> tahun uji 2023, 2024, 2025 dengan urutan waktu dijaga. Sampel latih hanya 30, 45, dan 60.</li>
        <li><strong>Skenario:</strong> univariat (hanya TPT) dan multivariat (sembilan variabel).</li>
        <li><strong>Model:</strong> 1D-CNN (1 lapisan Conv1D, 8 filter, kernel 2) dan LSTM (8 unit), keduanya dengan dropout 0,2, regularisasi L2 0,001, Adam (laju belajar 0,005), <em>early stopping</em>. Konfigurasi ditetapkan di awal dan tidak disetel setelah hasil diketahui. Setiap model dilatih 10 kali dengan <em>seed</em> berbeda.</li>
        <li><strong>Model pembanding:</strong> naif (TPT tahun depan = TPT tahun terakhir) dan regresi linear berganda.</li>
        <li><strong>Metrik:</strong> MAE, RMSE, dan MAPE pada nilai TPT asli.</li>
    </ul>
</div>

<h2>Catatan kualitas data</h2>
<div class="card">
    <ul class="rapat">
        <li>Jumlah penduduk memiliki seri yang terputus pada 2020 (proyeksi berbasis SP2010 menjadi SP2020), sehingga ada lompatan yang bukan perubahan riil. Satuan: ribu jiwa.</li>
        <li>IPM memakai metode berbeda mulai 2020 (angka harapan hidup hasil Long Form SP2020), sehingga ada lompatan 2019 ke 2020.</li>
        <li>TPT Agustus 2024 untuk Kepulauan Sangihe, Kepulauan Talaud, Kepulauan Siau Tagulandang Biaro, dan Bolaang Mongondow Timur bertanda RSE 25–50 persen oleh BPS, sehingga kurang presisi.</li>
        <li>TPT Kepulauan Siau Tagulandang Biaro dan Minahasa Tenggara bernilai sama pada 2020 (3,31) dan 2021 (3,39); angka dipakai sesuai publikasi BPS.</li>
        <li>Laju PDRB 2024 berstatus angka sementara dan 2025 angka sangat sementara.</li>
        <li>UMP dan dummy pandemi sama untuk seluruh kabupaten/kota pada tahun yang sama; RLS dan IPM berkorelasi sangat tinggi (r = 0,90).</li>
    </ul>
</div>

<h2>Keterbatasan</h2>
<div class="catatan">
    <ul class="rapat">
        <li>Data kecil (135 baris, 45 titik uji dari tiga tahun). Kesimpulan berlaku terbatas pada periode dan data ini.</li>
        <li>Hanya satu konfigurasi CNN dan LSTM yang dicoba, tanpa penyetelan <em>hyperparameter</em>; hasil dapat berubah dengan konfigurasi lain.</li>
        <li>Data latih fold pertama seluruhnya berasal dari tahun pandemi; error yang besar pada tahun uji awal diduga berkaitan dengan hal ini, tetapi dugaan tersebut belum diuji secara terpisah.</li>
        <li>Perbedaan antar model dinilai dari selisih terhadap simpangan baku antar <em>seed</em>, bukan dengan uji signifikansi statistik.</li>
        <li>Pada data ini CNN dan LSTM belum mengungguli model naif, sehingga hasil prediksinya tidak layak menjadi satu-satunya dasar perencanaan atau kebijakan.</li>
    </ul>
</div>

<h2>Cara membaca</h2>
<div class="card">
    <ul class="rapat">
        <li><strong>MAE:</strong> rata-rata selisih mutlak prediksi dan aktual, dalam poin persen TPT.</li>
        <li><strong>RMSE:</strong> seperti MAE tetapi lebih menghukum selisih yang besar.</li>
        <li><strong>MAPE:</strong> rata-rata selisih dalam persen dari nilai aktual.</li>
        <li><strong>Galat bertanda:</strong> prediksi dikurangi aktual; positif berarti prediksi terlalu tinggi.</li>
    </ul>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
