# Panduan Hosting di alwaysdata

Web online saat ini berjalan di [Railway](08-Panduan-Hosting-Railway.md). Halaman daftar alwaysdata meminta validasi kartu kredit saat dicek pada 25 Desember 2026, walaupun paketnya gratis.

Panduan ini untuk memasang aplikasi di paket Free [alwaysdata](https://www.alwaysdata.com/en/). Ganti `NAMA-AKUN` dengan nama akun alwaysdata yang dipakai. Isi kata sandi langsung di alwaysdata atau di terminal. Jangan mengirimnya lewat chat, Issue, atau GitHub.

Langkah 2, 3, dan 5 sudah dicoba di laptop dalam mode production dengan MariaDB terpisah dan memori 256 MB, termasuk impor 1.000 mahasiswa fiktif. Langkah di server alwaysdata sendiri belum dicoba.

Perintah di bagian **Laptop** dijalankan di PowerShell. Perintah di bagian **Server** dijalankan setelah masuk lewat SSH.

## Yang perlu diketahui dulu

| Hal | Paket Free |
| --- | --- |
| Alamat web | `https://NAMA-AKUN.alwaysdata.net`, belum bisa memakai domain sendiri |
| Ruang simpan | 1 GB, termasuk database |
| Memori | 256 MB |
| Cadangan otomatis | 3 hari terakhir |
| Pemakaian | Keperluan pribadi dan tidak untuk mencari untung |
| Masa aktif | Akun yang berumur di bawah satu tahun ditangguhkan jika halaman admin alwaysdata tidak dibuka selama 120 hari. Masuk kembali untuk mengaktifkannya |

Pakai data fiktif selama uji coba. Masukkan data mahasiswa asli hanya setelah Admin Prodi menyetujui tempat penyimpanannya.

## 1. Siapkan akun

1. Daftar di [alwaysdata.com](https://www.alwaysdata.com/en/), lalu pilih paket **Free**.
2. Buka **Environment > PHP** dan pilih PHP 8.4.1 atau lebih baru. Jika ada kolom pengaturan `php.ini`, tambahkan `extension = intl.so`.
3. Buka **Remote access > SSH** dan aktifkan masuk dengan kata sandi untuk pengguna `NAMA-AKUN`.
4. Buka **Databases > MySQL**. Buat database `NAMA-AKUN_ruangan`, lalu beri pengguna database hak penuh atas database itu. Catat nama pengguna dan kata sandinya di tempat yang aman.

## 2. Ambil kode

**Laptop**

```powershell
ssh NAMA-AKUN@ssh-NAMA-AKUN.alwaysdata.net
```

**Server**

```bash
php -v
php -m | grep -E '^(pdo_mysql|intl|gd|zip)$'
git clone https://github.com/Gitarpetir/sistem-peminjaman-ruangan-kampus.git ~/aplikasi
cd ~/aplikasi/web
composer install --no-dev --optimize-autoloader
```

Lanjutkan hanya jika versi PHP minimal 8.4.1 dan keempat nama ekstensi muncul.

## 3. Isi pengaturan

**Server**

```bash
cp .env.server.example .env
chmod 600 .env
php artisan key:generate
nano .env
```

Ganti semua `NAMA-AKUN`, lalu isi `DB_USERNAME` dan `DB_PASSWORD`. Apit kata sandi dengan tanda petik jika memuat spasi atau `#`. Simpan dengan `Ctrl+O`, `Enter`, lalu keluar dengan `Ctrl+X`.

Pertahankan `APP_DEBUG=false` supaya pengunjung tidak melihat rincian kesalahan. `APP_KEY` dibuat sekali saja. `TRUSTED_PROXIES=*` diperlukan karena HTTPS di alwaysdata ditangani server perantara. Hapus baris itu jika aplikasi dipindahkan ke server yang langsung menerima pengunjung.

## 4. Kirim tampilan

Berkas tampilan dibuat di laptop karena memori server terbatas.

**Laptop**, dari folder `web/` dengan `main` terbaru

```powershell
npm ci
npm run build
scp -r public/build NAMA-AKUN@ssh-NAMA-AKUN.alwaysdata.net:aplikasi/web/public/
```

## 5. Isi database dan buat admin

**Server**

```bash
cd ~/aplikasi/web
php artisan migrate --force
php artisan db:seed --force
php artisan admin:akun
php artisan optimize
```

`db:seed` mengisi semester, ruangan, fasilitas, dan mata kuliah. `admin:akun` menanyakan nama pengguna, nama lengkap, email, dan kata sandi admin.

## 6. Nyalakan web

1. Buka **Web > Sites** dan ubah situs yang sudah ada, atau pilih **Add a site**.
2. Isi alamat `NAMA-AKUN.alwaysdata.net`, pilih jenis **PHP**, dan arahkan folder utamanya ke `/aplikasi/web/public`. Folder ini harus berakhir di `public` supaya `.env` tidak bisa dibuka dari luar.
3. Pada bagian **SSL**, centang **Force HTTPS**.

## 7. Nyalakan tugas otomatis

Buka **Advanced > Scheduled tasks** dan tambahkan tugas jenis perintah yang berjalan setiap satu menit.

```bash
php $HOME/aplikasi/web/artisan schedule:run
```

Tugas ini menandai peminjaman yang waktunya sudah habis sebagai selesai.

## 8. Periksa hasilnya

- [ ] `https://NAMA-AKUN.alwaysdata.net` menampilkan halaman masuk dengan gambar dan warna yang lengkap.
- [ ] Alamat `http://` otomatis berpindah ke `https://`.
- [ ] `https://NAMA-AKUN.alwaysdata.net/.env` tidak menampilkan isi berkas.
- [ ] Admin bisa masuk dan melihat 8 ruangan.
- [ ] Tautan kata sandi untuk satu mahasiswa fiktif diawali `https://NAMA-AKUN.alwaysdata.net` dan bisa dipakai.
- [ ] Impor Excel mahasiswa berhasil dengan data fiktif.
- [ ] Peminjaman yang sudah lewat waktunya berubah menjadi **Selesai** dalam beberapa menit.
- [ ] Semua halaman utama dicoba dari HP.

## Memperbarui aplikasi

Lakukan setelah PR baru masuk ke `main`.

**Laptop**, jalankan lagi langkah 4.

**Server**

```bash
cd ~/aplikasi/web
php artisan down
git pull --ff-only
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan up
```

Jika hanya mengubah `.env`, cukup jalankan `php artisan optimize`. Jangan menjalankan `migrate:fresh` di server karena perintah itu menghapus semua data.

## Jika ada masalah

| Gejala | Yang dicek |
| --- | --- |
| Halaman kesalahan 500 | Lihat baris terakhir dengan `tail -n 40 storage/logs/laravel-*.log`. Jangan membagikan bagian yang memuat data pribadi |
| Tampilan polos tanpa warna | Ulangi langkah 4, lalu pastikan ada berkas `public/build/manifest.json` |
| Tautan masih `http://` atau tidak bisa masuk | Pastikan `APP_URL` memakai `https://` dan `TRUSTED_PROXIES=*`, lalu jalankan `php artisan optimize` |
| Database menolak sambungan | Cocokkan `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan halaman **Databases > MySQL** |
| Lupa kata sandi admin | Jalankan `php artisan admin:akun` dengan nama pengguna yang sama |
| Muncul "Account suspended" | Masuk ke halaman admin alwaysdata |

## Sumber

Aturan paket dan nama menu diambil dari dokumentasi resmi alwaysdata pada 25 Desember 2026.

- [Batas paket](https://help.alwaysdata.com/en/docs/admin-billing/billing/public-cloud-prices/) dan [penangguhan akun](https://help.alwaysdata.com/en/docs/admin-billing/profile/suspension/)
- [Pengaturan PHP](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/) dan [ekstensi PHP](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/extensions/)
- [SSH](https://help.alwaysdata.com/en/docs/web-hosting/remote-access/ssh/), [MariaDB](https://help.alwaysdata.com/en/docs/web-hosting/databases/mariadb/), dan [tugas terjadwal](https://help.alwaysdata.com/en/docs/web-hosting/tasks/)
- [Menambah situs](https://help.alwaysdata.com/en/docs/web-hosting/sites/add-a-site/), [HTTPS](https://help.alwaysdata.com/en/docs/web-hosting/sites/ssl-tls/redirect-http-to-https/), dan [server perantara](https://help.alwaysdata.com/en/docs/web-hosting/sites/http-stack/)
