# Seeder akun autentikasi lokal

`AkunAutentikasiLokalSeeder` membuat empat akun aktif untuk pengujian login melalui browser. Seeder ini hanya dijalankan secara manual dan tidak dipanggil oleh `DatabaseSeeder`.

| Nama | Username | Email | Tujuan setelah login |
|---|---|---|---|
| Admin Uji | `admin_demo` | admin.uji@example.test | Dashboard Admin Prodi |
| Mahasiswa Uji | `241081710001` | mahasiswa.uji@example.test | Jadwal mahasiswa |
| PJ Uji | `241081710002` | pj.uji@example.test | Jadwal mahasiswa dengan menu Mata Kuliah Saya |
| Dosen Uji | `198001012010011001` | dosen.uji@example.test | Jadwal dosen hanya baca |

## Menjalankan secara manual

Pastikan migration akun dan akademik PR #13 sudah tersedia. Gunakan terminal interaktif dari folder `web/`.

```powershell
php artisan db:seed --class=AkunAutentikasiLokalSeeder
```

1. Seeder hanya menerima lingkungan `local` dengan MySQL atau MariaDB pada `localhost`, `127.0.0.1`, atau `::1`. Nama database pada konfigurasi dan hasil `SELECT DATABASE()` harus sama persis dengan `peminjaman_ruangan`.
2. Periksa host, port, dan database yang ditampilkan. Tekan Enter untuk membatalkan atau jawab `yes` untuk melanjutkan.
3. Masukkan dan konfirmasikan kata sandi setiap akun, minimal 8 karakter. Input disembunyikan. Jika terminal tidak mendukung input tersembunyi, proses berhenti. Hanya hash Laravel yang disimpan.
4. Seeder memeriksa ulang tujuan sebelum menulis. Jika ada konflik, seluruh transaksi dibatalkan. Periksa identitas atau kode yang bentrok tanpa menghapus data lama. Menjalankan ulang seeder tidak mengganti kata sandi.

## Mengganti kata sandi akun uji

Gunakan perintah ini jika lupa kata sandi atau ingin menggantinya. Isi kata sandi baru untuk keempat akun. Data lain tidak berubah.

```powershell
php artisan lokal:reset-sandi-uji
```

## Data akademik uji

Kedua mahasiswa memiliki profil angkatan 2024 dan disiapkan dalam kondisi sudah diaktivasi. PJ Uji tetap memiliki role `mahasiswa`. Seeder memakai semester aktif tanpa mengubahnya. Jika belum ada, seeder membuat semester ganjil 2026/2027 (1 Agustus 2026–31 Januari 2027). Jika semester itu sudah ada dalam keadaan tidak aktif, proses dibatalkan.

Seeder membuat mata kuliah teori **Pemrograman I** (kode `UJI-P1`, wajib, 3 SKS) dan kelas **Paralel 1**. Data awal mencakup pengajuan PJ Uji yang disetujui Admin Uji dan satu penugasan aktif yang terhubung ke pengajuan tersebut. Seeder tidak membuat jadwal, penugasan praktikum terpisah, atau tautan aktivasi.

Setelah aplikasi dijalankan, buka `/login`, periksa identitas dan menu sesuai tabel, lalu keluar sebelum mencoba akun berikutnya.
