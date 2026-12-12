# Untung Rugi Kopi

Aplikasi web untuk Mas Dimas, pemilik kedai kopi kecil, agar tahu **modal sebenarnya per gelas** dan **menu mana yang diam-diam rugi**. Pemilik mencatat bahan, pembelian, pengolahan (biji kopi menjadi bubuk), dan resep menu. Modal, untung, dan rugi dihitung otomatis dan selalu mengikuti harga pembelian terbaru.

Kasus yang dipilih: **B. Untung Rugi per Gelas Kopi**.

## 1. Cara Menjalankan

### Tech stack dan versi

| Bagian | Yang dipakai |
| --- | --- |
| Bahasa dan framework | PHP 8.2 (dikembangkan dengan 8.2.12), Laravel 11 (11.57) |
| Database | PostgreSQL 16 (PostgreSQL 14 atau lebih baru seharusnya cukup) |
| Tampilan | Blade dan Tailwind CSS lewat CDN (tidak perlu Node.js atau npm) |
| Login | Fitur bawaan Laravel (`Auth`), tanpa registrasi publik |
| Test | PHPUnit lewat `php artisan test` |
| Dependensi | Composer 2 (dikembangkan dengan 2.8.4) |

### Prasyarat yang harus terinstall

- PHP 8.2 atau lebih baru, dengan ekstensi `pdo_pgsql` dan `pgsql` aktif (cek dengan `php -m`). Di Windows, hilangkan tanda `;` di depan `extension=pdo_pgsql` dan `extension=pgsql` pada `php.ini`.
- Composer 2.
- PostgreSQL yang sudah berjalan, beserta akses ke pengguna database (contoh: `postgres`).
- Git.
- **Koneksi internet** saat membuka aplikasi, karena Tailwind CSS dimuat dari CDN (`cdn.jsdelivr.net`). Tanpa internet, aplikasi tetap berfungsi tetapi tampilannya tidak berformat.

### Cara mengisi konfigurasi (.env)

```bash
git clone https://github.com/PrasetyoBudiWibowo/untung-rugi-kopi.git
cd untung-rugi-kopi
composer install
```

Salin contoh konfigurasi, lalu buat kunci aplikasi:

```bash
# Linux / macOS / Git Bash
cp .env.example .env

# Windows (Command Prompt)
copy .env.example .env

php artisan key:generate
```

Buka file `.env`, lalu **isi `DB_PASSWORD`** dengan kata sandi pengguna PostgreSQL Anda. Nilai bawaannya:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=untung_rugi_kopi
DB_USERNAME=postgres
DB_PASSWORD="your_password"
```

Sesuaikan `DB_HOST`, `DB_PORT`, atau `DB_USERNAME` bila PostgreSQL Anda berbeda. Zona waktu aplikasi sudah `Asia/Jakarta`.

### Cara menyiapkan database

Buat database kosong bernama `untung_rugi_kopi`

```bash
# lewat psql
psql -U postgres -c "CREATE DATABASE untung_rugi_kopi;"

# atau lewat createdb
createdb -U postgres untung_rugi_kopi
```

(Bisa juga membuatnya lewat pgAdmin: klik kanan *Databases*, lalu *Create*.)

Buat tabel dan isi data contoh:

```bash
php artisan migrate --seed
```

Perintah ini membuat semua tabel, akun pemilik, serta **data contoh kedai kopi** (bahan, pembelian, pengolahan, 4 menu dengan resep) sesuai contoh di soal, sehingga halaman Ringkasan langsung terisi.

Mengulang dari awal kapan saja: `php artisan migrate:fresh --seed` (menghapus semua data di database ini).

### Cara menjalankan aplikasi

```bash
php artisan serve
```

Buka **http://localhost:8000**, lalu masuk dengan akun di bagian 2.

### Menjalankan test otomatis (opsional)

Test memakai database terpisah bernama `untung_rugi_kopi_test`. Buat dulu database kosongnya:

```bash
psql -U postgres -c "CREATE DATABASE untung_rugi_kopi_test;"
php artisan test
```

Semua test harus lulus. Test menolak berjalan kalau nama database tidak berakhiran `_test`, supaya data kedai tidak pernah terhapus tanpa sengaja.

## 2. Akun Uji Coba

Satu kedai dengan satu pemilik, sehingga hanya ada satu akun. Tidak ada halaman registrasi.

| Role | Email | Password | Yang bisa dilakukan |
| --- | --- | --- | --- |
| Pemilik Kedai | pemilik@untungrugikopi.test | password123 | Semuanya: melihat ringkasan untung rugi, mengelola bahan, mencatat pembelian dan pengolahan, menyusun menu dan resep, serta melihat riwayat perubahan |

## 3. Keputusan dan Asumsi

**Kenapa memilih kasus ini:** Kasus B berpusat pada logika bisnis dan ketelitian hitung. Saya ingin menunjukkan angka yang bisa dipercaya:

- modal bahan olahan yang benar,
- modal ikut berubah otomatis saat harga baru dicatat,
- setiap angka bisa ditelusuri asalnya lewat riwayat.

Masalah Mas Dimas juga jelas: ia perlu tahu menu mana yang rugi, bukan sekadar daftar data.

| Hal yang kurang jelas | Keputusan saya | Alasannya |
| --- | --- | --- |
| "Pembelian terakhir" itu yang mana | Yang tanggal belinya paling baru, bukan yang terakhir diketik | Pembelian lama bisa dicatat belakangan |
| Modal bahan olahan | Harga bahan asal × jumlah yang diolah ÷ berat hasil | Sesuai soal, penyusutan ikut masuk ke modal |
| Hapus data | Tidak ada tombol hapus, hanya nonaktifkan atau batalkan, dan tercatat di riwayat | Data yang sudah dipakai menghitung modal tidak boleh hilang |
| Tombol Simpan ditekan berkali-kali | Tombol dikunci, ada token sekali pakai, dan ada aturan unik di database | Satu lapis saja masih bisa lolos |
| Menu yang bahannya belum pernah dibeli | Tampil "Data belum lengkap", modal tidak ditebak | Angka tebakan bisa menyesatkan pemilik |
| Tampilan dan bahasa | Teks berbahasa Indonesia, Tailwind lewat CDN, zona waktu `Asia/Jakarta` | Pemilik non-teknis. CDN dipilih agar penguji tidak perlu menginstal Node.js |

## 4. Yang Belum Selesai

Empat hal wajib untuk Kasus B sudah berjalan dan ada test-nya. Saran harga jual (lanjutan 3) juga sudah ada, di halaman Ringkasan. Yang belum:

- **Harga rata-rata dari beberapa pembelian (lanjutan 1):** belum dikerjakan. Biaya bahan memakai harga pembelian terakhir, sesuai ketentuan dasar soal.
- **Penjualan harian dengan laba yang dibekukan (lanjutan 2):** belum dikerjakan. Belum ada halaman pencatatan penjualan.

Kekurangan kecil yang saya tahu:

- Nama bulan pada tanggal masih bahasa Inggris (misalnya "12 Dec 2026").
- Tampilan butuh internet karena Tailwind dimuat dari CDN.
- Hanya ada satu akun pemilik, tanpa peran lain.
- Belum ada test otomatis lewat browser, hanya test di sisi server.