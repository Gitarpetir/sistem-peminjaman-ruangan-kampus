# Sistem Peminjaman Ruangan Kampus

Sistem Peminjaman Ruangan Kampus merupakan aplikasi berbasis web yang dikembangkan untuk membantu proses pengelolaan dan peminjaman ruangan di lingkungan kampus secara terstruktur dan terintegrasi.

Proyek ini dikembangkan sebagai bagian dari tugas mata kuliah Manajemen Proyek Teknologi Informasi.

## Informasi Proyek

| Keterangan | Detail |
|---|---|
| Nama Proyek | Sistem Peminjaman Ruangan Kampus |
| Mata Kuliah | Manajemen Proyek Teknologi Informasi |
| Program Studi | S1 Teknologi Informasi |
| Fakultas | Teknik |
| Universitas | Universitas Lambung Mangkurat |
| Platform | Website |
| Status | Dalam Pengembangan |

## Daftar Isi

- [Anggota Tim](#anggota-tim)
- [Teknologi](#teknologi)
- [Struktur Repository](#struktur-repository)
- [Persyaratan Instalasi](#persyaratan-instalasi)
- [Panduan Instalasi](#panduan-instalasi)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Sinkronisasi Proyek](#sinkronisasi-proyek)
- [Panduan Kontribusi](#panduan-kontribusi)

## Anggota Tim

| No. | Nama | NIM | Role | GitHub |
|---|---|---|---|---|
| 1 | Muhammad Alfi Gunawan | 241081710009 | - | [Gitarpetir](https://github.com/Gitarpetir) |
| 2 | - | - | - | - |
| 3 | - | - | - | - |
| 4 | - | - | - | - |
| 5 | - | - | - | - |

## Teknologi

| Kategori | Teknologi |
|---|---|
| Backend | Laravel 13 |
| Frontend | Blade, HTML, CSS, JavaScript |
| Bahasa Pemrograman Backend | PHP |
| Database Lokal | MariaDB |
| Database Management | phpMyAdmin |
| Development Environment | XAMPP |
| Asset Bundler | Vite |
| Dependency Manager | Composer dan npm |
| Version Control | Git dan GitHub |
| Project Management | GitHub Projects dan GitHub Issues |
| Code Editor | Visual Studio Code |

## Struktur Repository

```text
sistem-peminjaman-ruangan-kampus/
├── README.md
└── web/
    ├── app/
    ├── bootstrap/
    ├── config/
    ├── database/
    ├── public/
    ├── resources/
    ├── routes/
    ├── storage/
    ├── tests/
    ├── .env.example
    ├── .gitignore
    ├── artisan
    ├── composer.json
    └── package.json
```

Seluruh source code aplikasi Laravel berada di dalam folder `web`.

## Persyaratan Instalasi

Sebelum menjalankan aplikasi, pastikan perangkat telah memiliki:

- PHP 8.3 atau lebih baru
- Composer
- Node.js dan npm
- Git
- XAMPP atau server database MariaDB
- Visual Studio Code atau editor lainnya

### Versi yang Digunakan Saat Inisialisasi

| Software | Versi |
|---|---|
| PHP | 8.5.7 |
| Laravel | 13.48.0 |
| Composer | 2.10.1 |
| Node.js | 24.13.0 |
| npm | 11.6.2 |
| MariaDB | 10.4.32 |

Pastikan ekstensi PHP `pdo_mysql` dan `intl` telah diaktifkan.

Untuk memeriksa versi dan ekstensi PHP, jalankan:

```bash
php -v
php -m
composer -V
node -v
npm -v
git --version
```

## Panduan Instalasi

Panduan berikut ditujukan kepada anggota tim yang pertama kali menjalankan proyek pada perangkat masing-masing.

Contoh perintah menggunakan terminal PowerShell pada Windows.

### 1. Clone Repository

```bash
git clone https://github.com/Gitarpetir/sistem-peminjaman-ruangan-kampus.git
```

### 2. Masuk ke Direktori Aplikasi

```bash
cd sistem-peminjaman-ruangan-kampus
cd web
```

### 3. Instal Dependencies Backend

```bash
composer install
```

### 4. Instal Dependencies Frontend

```bash
npm install
```

### 5. Membuat File Environment

Salin file `.env.example` menjadi `.env`.

```powershell
Copy-Item .env.example .env
```

Kemudian generate application key.

```bash
php artisan key:generate
```

### 6. Membuat Database

1. Buka XAMPP Control Panel.
2. Jalankan Apache dan MySQL.
3. Buka [phpMyAdmin](http://localhost/phpmyadmin).
4. Buat database baru dengan nama `peminjaman_ruangan`.
5. Gunakan collation `utf8mb4_unicode_ci`.

Database juga dapat dibuat melalui perintah SQL berikut.

```sql
CREATE DATABASE peminjaman_ruangan
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

### 7. Konfigurasi Environment

Buka file `.env` dan sesuaikan konfigurasi aplikasi.

```env
APP_NAME="Sistem Peminjaman Ruangan Kampus"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
```

Sesuaikan konfigurasi database.

```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=peminjaman_ruangan
DB_USERNAME=root
DB_PASSWORD=
```

Konfigurasi tersebut merupakan contoh untuk penggunaan XAMPP secara lokal. Sesuaikan username, password, dan port dengan konfigurasi perangkat masing-masing.

Kemudian jalankan:

```bash
php artisan config:clear
```

### 8. Menjalankan Migration

```bash
php artisan migrate
```

Periksa status migration.

```bash
php artisan migrate:status
```

### 9. Build Aset Frontend

```bash
npm run build
```

## Menjalankan Aplikasi

Pastikan layanan database sudah berjalan.

Buka dua terminal pada direktori `web`.

### Terminal 1 — Laravel

```bash
php artisan serve
```

### Terminal 2 — Vite

```bash
npm run dev
```

Akses aplikasi melalui browser.

[http://127.0.0.1:8000](http://127.0.0.1:8000)

Biarkan kedua terminal berjalan selama proses pengembangan.

## Sinkronisasi Proyek

Setiap anggota menggunakan database lokal masing-masing.

Perubahan struktur database dikelola menggunakan Laravel Migration, sedangkan data awal atau data pengujian dapat dikelola menggunakan Laravel Seeder.

### Mengambil Perubahan Terbaru

Pastikan pekerjaan lokal sudah disimpan melalui commit atau stash sebelum berpindah branch.

```bash
git switch main
git pull origin main
```

Jika terdapat perubahan pada dependencies backend, jalankan dari folder `web`:

```bash
composer install
```

Jika terdapat perubahan pada dependencies frontend:

```bash
npm install
```

Jika terdapat migration baru:

```bash
php artisan migrate
```

## Panduan Kontribusi

### 1. Pengelolaan Tugas

Tugas pengembangan dikelola melalui GitHub Issues dan GitHub Projects.

- [GitHub Issues](https://github.com/Gitarpetir/sistem-peminjaman-ruangan-kampus/issues)
- [GitHub Projects](https://github.com/users/Gitarpetir/projects/4)
- [Pull Requests](https://github.com/Gitarpetir/sistem-peminjaman-ruangan-kampus/pulls)

### 2. Penamaan Branch

Gunakan format berikut untuk membuat branch.

| Jenis Pekerjaan | Format Branch |
|---|---|
| Penambahan fitur | `feature/nama-fitur` |
| Perbaikan bug | `fix/nama-bug` |
| Dokumentasi | `docs/nama-dokumentasi` |
| Perubahan konfigurasi | `chore/nama-konfigurasi` |
| Perapian kode | `refactor/nama-modul` |

Contoh:

```bash
git switch -c feature/login
```

### 3. Penamaan Commit

Gunakan pesan commit yang menjelaskan perubahan yang dilakukan.

| Prefix | Keterangan |
|---|---|
| `feat` | Penambahan fitur |
| `fix` | Perbaikan bug |
| `docs` | Perubahan dokumentasi |
| `style` | Perubahan format kode |
| `refactor` | Perapian struktur kode |
| `test` | Penambahan atau perubahan pengujian |
| `chore` | Konfigurasi dan pemeliharaan proyek |

Contoh:

```bash
git commit -m "feat: menambahkan halaman login"
```

### 4. Alur Pengerjaan

1. Periksa tugas yang diberikan melalui GitHub Issues.
2. Ubah status tugas menjadi `In Progress`.
3. Ambil perubahan terbaru dari branch `main`.
4. Buat branch sesuai tugas.
5. Kerjakan dan uji fitur.
6. Commit perubahan.
7. Push branch ke GitHub.
8. Buat Pull Request menuju branch `main`.
9. Lakukan review dan perbaikan apabila diperlukan.
10. Merge setelah mendapatkan persetujuan.
11. Ubah status tugas menjadi `Done` setelah pekerjaan selesai.

### 5. Ketentuan Kontribusi

- Gunakan branch terpisah untuk setiap pekerjaan.
- Hindari melakukan push langsung ke branch `main` selama pengembangan fitur.
- Pastikan aplikasi dapat dijalankan sebelum membuat Pull Request.
- Gunakan migration untuk setiap perubahan struktur database.
- Jangan menghapus migration yang sudah digunakan bersama tanpa koordinasi.
- Jangan mengunggah kredensial pribadi atau informasi rahasia.
- Gunakan bahasa penulisan kode yang konsisten.

## File yang Tidak Diunggah ke Repository

File dan direktori berikut dikelola melalui `.gitignore`.

- `.env`
- `vendor/`
- `node_modules/`
- `public/build/`

Setiap anggota bertanggung jawab atas konfigurasi environment lokal masing-masing.

---

**Sistem Peminjaman Ruangan Kampus**

Manajemen Proyek Teknologi Informasi  
Program Studi Teknologi Informasi  
Fakultas Teknik  
Universitas Lambung Mangkurat
