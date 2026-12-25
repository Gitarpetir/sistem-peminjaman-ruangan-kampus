# Panduan Hosting di Railway

Aplikasi dipasang di paket Free [Railway](https://railway.com/) pada 25 Desember 2026. Alamat webnya ada di bagian **Settings > Networking** layanan `web` dan dibagikan lewat chat tim.

Jangan mengirim kata sandi, `APP_KEY`, atau isi tab **Variables** lewat chat, Issue, atau GitHub. Pakai data fiktif sampai Admin Prodi menyetujui tempat penyimpanan data mahasiswa asli.

## Yang perlu diketahui dulu

| Hal | Paket Free |
| --- | --- |
| Biaya | $0 dan tanpa kartu. Setiap bulan mendapat jatah pemakaian $5 yang tidak terbawa ke bulan berikutnya |
| Jika jatah habis | Semua layanan berhenti sampai bulan berikutnya. Data tetap disimpan |
| Batas | 1 proyek, 3 layanan, memori 0,5 GB per layanan, penyimpanan database 0,5 GB |
| Saat sepi | Web dan database tertidur setelah 5–10 menit. Kunjungan pertama sesudahnya butuh sekitar 10 detik karena keduanya dinyalakan lagi, lalu normal |
| Alamat | Berakhiran `up.railway.app`, belum bisa memakai domain sendiri |

Jangan menambahkan kartu atau memilih **Upgrade** jika ingin tetap gratis. Buka web beberapa menit sebelum presentasi supaya sudah menyala.

## Susunan layanan

| Layanan | Isi |
| --- | --- |
| `web` | Aplikasi Laravel yang dibuat dari `web/Dockerfile`. Pengaturannya ada di folder `web/server/` |
| `mariadb` | Image `mariadb:11.8` dengan penyimpanan di `/var/lib/mysql` |

Di laptop, tugas yang menandai peminjaman selesai berjalan setiap menit. Di Railway tugas itu akan membuat layanan tidak pernah tertidur dan menghabiskan jatah. Karena itu `SELESAIKAN_SAAT_DIKUNJUNGI=true` membuatnya berjalan saat web dibuka, paling sering sekali per menit. Status di layar tetap benar karena dihitung dari waktu sekarang.

Halaman yang sedang dilihat memeriksa perubahan setiap 5 detik, jadi server tidak tertidur selama ada yang memakainya. Pemeriksaan berhenti saat tab disembunyikan atau tidak disentuh selama 10 menit.

Database bangun beberapa detik lebih lama daripada web. `DB_TUNGGU_DETIK=15` membuat aplikasi menunggu database paling lama 15 detik sebelum menampilkan kesalahan.

## Memperbarui aplikasi

Lakukan setelah PR baru masuk ke `main`. Buka PowerShell di folder `web/` dengan `main` terbaru.

Pasang Railway CLI dan masuk ke akun pemilik proyek. Langkah ini cukup sekali per laptop.

```powershell
npm i -g @railway/cli
railway login
railway link
```

Kirim versi terbaru.

```powershell
railway up . --path-as-root --service web --ci
```

Railway membuat tampilan, memasang pustaka, lalu menjalankan migration sebelum versi baru dinyalakan. Jika salah satu langkah gagal, versi lama tetap berjalan.

Jalankan `railway logout` jika laptop dipakai bersama.

## Menjalankan perintah di server

Buka proyek di Railway, pilih layanan **web**, lalu buka tab **Console**. Tutup Console setelah selesai supaya layanan bisa tertidur.

| Keperluan | Perintah |
| --- | --- |
| Membuat admin atau mengganti kata sandi admin | `php artisan admin:akun` |
| Mengisi ulang data awal prodi | `php artisan db:seed --force` |
| Melihat status tabel | `php artisan migrate:status` |

Jangan menjalankan `migrate:fresh` di server karena perintah itu menghapus semua data.

## Memasang dari awal

Bagian ini hanya diperlukan jika proyek dipindahkan ke akun lain.

1. Buat proyek kosong di Railway, lalu jalankan `railway login` dan `railway link` dari folder `web/`.
2. Buat kedua layanan.

   ```powershell
   railway add --service mariadb
   railway add --service web
   ```

3. Di tab **Variables** layanan `mariadb`, isi variabel berikut. Gunakan kata sandi acak yang panjang.

   ```dotenv
   MARIADB_RANDOM_ROOT_PASSWORD=1
   MARIADB_DATABASE=peminjaman_ruangan
   MARIADB_USER=aplikasi
   MARIADB_PASSWORD=
   ```

4. Pasang penyimpanan, lalu nyalakan database.

   ```powershell
   railway volume --service mariadb add -m /var/lib/mysql
   railway service source connect --image mariadb:11.8 --service mariadb
   ```

5. Di tab **Variables** layanan `web`, isi variabel berikut. Buat nilai `APP_KEY` dengan `php artisan key:generate --show` di laptop.

   ```dotenv
   APP_NAME="Sistem Peminjaman Ruangan Kampus"
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=
   APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
   TRUSTED_PROXIES=*
   LOG_CHANNEL=stderr
   LOG_LEVEL=warning
   DB_CONNECTION=mariadb
   DB_HOST=${{mariadb.RAILWAY_PRIVATE_DOMAIN}}
   DB_PORT=3306
   DB_DATABASE=${{mariadb.MARIADB_DATABASE}}
   DB_USERNAME=${{mariadb.MARIADB_USER}}
   DB_PASSWORD=${{mariadb.MARIADB_PASSWORD}}
   DB_TUNGGU_DETIK=15
   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   SELESAIKAN_SAAT_DIKUNJUNGI=true
   ```

6. Buat alamat web dengan `railway domain --service web`.
7. Di **Settings > Deploy** layanan `web`, isi **Pre-deploy Command** dengan `php artisan migrate --force`.
8. Kirim aplikasi seperti pada bagian [Memperbarui aplikasi](#memperbarui-aplikasi).
9. Di tab **Console**, jalankan `php artisan db:seed --force`, lalu `php artisan admin:akun`.

## Jika ada masalah

| Gejala | Yang dicek |
| --- | --- |
| Halaman pertama gagal terbuka | Tunggu beberapa detik, lalu muat ulang. Layanan mungkin baru bangun |
| Kesalahan 500 | Jalankan `railway logs --service web --lines 50`. Jangan membagikan bagian yang memuat data pribadi |
| Tautan kata sandi memakai alamat yang salah | Cocokkan `APP_URL` dengan alamat web, lalu pasang ulang |
| Web berhenti sebelum akhir bulan | Buka halaman **Usage** untuk melihat sisa jatah |

## Sumber

- [Paket Free](https://docs.railway.com/pricing/free-plan), [layanan yang tertidur](https://docs.railway.com/reference/app-sleeping), dan [penyimpanan](https://docs.railway.com/reference/volumes)
- [Railway CLI](https://docs.railway.com/guides/cli) dan [perintah sebelum rilis](https://docs.railway.com/guides/pre-deploy-command)
