# Impor mahasiswa dan ekspor tautan aktivasi

Gunakan sesi Admin Prodi aktif. PHP yang menjalankan Composer dan aplikasi memerlukan ekstensi GD dan ZIP. Ikuti [panduan XAMPP](../README.md#mengaktifkan-gd-dan-zip-di-xampp), lalu jalankan `composer install` dari folder `web/` setelah menerima pembaruan.

| Metode dan alamat | Masukan | Hasil |
| --- | --- | --- |
| GET `/admin/mahasiswa/template` | — | Template Excel |
| POST `/admin/mahasiswa/impor` | `file` melalui multipart/form-data | Jumlah mahasiswa yang dibuat |
| POST `/admin/mahasiswa/{mahasiswa}/aktivasi` | ID akun mahasiswa pada URL | Rekap aktivasi individual |
| POST `/admin/mahasiswa/aktivasi/angkatan` | `angkatan` | Rekap aktivasi angkatan |

Sertakan token CSRF saat mengirim POST. Untuk menerima rincian kesalahan validasi dalam JSON, gunakan header `Accept: application/json`.

## Mengisi template

Gunakan satu lembar .xlsx tanpa makro. Batas unggahan 2 MiB dan batas total isi arsip setelah diekstrak 8 MiB. Gunakan baris 2–1001 untuk maksimal 1.000 mahasiswa. Sistem melewati baris kosong. Pertahankan urutan header di baris pertama.

| Kolom | Aturan |
| --- | --- |
| NIM | Teks unik, maksimal 30 karakter. Pertahankan format teks agar nol di depan tetap ada. |
| Nama | Teks, maksimal 150 karakter |
| Email | Alamat email valid dan unik, maksimal 150 karakter |
| Angkatan | Bilangan bulat sesuai kolom angkatan pada profil |

Isi semua kolom dengan nilai langsung. Sistem menolak formula serta NIM atau email yang berulang dalam berkas atau sudah digunakan oleh akun yang ada. Jika satu baris gagal, seluruh impor dibatalkan. Perbaiki baris dan kolom yang disebut dalam pesan kesalahan lalu unggah ulang. Impor hanya membuat akun baru dengan kata sandi kosong.

## Menerbitkan tautan

Setelah impor, terbitkan tautan secara terpisah untuk satu mahasiswa atau satu angkatan. Rekap Excel berisi **NIM**, **Nama**, **Tautan Atur Kata Sandi**, dan **Status**. Rekap angkatan hanya memuat mahasiswa dengan akun aktif yang belum membuat kata sandi. Setiap tautan berlaku 24 jam dan habis setelah kata sandi berhasil disimpan. Penerbitan ulang mencabut tautan lama. Jika pembuatan berkas gagal, transaksi dibatalkan.

### Mahasiswa yang lupa kata sandi

Buka akun mahasiswa di halaman Pengguna, lalu pilih **Buat tautan baru**. Pastikan yang meminta memang pemilik akun, misalnya dengan mencocokkan kartu mahasiswanya. Kata sandi lama tetap berlaku sampai mahasiswa menyimpan yang baru. Di rekap, statusnya tertulis **Ganti kata sandi**.

### Menjaga kerahasiaan tautan

Simpan rekap khusus untuk admin. Bagikan hanya tautan masing-masing mahasiswa secara pribadi. Jika unduhan terputus setelah berkas berhasil dibuat, terbitkan ulang tautan yang diperlukan.
