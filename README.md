# Sistem Peminjaman Ruangan Kampus

Aplikasi web untuk melihat jadwal dan meminjam ruangan di Program Studi S1 Teknologi Informasi, Fakultas Teknik, Universitas Lambung Mangkurat. Dibuat oleh Kelompok 4 untuk mata kuliah Manajemen Proyek Teknologi Informasi.

## Tim

| Nama | NIM | Peran | GitHub |
| --- | --- | --- | --- |
| Muhammad Alfi Gunawan | 2410817110009 | Project Manager | [Gitarpetir](https://github.com/Gitarpetir) |
| Andre Cristian Nathanael | 2410817210006 | Frontend Developer | [Aundreyy](https://github.com/Aundreyy) |
| Hafiz Perdana | 2410817210027 | Backend Developer | [Lyvelia](https://github.com/Lyvelia) |
| Rachel Wina Yuda | 2410817220030 | Database Developer | [raequellee](https://github.com/raequellee) |
| Clarissa Dhea Allisya | 2410817220023 | System Analyst & QA Tester | - |

## Fitur

**Mahasiswa**
- Melihat ruangan yang kosong atau sedang dipakai, lengkap dengan jam WITA yang berjalan
- Mencari ruangan berdasarkan waktu, kapasitas, dan fasilitas
- Mengajukan, memantau, dan membatalkan peminjaman

**PJ mata kuliah** (mahasiswa yang ditunjuk untuk satu kelas)
- Memindahkan satu pertemuan ke waktu atau ruangan lain
- Mengusulkan perubahan jadwal sampai akhir semester

**Dosen**
- Melihat jadwal penggunaan ruangan

**Admin prodi**
- Mengelola akun, semester, kelas, ruangan, dan jadwal
- Menyetujui atau menolak peminjaman, calon PJ, dan perubahan jadwal
- Mengimpor data mahasiswa dan jadwal dari Excel

Semua pengajuan diperiksa supaya tidak ada dua kegiatan di ruangan dan jam yang sama.

## Teknologi

Laravel 13, Blade, Tailwind CSS, JavaScript, Vite, dan MariaDB. Berkas Excel diolah dengan PhpSpreadsheet.

## Instalasi

Yang dibutuhkan:

- PHP 8.4.1 ke atas dengan ekstensi `pdo_mysql`, `intl`, `gd`, dan `zip`
- Composer
- Node.js dan npm
- MariaDB, bisa dari XAMPP

PHP 8.2 bawaan XAMPP belum cukup. Lihat [kendala saat instalasi](#kendala-saat-instalasi).

1. Ambil kode dan pasang dependensinya.

   ```powershell
   git clone https://github.com/Gitarpetir/sistem-peminjaman-ruangan-kampus.git
   cd sistem-peminjaman-ruangan-kampus\web
   composer install
   npm ci
   ```

2. Buat file `.env`.

   ```powershell
   copy .env.example .env
   php artisan key:generate
   ```

3. Nyalakan MySQL di XAMPP, lalu buat database `peminjaman_ruangan` lewat phpMyAdmin dengan collation `utf8mb4_unicode_ci`. Kalau pengguna, kata sandi, atau port MariaDB kamu berbeda, sesuaikan bagian `DB_` di `.env`.

4. Buat tabel, isi data awal, lalu buat akun admin.

   ```powershell
   php artisan migrate
   php artisan db:seed
   php artisan admin:akun
   ```

   Data awalnya berisi semester aktif, 8 ruangan, dan 68 mata kuliah. Untuk akun mahasiswa, PJ, dan dosen contoh, pakai [seeder akun lokal](docs/Rancangan-Seeder-Autentikasi-Lokal.md).

## Menjalankan aplikasi

Nyalakan MariaDB, lalu jalankan dua perintah ini di terminal berbeda dari folder `web/`.

```powershell
php artisan serve
```

```powershell
npm run dev
```

Buka http://127.0.0.1:8000.

Peminjaman yang sudah lewat ditandai selesai oleh penjadwal. Kalau ingin mencobanya di laptop, jalankan juga `php artisan schedule:work`.

Untuk menjalankan tes:

```powershell
php artisan test
```

## Mengambil pembaruan

```powershell
git switch main
git pull --ff-only origin main
cd web
composer install
npm ci
php artisan migrate
```

Jangan pakai `migrate:fresh` untuk memperbarui karena semua data di database lokal akan terhapus.

## Kendala saat instalasi

**Versi PHP terlalu lama.** Pasang PHP 8.4.1 ke atas secara terpisah, lalu taruh foldernya di atas `C:\xampp\php` pada `PATH` Windows. Buka terminal baru dan cek dengan `php -v`. MariaDB dari XAMPP tetap bisa dipakai.

**Ekstensi belum aktif.** Cari lokasi `php.ini` dengan `php --ini`. Hapus tanda `;` di depan `extension=gd`, `extension=zip`, `extension=intl`, dan `extension=pdo_mysql`, lalu simpan. Cek hasilnya dengan `php -m`.

**Lupa kata sandi admin.** Jalankan lagi `php artisan admin:akun` dan isi nama pengguna yang sama.

## Isi repository

| Folder | Isi |
| --- | --- |
| `docs/` | Dokumen proyek |
| `web/app/Http/` | Controller, middleware, dan validasi |
| `web/app/Services/` | Aturan bisnis, termasuk pemeriksaan bentrok |
| `web/app/Models/` | Model |
| `web/database/` | Migration, seeder, dan factory |
| `web/resources/` | Tampilan, CSS, dan JavaScript |
| `web/routes/` | Rute, dipisah untuk admin, mahasiswa, dan dosen |
| `web/tests/` | Tes otomatis |

## Dokumen

- [Pembagian tugas](docs/01-Jobdesk-Tim-MPTI.docx)
- [PRD](docs/02-PRD-Peminjaman-Ruangan.docx)
- [Kebutuhan fungsional](docs/03-Functional-Requirements-MPTI.md)
- [Rancangan database](docs/04-Rancangan-Database.docx)
- [Hasil pengujian](docs/05-Pengujian-Sistem.md)
- [Template UAT dan bug](docs/06-Template-UAT-dan-Bug.md)
- [Impor data mahasiswa](docs/Impor-Mahasiswa.md)
- Hosting di [Railway](docs/08-Panduan-Hosting-Railway.md) (yang dipakai sekarang) dan [alwaysdata](docs/07-Panduan-Hosting-alwaysdata.md)
- [Panduan kontribusi](CONTRIBUTING.md)
