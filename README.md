# Sistem Peminjaman Ruangan Kampus

Aplikasi web ini dikembangkan untuk Program Studi S1 Teknologi Informasi, Fakultas Teknik, Universitas Lambung Mangkurat. Mahasiswa dapat mencari ruangan kosong dan mengajukan peminjaman. Penanggung jawab (PJ) mata kuliah mengelola perubahan jadwal kelasnya. Dosen melihat jadwal, sedangkan admin prodi mengelola ruang, jadwal, akun, dan persetujuan.

Proyek ini merupakan tugas Kelompok 4 untuk mata kuliah Manajemen Proyek Teknologi Informasi.

**Status proyek** — Dalam pengembangan. Tahap persiapan mencakup instalasi Laravel, konfigurasi database lokal, struktur folder, dan pembagian rute. Fitur yang dijelaskan dalam dokumen kebutuhan masih menjadi target pengembangan.

## Mulai di sini

- **Baru bergabung?** Terima undangan repository, lalu ikuti [panduan instalasi](#panduan-instalasi) dan [jalankan aplikasi](#menjalankan-aplikasi).
- **Sudah pernah memasang aplikasi?** Ikuti [sinkronisasi proyek](#sinkronisasi-proyek) sebelum memulai tugas baru.
- **Siap mengerjakan fitur?** Buka [GitHub Projects](https://github.com/users/Gitarpetir/projects/4), pilih tugasmu, dan ikuti [panduan kontribusi](CONTRIBUTING.md).

## Dokumentasi proyek

| Dokumen | Kapan dibaca |
| --- | --- |
| [Pembagian tugas tim](docs/01-Jobdesk-Tim-MPTI.docx) | Saat menentukan pekerjaan pertama dan siapa yang perlu diajak berkoordinasi. |
| [Product Requirements Document (PRD)](docs/02-PRD-Peminjaman-Ruangan.docx) | Saat memahami alur aplikasi, delapan ruangan, serta katalog 68 kode mata kuliah. |
| [Kebutuhan fungsional FR-01 sampai FR-14](docs/03-Functional-Requirements-MPTI.md) | Saat membuat fitur, memeriksa hak akses, atau menyusun kasus uji. |
| [Impor mahasiswa dan ekspor tautan aktivasi](docs/Impor-Mahasiswa.md) | Saat menyiapkan template Excel, memeriksa data mahasiswa, atau menerbitkan tautan aktivasi. |
| [Pengujian sistem](docs/05-Pengujian-Sistem.md) | Saat memeriksa hasil uji, menyusun laporan, atau menelusuri tes untuk setiap FR. |
| [Template UAT dan bug](docs/06-Template-UAT-dan-Bug.md) | Saat menguji aplikasi bersama pengguna atau melaporkan bug. |
| [Panduan hosting di alwaysdata](docs/07-Panduan-Hosting-alwaysdata.md) | Pilihan lain jika nanti pindah dari Railway. |
| [Panduan hosting di Railway](docs/08-Panduan-Hosting-Railway.md) | Saat memperbarui web online yang dipakai sekarang. |
| [Panduan kontribusi](CONTRIBUTING.md) | Saat membuat branch, menguji perubahan, dan mengajukan Pull Request. |

Jika proposal UTS berbeda dengan Tugas Lanjutan UTS, gunakan Tugas Lanjutan UTS sebagai acuan revisi. Untuk perilaku aplikasi yang sudah disepakati tim, ikuti kebutuhan fungsional terbaru. Catat perbedaan yang belum diputuskan di Issue terkait.

## Daftar isi

- [Anggota Tim](#anggota-tim)
- [Arsitektur dan teknologi](#arsitektur-dan-teknologi)
- [Struktur repository](#struktur-repository) dan [pembagian rute](#pembagian-rute)
- [Persyaratan instalasi](#persyaratan-instalasi)
- [Panduan instalasi](#panduan-instalasi)
- [Menjalankan aplikasi](#menjalankan-aplikasi)
- [Sinkronisasi proyek](#sinkronisasi-proyek)
- [Panduan kontribusi](#panduan-kontribusi)
- [File yang tidak diunggah](#file-yang-tidak-diunggah)

## Anggota Tim

| Nama | NIM | Peran | GitHub |
| --- | --- | --- | --- |
| Muhammad Alfi Gunawan | 241081710009 | Project Manager | [Gitarpetir](https://github.com/Gitarpetir) |
| Andre Cristian Nathanael | - | Frontend Developer | - |
| Hafiz Perdana | - | Backend Developer | - |
| Rachel Wina Yuda | - | Database Developer | - |
| Clarissa Dhea Allisya | - | System Analyst & QA Tester | - |

## Arsitektur dan teknologi

Tim menggunakan satu aplikasi Laravel dengan pola MVC dan lapisan layanan. Blade menampilkan halaman, controller menerima permintaan, dan model mengakses database. Aturan yang dipakai beberapa fitur ditempatkan di `app/Services/`.

Contohnya, pencarian ruang, pemindahan kelas, dan persetujuan peminjaman harus menggunakan pemeriksaan bentrok yang sama. Jika kelas di A12 selesai pukul 09.40, kegiatan berikutnya boleh mulai pukul 09.40 di ruang itu.

| Bagian | Teknologi |
| --- | --- |
| Backend | PHP dan Laravel 13 |
| Frontend | Blade, HTML, Tailwind CSS, dan JavaScript |
| Aset dan dependensi | Vite, Composer, dan npm |
| Berkas Excel | PhpSpreadsheet untuk membuat template, mengimpor data mahasiswa, dan mengekspor tautan aktivasi |
| Database lokal | MariaDB melalui XAMPP, dengan phpMyAdmin untuk pengelolaan |
| Editor | Visual Studio Code atau editor pilihan anggota |
| Kolaborasi | Git, GitHub Issues, GitHub Projects, dan Pull Requests |

## Struktur repository

Jalankan perintah Git dari folder utama repository. Jalankan Composer, npm, dan Artisan dari folder `web/`.

| Lokasi | Isi |
| --- | --- |
| `README.md` dan `CONTRIBUTING.md` | Panduan instalasi dan kerja tim |
| `docs/` | Jobdesk, PRD, dan kebutuhan fungsional |
| `web/app/Http/` | Controller, middleware, dan validasi permintaan |
| `web/app/Models/` dan `web/app/Services/` | Model data dan aturan bisnis |
| `web/database/` | Migration, seeder, dan factory |
| `web/resources/` | Tampilan Blade, CSS, dan JavaScript |
| `web/routes/` | Rute aplikasi |
| `web/tests/` | Pengujian fitur dan unit |
| `web/.env.example` | Contoh konfigurasi untuk membuat `.env` lokal |

### Pembagian rute

| File di `web/routes/` | Awalan URL | Fungsi |
| --- | --- | --- |
| `web.php` | `/` | Halaman awal dan pemuatan file rute lainnya |
| `auth.php` | Tanpa awalan khusus | Login, aktivasi akun, dan logout |
| `admin.php` | `/admin` | Pengelolaan data dan keputusan admin |
| `mahasiswa.php` | `/mahasiswa` | Peminjaman umum dan pengelolaan kelas oleh PJ |
| `dosen.php` | `/dosen` | Akses baca jadwal |

File rute yang masih kosong belum menghasilkan URL. Awalan URL mengatur alamat halaman. Middleware `auth` memeriksa login. Fitur internal juga perlu memeriksa peran di server. PJ memakai akun mahasiswa dengan hak tambahan untuk kelas dan semester yang ditugaskan.

## Persyaratan instalasi

Siapkan Git, PHP 8.4.1 atau lebih baru, Composer, Node.js beserta npm, dan MariaDB. Tim menggunakan XAMPP di Windows. Pastikan ekstensi PHP `pdo_mysql`, `intl`, `gd`, dan `zip` aktif. PhpSpreadsheet memerlukan GD dan ZIP untuk fitur Excel.

Versi yang dipakai saat inisialisasi adalah PHP 8.5.7, Laravel 13.48.0, Composer 2.10.1, Node.js 24.13.0, npm 11.6.2, dan MariaDB 10.4.32.

Periksa perangkat melalui PowerShell.

```powershell
git --version
php -v
php --ini
php -m | Select-String '^(pdo_mysql|intl|gd|zip)$'
composer -V
node -v
npm -v
```

Perintah `php -m` menampilkan ekstensi yang aktif di terminal. Hasil penyaringan di atas seharusnya memuat keempat nama ekstensi.

### Catatan versi PHP (pengguna XAMPP)

Laravel 13 mewajibkan PHP ≥ 8.3, tetapi versi pustaka di `composer.lock` memerlukan **PHP ≥ 8.4.1**. PHP 8.2 bawaan XAMPP belum mencukupi untuk menjalankan proyek ini, sedangkan MariaDB dan Apache dari XAMPP tetap dapat digunakan.

Jika menggunakan XAMPP dengan PHP 8.2:
1. Pasang PHP 8.4.1 atau lebih baru (misalnya PHP 8.5) secara terpisah, lalu pastikan ekstensi `pdo_mysql`, `intl`, `gd`, dan `zip` aktif pada `php.ini` milik instalasi PHP tersebut.
2. Tambahkan folder PHP tersebut ke variabel lingkungan `PATH` Windows dan tempatkan posisinya **di atas** `C:\xampp\php`.
3. Buka terminal PowerShell baru, lalu verifikasi dengan `php -v` dan `where.exe php` untuk memastikan versi yang aktif sudah PHP ≥ 8.4.1.

### Mengaktifkan GD dan ZIP di XAMPP

1. Jalankan `php --ini` dan lihat lokasi `Loaded Configuration File`. Pada instalasi standar XAMPP, lokasinya biasanya `C:\xampp\php\php.ini`.
2. Buat salinan cadangan file tersebut sebelum mengeditnya. Cari `;extension=gd` dan `;extension=zip`. Hapus tanda `;` di awal baris yang belum aktif. Jika baris sudah aktif, biarkan seperti semula.
3. Simpan `php.ini`. Jika aplikasi berjalan melalui Apache, hentikan lalu jalankan kembali Apache dari XAMPP Control Panel. Jika memakai `php artisan serve`, mulai ulang perintah tersebut dari folder `web/`.
4. Jalankan `php -m | Select-String '^(gd|zip)$'` di PowerShell. Pastikan `gd` dan `zip` muncul sebelum menjalankan Composer.

## Panduan instalasi

Ikuti langkah ini sekali untuk setiap salinan baru proyek di perangkat masing-masing.

### 1. Ambil kode dan pasang dependensi

Buka PowerShell di folder tempat menyimpan proyek. Jika sudah punya salinan proyek, buka folder `web/` di dalamnya dan langsung jalankan dua perintah instalasi terakhir.

```powershell
git clone https://github.com/Gitarpetir/sistem-peminjaman-ruangan-kampus.git
Set-Location .\sistem-peminjaman-ruangan-kampus\web
composer install
npm ci
```

### 2. Siapkan konfigurasi lokal

Buat file dan kunci aplikasi hanya untuk instalasi baru. Pertahankan `.env` dan `APP_KEY` yang sudah digunakan.

```powershell
if (-not (Test-Path -LiteralPath .env)) {
    Copy-Item -LiteralPath .env.example -Destination .env
    php artisan key:generate
}
```

### 3. Buat database

Di XAMPP, jalankan MySQL untuk MariaDB dan Apache untuk membuka [phpMyAdmin](http://localhost/phpmyadmin). Buat database `peminjaman_ruangan` dengan collation `utf8mb4_unicode_ci`. Bisa juga melalui tab SQL di phpMyAdmin.

```sql
CREATE DATABASE IF NOT EXISTS peminjaman_ruangan
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

### 4. Hubungkan Laravel ke MariaDB

Sesuaikan baris berikut dalam `web/.env`. Hapus tanda komentar `#` pada baris database yang diperlukan. Pastikan hanya ada satu nilai aktif untuk setiap variabel.

```dotenv
APP_NAME="Sistem Peminjaman Ruangan Kampus"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=peminjaman_ruangan
DB_USERNAME=root
DB_PASSWORD=
```

Contoh ini untuk XAMPP lokal. Sesuaikan port, nama pengguna, dan kata sandi dengan perangkatmu.

### 5. Buat tabel dan periksa instalasi

Dari folder `web/`, jalankan perintah berikut.

```powershell
php artisan config:clear
php artisan db:show
```

Pastikan nilai **Database** adalah `peminjaman_ruangan` sebelum menjalankan migration.

```powershell
php artisan migrate
php artisan migrate:status
php artisan route:list
npm run build
```

Instalasi awal siap jika migration sudah berstatus `Ran`, daftar rute dapat dibaca, dan build selesai tanpa kesalahan.

Isi data awal prodi berupa semester aktif, 8 ruangan beserta fasilitasnya, dan 68 mata kuliah.

```powershell
php artisan db:seed
```

Perintah ini aman diulang. Ruangan dan semester aktif yang sudah diubah admin tidak ditimpa. Akun untuk mencoba login dibuat terpisah melalui [seeder akun lokal](docs/Rancangan-Seeder-Autentikasi-Lokal.md).

### 6. Buat akun Admin Prodi

Perintah ini bisa dipakai di laptop maupun di server. Isi nama pengguna, nama lengkap, email, dan kata sandi di terminal. Kata sandi tidak ditampilkan saat diketik.

```powershell
php artisan admin:akun
```

Jika lupa kata sandi admin, jalankan perintah yang sama dan masukkan nama pengguna yang sudah ada. Sistem akan menawarkan untuk mengganti kata sandinya. Hanya orang yang memiliki akses ke terminal server yang bisa menjalankannya.

## Menjalankan aplikasi

Pastikan MariaDB aktif. Buka dua terminal di folder `web/` dan biarkan keduanya berjalan selama pengembangan.

**Terminal pertama untuk Laravel**

```powershell
php artisan serve
```

**Terminal kedua untuk Vite**

```powershell
npm run dev
```

**Terminal ketiga untuk penjadwal lokal (saat menguji/demo fitur terjadwal)**

```powershell
php artisan schedule:work
```

Jalankan `php artisan schedule:work` di folder `web/` saat menguji atau mendemokan proses terjadwal (seperti pembaruan status otomatis). Selama terminal ini terbuka, Laravel Scheduler akan berjalan setiap menit di lingkungan lokal.

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000) atau alamat yang ditampilkan Laravel. Pada tahap persiapan, halaman awal masih menggunakan tampilan bawaan Laravel.

## Sinkronisasi proyek

Sebelum membuat branch baru, periksa status Git di folder utama. Jika ada perubahan lokal, simpan dengan commit atau stash terlebih dahulu.

```powershell
git status
git switch main
git pull --ff-only origin main
```

Setelah mengambil pembaruan fitur Excel, pastikan GD dan ZIP aktif. Dari folder `web/`, jalankan `composer install` untuk memasang PhpSpreadsheet dan dependensi lain sesuai versi di `composer.lock`.

Untuk pembaruan berikutnya, periksa file yang berubah dan jalankan langkah yang relevan dari folder `web/`.

| Perubahan yang diterima | Tindakan |
| --- | --- |
| `composer.json` atau `composer.lock` | Jalankan `composer install`. |
| `package.json` atau `package-lock.json` | Hentikan Vite, jalankan `npm ci`, lalu mulai ulang `npm run dev`. |
| `.env.example` | Salin variabel baru ke `.env` tanpa menimpa konfigurasi lokal. Jalankan `php artisan config:clear`. |
| Migration baru | Periksa nama database, jalankan `php artisan migrate`, lalu cek `php artisan migrate:status`. |
| Seeder baru atau diperbarui | Ikuti petunjuk di Pull Request terkait. Periksa dampaknya pada data lokal sebelum menjalankan seeder. |

Git menyinkronkan kode proyek. Setiap anggota tetap mengelola database lokalnya sendiri. Hindari `migrate:fresh` untuk sinkronisasi rutin karena perintah itu menghapus tabel.

## Panduan kontribusi

Gunakan [GitHub Issues](https://github.com/Gitarpetir/sistem-peminjaman-ruangan-kampus/issues) untuk rincian pekerjaan, [GitHub Projects](https://github.com/users/Gitarpetir/projects/4) untuk status tugas, dan [Pull Requests](https://github.com/Gitarpetir/sistem-peminjaman-ruangan-kampus/pulls) untuk review.

Baca [CONTRIBUTING.md](CONTRIBUTING.md) untuk penamaan branch dan commit, pembagian folder, pengujian, dan alur penggabungan ke `main`.

## File yang tidak diunggah

Biarkan `web/.env`, `web/vendor/`, `web/node_modules/`, dan `web/public/build/` tetap lokal. Simpan `composer.lock` dan `package-lock.json` di Git agar tim memasang versi dependensi yang sama.

Gunakan data fiktif untuk pengujian. Jangan unggah kredensial, tautan aktivasi, daftar mahasiswa asli, atau salinan database pribadi.
