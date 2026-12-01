# Aplikasi Web Skripsi: Prediksi TPT Kabupaten/Kota Sulawesi Utara (CNN vs LSTM)

Aplikasi sederhana (PHP + MySQL) yang menampilkan data historis, hasil prediksi, dan perbandingan kinerja model dari eksperimen skripsi. Aplikasi **tidak melatih model**; hasil eksperimen sudah tersimpan di database.

## Cara memasang (XAMPP, Windows)
1. Pasang XAMPP (PHP 8.0 atau lebih baru), lalu buka XAMPP Control Panel dan **Start** untuk **Apache** dan **MySQL**.
2. Salin folder `skripsi_tpt_sulut` ke `C:\xampp\htdocs\`.
3. Buka `http://localhost/phpmyadmin`, klik tab **Import**, pilih file `database.sql` dari folder proyek, lalu klik **Import**. Ini membuat database `skripsi_tpt` beserta seluruh isinya.
4. Buka `http://localhost/skripsi_tpt_sulut/` di browser.

Jika MySQL Anda memakai kata sandi atau port berbeda, ubah `config.php` (DB_USER, DB_PASS, DB_HOST).

## Catatan
- Grafik memakai Chart.js dari CDN, jadi perlu koneksi internet saat membuka halaman. Tabel tetap tampil tanpa internet.
- Struktur folder: `index.php` (beranda), `data.php` (data historis), `prediksi.php` (hasil prediksi), `evaluasi.php` (perbandingan model), `tentang.php` (metode dan catatan), `config.php` (koneksi dan fungsi bantu), `partials/` dan `assets/`.
- Untuk memperbarui hasil setelah eksperimen diulang, buat ulang `database.sql` dari file CSV hasil eksperimen (`prediksi_detail.csv`, `hasil_per_fold.csv`, `hasil_metrik.csv`) lalu impor kembali.
