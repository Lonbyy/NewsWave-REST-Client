# Panduan Penggunaan NewsWave REST Client

Panduan ini berisi langkah-langkah untuk menyiapkan, menjalankan, dan menggunakan aplikasi **NewsWave REST Client** di komputer lokal menggunakan XAMPP.

---

## 1. Persiapan Sebelum Menjalankan Aplikasi

Pastikan hal-hal berikut sudah tersedia di komputer Anda:

1. **XAMPP** (dengan PHP 8.2 atau lebih baru) sudah terpasang.
2. **Koneksi internet aktif** untuk mengambil berita dari NewsAPI.org.
3. **Browser web** (Chrome, Edge, Firefox, atau lainnya).
4. **Akun NewsAPI.org** untuk mendapatkan API Key pribadi.

---

## 2. Cara Menempatkan Folder Project di XAMPP

1. Salin atau pindahkan folder `NewsWave-REST-Client` ke dalam direktori `htdocs` XAMPP:
   ```text
   C:\xampp\htdocs\project\NewsWave-REST-Client
   ```
2. Pastikan di dalam folder tersebut terdapat file `index.php`, `api.php`, dan `config.example.php`.

---

## 3. Cara Menjalankan Apache melalui XAMPP Control Panel

1. Buka aplikasi **XAMPP Control Panel**.
2. Pada baris **Apache**, klik tombol **Start**.
3. Tunggu hingga status Apache berubah menjadi hijau (**Running**).
4. Pastikan ekstensi PHP **cURL** sudah aktif:
   - Klik tombol **Config** di baris Apache -> pilih **PHP (php.ini)**.
   - Cari baris `;extension=curl` dan hapus tanda titik koma (`;`) di depannya menjadi `extension=curl`.
   - Simpan file `php.ini`, lalu klik **Stop** dan **Start** ulang pada Apache.

---

## 4. Cara Mendapatkan API Key NewsAPI

1. Buka [https://newsapi.org/](https://newsapi.org/) di browser.
2. Klik **Get API Key**.
3. Daftar akun gratis dan selesaikan verifikasi email jika diminta.
4. Setelah masuk ke dashboard NewsAPI, salin **API Key** milik Anda.

---

## 5. Cara Mengatur API Key pada `config.php`

1. Buka folder `C:\xampp\htdocs\project\NewsWave-REST-Client`.
2. Salin file `config.example.php` lalu ubah namanya menjadi `config.php` (lewati langkah ini jika `config.php` sudah ada).
3. Buka `config.php` menggunakan text editor.
4. Ganti teks placeholder dengan API Key NewsAPI Anda:

   ```php
   <?php

   return [
       'api_key' => 'MASUKKAN_API_KEY_NEWSAPI_ANDA',
   ];
   ```

5. Simpan file `config.php`.

---

## 6. Cara Mengakses Aplikasi melalui Browser

1. Pastikan Apache pada XAMPP Control Panel masih berjalan.
2. Buka browser, lalu ketik alamat berikut pada address bar:
   ```text
   http://localhost/project/NewsWave-REST-Client/
   ```
3. Halaman utama akan menampilkan daftar berita utama secara otomatis.

---

## 7. Cara Menggunakan Pencarian Berita

1. Klik kolom pencarian di bagian atas halaman (*"Cari berita, misalnya teknologi..."*).
2. Ketik kata kunci berita yang ingin dicari (maksimal 200 karakter).
3. Tekan tombol **Cari** (atau tekan `Enter`).
4. Daftar berita yang sesuai dengan kata kunci akan ditampilkan.

---

## 8. Cara Menggunakan Filter Kategori

1. Pilih salah satu tombol kategori di bawah kolom pencarian:
   **Semua**, **Teknologi**, **Bisnis**, **Sains**, **Kesehatan**, **Olahraga**, atau **Hiburan**.
2. Daftar berita akan otomatis diperbarui sesuai kategori yang dipilih.
3. Klik **Semua** untuk kembali ke berita utama.

---

## 9. Cara Memperbarui atau Memuat Ulang Berita

1. Klik tombol **↻ Muat ulang** di sebelah kanan judul bagian berita.
2. Tombol akan nonaktif sementara selama proses pengambilan data, lalu daftar berita terbaru akan ditampilkan kembali.

---

## 10. Mengatasi Masalah Umum (Troubleshooting)

- **API Key invalid / tidak valid**
  - Periksa kembali isi `config.php`, pastikan API Key disalin dengan benar tanpa spasi berlebih atau tanda kutip yang hilang.
  - Pastikan status API Key aktif di dashboard NewsAPI.org.

- **Kuota habis / Rate limit tercapai**
  - Akun gratis NewsAPI memiliki batas permintaan harian (100 request per hari). Tunggu hingga kuota direset atau gunakan API Key lain.

- **PHP cURL belum aktif**
  - Buka `C:\xampp\php\php.ini`, pastikan baris `extension=curl` tidak diawali tanda `;`, simpan file, lalu restart Apache di XAMPP Control Panel.

- **Koneksi gagal atau timeout**
  - Pastikan komputer terhubung ke internet dan tidak diblokir oleh firewall/proxy.
  - Klik **↻ Muat ulang** beberapa saat kemudian.

- **Apache tidak berjalan / `localhost` tidak bisa dibuka**
  - Buka **XAMPP Control Panel** dan pastikan tombol **Apache** sudah berstatus **Running**.
  - Jika Apache gagal start karena bentrok port `80`, tutup aplikasi lain yang memakai port `80` atau ubah port Apache di konfigurasi XAMPP.

- **Pesan `File konfigurasi config.php tidak ditemukan`**
  - Pastikan Anda sudah menyalin `config.example.php` menjadi `config.php` di folder yang sama dengan `index.php`.

---

## 11. Menyiapkan Project untuk Diunggah ke GitHub

Agar API Key pribadi Anda tidak ikut terunggah ke GitHub:

1. Pastikan file `config.php` tetap tercantum di dalam `.gitignore`.
2. Pastikan `config.example.php` hanya berisi teks contoh (`YOUR_NEWSAPI_API_KEY`), bukan API Key asli.
3. Sebelum melakukan commit, periksa daftar file dengan perintah:
   ```powershell
   git status
   ```
   Pastikan `config.php` **tidak muncul** dalam daftar file yang akan di-commit.
4. Jika `config.php` pernah terlanjur masuk ke Git, hapus dari tracking dengan:
   ```powershell
   git rm --cached config.php
   ```
   Lalu segera buat ulang (*regenerate*) API Key baru di dashboard NewsAPI.org.
