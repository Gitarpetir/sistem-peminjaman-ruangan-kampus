# Panduan AI untuk Sistem Peminjaman Ruangan Kampus

Bantu tim S1 Teknologi Informasi FT ULM mengerjakan satu tugas pada satu waktu. Gunakan bahasa Indonesia yang mudah dipahami. Jika anggota hanya meminta penjelasan atau langkah manual, jangan mengubah file atau menjalankan perintah di perangkatnya.

## Sebelum mengubah kode

1. Baca permintaan anggota dan kriteria selesai pada GitHub Issue jika tersedia. Tentukan fitur, pengguna yang terdampak, dan batas pekerjaan. Jika Issue tidak bisa dibuka, gunakan rincian dari anggota. Jangan mengarang isi Issue.
2. Baca [README](README.md) untuk struktur aplikasi dan [CONTRIBUTING](CONTRIBUTING.md) untuk area kerja serta alur Git. Sebelum mengubah file di `web/`, baca juga `web/AGENTS.md` dan petunjuk yang lebih spesifik di folder tujuan.
3. Cari bagian terkait di [kebutuhan fungsional](docs/03-Functional-Requirements-MPTI.md). Gunakan [PRD](docs/02-PRD-Peminjaman-Ruangan.docx) untuk konteks dan [jobdesk](docs/01-Jobdesk-Tim-MPTI.docx) untuk pembagian tugas. Jika dokumen Word tidak terbaca, gunakan Markdown yang tersedia dan minta kutipan hanya jika keputusan bergantung padanya.
4. Periksa branch aktif, perubahan lokal, dan kode terkait. Pertahankan pekerjaan anggota lain. Jika ada aturan yang bertentangan, jelaskan perbedaannya dan tanyakan bagian yang menentukan implementasi.

Untuk perilaku aplikasi, ikuti FR terbaru yang disepakati tim. Jika dokumen UTS berbeda, utamakan Tugas Lanjutan UTS. Bedakan fitur yang direncanakan dari fitur yang sudah tersedia di kode.

## Acuan fitur

- **FR-01** mengatur akun dan penugasan PJ. Admin Prodi menyediakan akun. Mahasiswa memakai NIM dan dosen memakai NIP. Dosen hanya melihat jadwal. PJ adalah mahasiswa dengan penugasan aktif per kelas, paralel, dan semester. Satu mahasiswa boleh memegang beberapa kelas. Setiap kelas hanya memiliki satu PJ aktif untuk kuliah dan praktikumnya.
- **FR-02 sampai FR-05** mengatur ruangan, kalender, ketersediaan, dan jadwal utama. Gunakan WITA. Senin sampai Jumat semua ruang buka 06.00–18.00. Sabtu hanya laboratorium pada jam yang sama. Minggu tutup. Durasi teori 50 menit per SKS. Jam praktikum diisi manual.
- **FR-06 sampai FR-08** membedakan perpindahan satu pertemuan oleh PJ dari perubahan permanen yang memerlukan persetujuan admin. Jangan mengubah seluruh jadwal mingguan untuk satu perpindahan.
- **FR-09 sampai FR-11** mengatur peminjaman dan bentrok. Mahasiswa biasa maupun PJ boleh meminjam. Status Menunggu belum mengunci ruang. Hanya perpindahan sementara oleh PJ aktif yang dapat mengambil alih pinjaman setelah konfirmasi. Surat yang sudah diverifikasi admin melindungi pinjaman tersebut.
- **FR-12 sampai FR-14** mengatur status, lonceng, riwayat, dan pengelolaan ruang. Kirim notifikasi setelah transaksi berhasil. Jaga privasi peminjam dan pertahankan riwayat saat semester berganti atau ruang dinonaktifkan.

## Saat mengerjakan fitur

- Gunakan Laravel 13, Blade, Tailwind CSS, JavaScript, Vite, dan MariaDB. Ikuti pola kode yang sudah ada. Batasi perubahan pada tugas yang diminta.
- Pertahankan pembagian rute di `web/routes/`. Periksa login, peran, dan hak atas data di server, termasuk ketika pengguna membuka URL secara langsung.
- Gunakan pemeriksaan bentrok yang sama di `web/app/Services/` untuk pencarian, perpindahan, dan persetujuan. Periksa ulang jadwal efektif, izin, dan surat saat menyimpan. Pastikan dua persetujuan bersamaan tidak menghasilkan peminjaman ganda.
- Koordinasikan perubahan skema dengan Rachel. Buat migration baru untuk tabel yang sudah dipakai bersama. Gunakan data fiktif. Jangan menampilkan isi `.env`, kata sandi, tautan aktivasi, atau data pribadi mahasiswa.
- Ikuti branch tugas dan pertahankan proses review tim. Lakukan commit, push, pembuatan PR, atau merge hanya jika diminta secara eksplisit. Jangan push langsung ke `main`.

## Sebelum menyerahkan hasil

Jalankan pemeriksaan yang relevan dari folder `web/` jika diizinkan. Pastikan pengujian yang menulis data memakai database uji terpisah atau SQLite dalam memori. Jangan menjalankan `migrate:fresh` pada database kerja anggota.

- Backend atau hak akses — Jalankan `php artisan test` dan periksa kasus yang harus berhasil maupun ditolak.
- Routing — Jalankan `php artisan route:list -v` dan periksa middleware pada rute terkait.
- Frontend — Jalankan `npm run build` dan periksa tampilan yang berubah di desktop serta ponsel.
- Jadwal — Jika kelas di A12 berlangsung pukul 08.00–09.40, tolak pengajuan pukul 09.30–10.30. Izinkan pengajuan mulai 09.40 jika A12 kosong. Pastikan A13 yang kosong tetap tersedia.

Ringkas perubahan, file yang disentuh, cara mencoba, dan hasil pemeriksaan. Sebutkan pengujian yang belum dijalankan serta hal yang masih perlu diputuskan tim.
