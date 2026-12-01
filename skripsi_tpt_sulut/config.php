<?php
// Konfigurasi koneksi database (pengaturan bawaan XAMPP).
const DB_HOST = 'localhost';
const DB_NAME = 'skripsi_tpt';
const DB_USER = 'root';
const DB_PASS = '';

// Label model. Kunci = "model|skenario" sesuai isi tabel evaluasi_gabungan dan hasil_prediksi.
const MODEL_LABEL = [
    'Naif|Univariat'            => 'Naif (persistence)',
    'Regresi linear|Univariat'  => 'Regresi linear – univariat',
    'Regresi linear|Multivariat'=> 'Regresi linear – multivariat',
    'LSTM|Univariat'            => 'LSTM – univariat',
    'LSTM|Multivariat'          => 'LSTM – multivariat',
    'CNN|Univariat'             => 'CNN – univariat',
    'CNN|Multivariat'           => 'CNN – multivariat',
];

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $ex) {
            http_response_code(500);
            exit('Koneksi database gagal. Pastikan MySQL di XAMPP aktif dan database "skripsi_tpt" sudah diimpor (lihat README.md).');
        }
    }
    return $pdo;
}

// Escape keluaran HTML.
function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

// Format angka gaya Indonesia: koma desimal, titik ribuan.
function fmt($n, int $d = 2): string
{
    return $n === null ? '-' : number_format((float) $n, $d, ',', '.');
}

// "rata-rata ± simpangan baku"; simpangan baku kosong untuk model deterministik.
function pm($mean, $sd, int $d = 3): string
{
    return $sd === null ? fmt($mean, $d) : fmt($mean, $d) . ' ± ' . fmt($sd, $d);
}

// Data untuk dipakai di JavaScript dengan aman.
function js($data): string
{
    return json_encode($data, JSON_NUMERIC_CHECK | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}
