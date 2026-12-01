<?php
// Variabel yang diisi halaman sebelum include: $judul_halaman, $menu_aktif
$judul_halaman = $judul_halaman ?? 'Beranda';
$menu_aktif    = $menu_aktif ?? 'index';
$menu = [
    'index'    => 'Beranda',
    'data'     => 'Data Historis',
    'prediksi' => 'Hasil Prediksi',
    'evaluasi' => 'Perbandingan Model',
    'tentang'  => 'Metode & Catatan',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul_halaman) ?> | Prediksi TPT Sulawesi Utara</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="wrap topbar-in">
        <a class="brand" href="index.php">Prediksi TPT Sulawesi Utara</a>
        <nav aria-label="Menu utama">
            <?php foreach ($menu as $file => $label): ?>
                <a href="<?= e($file) ?>.php"<?= $file === $menu_aktif ? ' class="aktif" aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<main class="wrap">
