# Panduan Kontribusi

Aturan kerja Kelompok 4 di repository ini. Cara memasang aplikasi ada di [README](README.md).

## Alur kerja

1. Ambil tugas di [GitHub Projects](https://github.com/users/Gitarpetir/projects/4) dan ubah statusnya ke In Progress.
2. Buat branch baru dari `main` terbaru.
3. Kerjakan sesuai [kebutuhan fungsional](docs/03-Functional-Requirements-MPTI.md), lalu tes di laptop sendiri.
4. Push dan buat Pull Request ke `main`.
5. Tunggu review. Setelah digabung, ubah status tugas ke Done.

Kalau ada kendala, tulis di Issue atau grup.

## Pembagian area

| Anggota | Bagian | Folder di `web/` |
| --- | --- | --- |
| Alfi | Modul admin, integrasi, dan review | `app/Http/Controllers/Admin`, `resources/views/admin`, `routes/web.php`, `routes/admin.php` |
| Andre | Tampilan | `resources/views` selain admin, `resources/css`, `resources/js` (dua terakhir bersama Alfi) |
| Hafiz | Backend dan login | `app/Http` selain controller admin, `app/Services`, `routes/auth.php`, `routes/mahasiswa.php`, `routes/dosen.php` |
| Rachel | Database | `app/Models`, `database` |
| Clarissa | Analisis, pengujian, dan laporan | `tests` bersama pembuat fitur |

Boleh membantu bagian orang lain, asal bilang dulu ke yang memegang.

## Branch

Satu branch untuk satu pekerjaan, dengan huruf kecil dan tanda hubung.

```bash
git switch main
git pull --ff-only origin main
git switch -c feature/login
```

| Awalan | Untuk |
| --- | --- |
| `feature/` | Fitur baru |
| `fix/` | Perbaikan bug |
| `docs/` | Dokumentasi |
| `refactor/` | Merapikan kode |
| `test/` | Pengujian |
| `chore/` | Konfigurasi |

## Commit

Pakai format Conventional Commits dalam bahasa Inggris. Periksa isinya dengan `git diff --cached` sebelum commit.

```text
feat: implement student login
fix: prevent overlapping room bookings
docs: update installation guide
```

## Issue dan Pull Request

Judul Issue diawali bagiannya, misalnya `[Backend] Implementasi login mahasiswa`. Isinya deskripsi, FR terkait, daftar pekerjaan, kriteria selesai, penanggung jawab, prioritas, dan deadline.

Di Pull Request, tulis:

- apa yang diubah
- nomor Issue, misalnya `Closes #12`
- FR terkait
- cara mengetes dan hasilnya, dengan screenshot kalau tampilannya berubah

## Sebelum membuat Pull Request

Jalankan dari folder `web/`:

```bash
php artisan test
npm run build
```

Kalau mengubah halaman atau rute, coba juga buka dengan peran yang tidak berhak.

## Database

- Pakai database lokal masing-masing dan data fiktif.
- Perubahan tabel dibicarakan dulu dengan Rachel.
- Jangan mengubah migration yang sudah masuk `main`. Buat migration baru.
- Jangan jalankan `migrate:fresh` di database yang datanya masih dipakai.

## Penggunaan AI

AI boleh dipakai sebagai alat bantu sesuai aturan kampus. Yang mengirim kode tetap harus paham isinya, mengetesnya, dan bisa menjelaskannya saat presentasi. Jangan memasukkan kredensial atau data mahasiswa asli ke AI. Aturan proyek untuk alat AI ada di [AGENTS.md](AGENTS.md).

## Yang tidak boleh

- Push langsung ke `main`, atau force push tanpa bilang ke tim
- Merge Pull Request sendiri tanpa review
- Menimpa atau menghapus pekerjaan anggota lain
- Menambah dependency tanpa dibicarakan
- Mengunggah `.env`, kata sandi, token, tautan aktivasi, atau data mahasiswa asli

Bilang dulu ke tim sebelum mengubah `README.md` atau file ini di `web/`: `routes/web.php`, `bootstrap/app.php`, `composer.json`, `package.json`, file lock keduanya, `.env.example`, dan `vite.config.js`.
