# Panduan Kontribusi Tim

Sistem Peminjaman Ruangan Kampus  
Kelompok 4 — Manajemen Proyek Teknologi Informasi

Dokumen ini menjadi panduan seluruh anggota tim selama proses pengembangan aplikasi.

## 1. Alur Kerja

1. Periksa tugas pada GitHub Projects.
2. Pindahkan status tugas dari Todo menjadi In Progress.
3. Perbarui branch main pada repository lokal.
4. Buat branch baru sesuai pekerjaan.
5. Kerjakan fitur berdasarkan Functional Requirements.
6. Lakukan pengujian secara lokal.
7. Commit dan push ke branch masing-masing.
8. Buat Pull Request menuju main.
9. Tunggu review dan perbaiki jika diperlukan.
10. Setelah Pull Request digabungkan dan pekerjaan terverifikasi, ubah status menjadi Done.

## 2. Pembagian Area Kerja

| Anggota | Tanggung Jawab |
|---|---|
| Alfi | Project Manager, modul admin, integrasi dan review |
| Andre | Frontend dan antarmuka pengguna |
| Hafiz | Backend, autentikasi dan logika bisnis |
| Rachel | Database, model, migration dan seeder |
| Clarissa | System Analyst, pengujian dan laporan |

Setiap anggota diperbolehkan membantu pekerjaan anggota lain setelah berkoordinasi.

## 3. Pembagian Folder

Seluruh kode aplikasi berada dalam folder `web/`.

| Folder atau File | Penanggung Jawab |
|---|---|
| app/Http/Controllers/Admin/ | Alfi |
| app/Http/Controllers/Auth/ | Hafiz |
| app/Http/Controllers/Mahasiswa/ | Hafiz |
| app/Http/Controllers/Dosen/ | Hafiz |
| app/Http/Middleware/ | Hafiz |
| app/Http/Requests/ | Hafiz |
| app/Services/ | Hafiz |
| app/Models/ | Rachel |
| database/ | Rachel |
| resources/views/admin/ | Alfi |
| resources/views/auth/ | Andre |
| resources/views/mahasiswa/ | Andre |
| resources/views/dosen/ | Andre |
| resources/views/components/ | Andre |
| resources/views/layouts/ | Andre |
| resources/css/ | Andre dan Alfi |
| resources/js/ | Andre dan Alfi |
| routes/web.php | Alfi |
| routes/admin.php | Alfi |
| routes/auth.php | Hafiz |
| routes/mahasiswa.php | Hafiz |
| routes/dosen.php | Hafiz |
| tests/ | Clarissa dan pengembang terkait |

## 4. Penamaan Branch

Gunakan huruf kecil dan tanda hubung.

| Prefix | Kegunaan | Contoh |
|---|---|---|
| feature/ | Fitur baru | feature/login |
| fix/ | Perbaikan bug | fix/booking-conflict |
| docs/ | Dokumentasi | docs/user-guide |
| chore/ | Konfigurasi proyek | chore/project-structure |
| refactor/ | Perbaikan struktur kode | refactor/booking-service |
| test/ | Pengujian | test/login |

Gunakan satu branch untuk satu pekerjaan utama.

## 5. Memulai Pekerjaan

Jalankan dari folder utama repository. Pastikan pekerjaan sebelumnya sudah disimpan dan working tree bersih.

```bash
git status
git switch main
git pull --ff-only origin main
git switch -c feature/login
```

Sesuaikan nama branch dengan tugas masing-masing.

## 6. Penulisan Commit

Gunakan format Conventional Commits dengan deskripsi singkat dalam bahasa Inggris.

Contoh:

```text
feat: implement student login
feat: create room availability calendar
fix: prevent overlapping room bookings
docs: update installation guide
test: add authentication tests
refactor: simplify booking validation
chore: update project configuration
```

Lakukan commit secara bertahap sesuai pekerjaan yang telah diselesaikan.

## 7. Commit dan Push

Periksa file yang mengalami perubahan.

```bash
git status
git diff
```

Tambahkan file yang berkaitan dengan pekerjaan.

```bash
git add web/routes/auth.php
git diff --cached
git commit -m "feat: implement authentication routes"
git push -u origin feature/login
```

Sesuaikan lokasi file, pesan commit, dan nama branch.

Untuk push berikutnya pada branch yang sama, gunakan:

```bash
git push
```

## 8. GitHub Issues

Setiap pekerjaan dicatat dalam GitHub Issues dan dihubungkan ke GitHub Projects.

Contoh judul:

[Backend] Implementasi login mahasiswa

Setiap Issue memuat:

- Deskripsi pekerjaan
- Functional Requirements terkait
- Daftar pekerjaan
- Kriteria penyelesaian
- Penanggung jawab
- Prioritas
- Deadline

## 9. Pull Request

Setelah pekerjaan selesai, buat Pull Request melalui GitHub dengan tujuan branch main.

Gunakan format deskripsi berikut.

### Deskripsi

Jelaskan perubahan yang dilakukan.

### Issue Terkait

Closes #nomor-issue

### Functional Requirements

FR-01

### Pengujian

- [ ] Fitur telah diuji secara lokal
- [ ] Hak akses telah diperiksa jika relevan
- [ ] Tidak ditemukan error pada fitur terkait
- [ ] Dokumentasi diperbarui jika diperlukan

### Bukti

Lampirkan screenshot atau hasil pengujian yang relevan.

Pull Request akan ditinjau oleh Project Manager atau anggota yang ditunjuk sebelum digabungkan ke main.

## 10. Pengujian Aplikasi

Masuk ke folder aplikasi.

```bash
cd web
```

Jalankan pengujian Laravel.

```bash
php artisan test
```

Untuk perubahan frontend, lakukan pemeriksaan build.

```bash
npm run build
```

Pastikan perubahan tidak merusak fitur yang sudah berjalan.

## 11. Aturan Database

- Setiap anggota menggunakan database lokal masing-masing.
- Perubahan struktur database dilakukan melalui migration Laravel.
- Data awal disediakan melalui seeder.
- Koordinasikan perubahan tabel dan relasi dengan Rachel.
- Hindari mengubah migration yang sudah digunakan bersama. Buat migration baru untuk perubahan lanjutan.
- Jangan menjalankan migrate:fresh pada database yang memiliki data penting.
- Gunakan data fiktif untuk pengembangan dan pengujian.

## 12. File yang Memerlukan Koordinasi

Koordinasikan terlebih dahulu sebelum mengubah file berikut.

- web/routes/web.php
- web/bootstrap/app.php
- web/composer.json
- web/composer.lock
- web/package.json
- web/package-lock.json
- web/.env.example
- web/vite.config.js
- README.md

Hal ini bertujuan untuk mengurangi konflik dan menjaga konsistensi konfigurasi proyek.

## 13. Penggunaan AI

Anggota tim dapat menggunakan AI sebagai alat bantu pengembangan sesuai ketentuan akademik yang berlaku.

Sebelum mengerjakan fitur, berikan AI konteks berikut.

- README.md
- CONTRIBUTING.md
- AGENTS.md jika tersedia
- Dokumen PRD
- Dokumen Functional Requirements
- GitHub Issue yang sedang dikerjakan

Setiap anggota bertanggung jawab untuk:

- Memahami kode yang dihasilkan.
- Memeriksa kesesuaian dengan kebutuhan aplikasi.
- Menghindari perubahan di luar ruang lingkup tugas.
- Melakukan pengujian sebelum commit.
- Menjaga kerahasiaan data dan kredensial.
- Menjelaskan hasil pekerjaannya saat presentasi.

## 14. Aturan Umum

- Jangan melakukan push langsung ke main.
- Jangan melakukan force push tanpa koordinasi.
- Jangan menghapus atau menimpa pekerjaan anggota lain.
- Jangan melakukan merge Pull Request sendiri tanpa review.
- Jangan menambahkan dependency baru tanpa koordinasi.
- Jangan memasukkan file .env, password, token, atau data mahasiswa asli ke repository.
- Laporkan kendala kepada tim melalui GitHub Issue atau grup komunikasi.

## 15. Dokumentasi Proyek

- [Jobdesk Tim](docs/01-Jobdesk-Tim-MPTI.docx)
- [Product Requirements Document](docs/02-PRD-Peminjaman-Ruangan.docx)
- [Functional Requirements](docs/03-Functional-Requirements-MPTI.md)
- [Pengujian Sistem](docs/05-Pengujian-Sistem.md)
- [Template UAT dan Bug](docs/06-Template-UAT-dan-Bug.md)
- [Panduan Hosting Railway](docs/08-Panduan-Hosting-Railway.md)
- [Panduan Hosting alwaysdata](docs/07-Panduan-Hosting-alwaysdata.md)
- [GitHub Projects](https://github.com/users/Gitarpetir/projects/4)
