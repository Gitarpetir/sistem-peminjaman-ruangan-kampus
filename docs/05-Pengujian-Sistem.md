# Pengujian Sistem Peminjaman Ruangan Kampus

**Kelompok 4 · Manajemen Proyek TI · Fakultas Teknik ULM Banjarmasin**

Dokumen ini menunjukkan apa saja yang sudah diuji, hasilnya, dan yang masih perlu diuji. Kebutuhan mengacu pada [FR-01 sampai FR-14](03-Functional-Requirements-MPTI.md). Skenario mengacu pada Lampiran 2 di [PRD](02-PRD-Peminjaman-Ruangan.docx). Untuk uji bersama pengguna dan pencatatan bug, gunakan [template UAT dan bug](06-Template-UAT-dan-Bug.md).

## 1. Ringkasan

| Hal | Keterangan |
| --- | --- |
| Tanggal pengujian | 25 Desember 2026, tes otomatis diulang 31 Desember 2026 |
| Tes otomatis | 587 tes, semuanya lulus |
| Skenario PRD | 20 dari 20 sesuai harapan |
| Cara menguji | Tes otomatis Laravel dengan database SQLite dalam memori dan data fiktif |
| Uji bersamaan | MariaDB 10.4 pada database terpisah |
| Server online | Railway paket Free. Halaman admin, impor mahasiswa fiktif, aktivasi akun, pengajuan peminjaman, persetujuan, dan notifikasi sudah dicoba. Sisi mahasiswa dijalankan dari Chrome di satu ponsel Android |
| Belum dilakukan | UAT, iPhone, Firefox, Edge, serta alur PJ dan dosen di server online |

Tes otomatis memeriksa aturan di server. Tes ini tidak menggantikan pendapat pengguna tentang mudah atau tidaknya aplikasi dipakai.

## 2. Traceability Matrix

Nomor skenario mengacu pada bagian 4. Nama tes adalah nama berkas di `web/tests/Feature/`.

| FR | Kebutuhan | Halaman | Berkas tes | Skenario |
| --- | --- | --- | --- | --- |
| FR-01 | Login, hak akses, akun, dan PJ | `/login`, `/profil`, `/admin/mahasiswa`, `/admin/dosen`, `/admin/semester`, `/admin/kelas`, `/admin/pj/pengajuan`, `/mahasiswa/pengajuan-pj`, `/mahasiswa/mata-kuliah`, `/mahasiswa/kontak-admin` | AuthenticationTest, PasswordSetupTest, AkunMahasiswaTest, ExcelMahasiswaTest, AkunDosenTest, AkunAdminTest, SemesterAdminTest, KelasAdminTest, PenugasanPjTest, PjAdminTest, HalamanPjMahasiswaTest, KontakAdminTest, ProfilTest | S08, S12, S15, S20 |
| FR-02 | Informasi ruangan | `/mahasiswa/ruangan`, `/admin/ruangan` | DaftarRuanganTest, DataMasterSeederTest | S09 |
| FR-03 | Jadwal penggunaan ruangan | `/mahasiswa/jadwal`, `/dosen/jadwal`, `/admin/jadwal/kalender` | KalenderTest, PesanDariPapanTest | S07, S20 |
| FR-04 | Ketersediaan ruangan | `/mahasiswa/ketersediaan`, `/admin/ketersediaan` | KetersediaanTest, WaktuBerjalanTest | S09, S14 |
| FR-05 | Jadwal utama | `/admin/jadwal`, `/admin/jadwal/tambah`, `/admin/jadwal/impor` | TambahJadwalTest, KelolaJadwalTest, PratinjauJadwalTest, ImporJadwalTest, SemesterJadwalTest | S08, S20 |
| FR-06 | Perubahan jadwal sementara | `/mahasiswa/pertemuan/{pertemuan}/pindah` | PerpindahanPertemuanTest, SkenarioPrdTest | S07, S12, S16, S17 |
| FR-07 | Pengajuan perubahan permanen | `/mahasiswa/pertemuan/{pertemuan}/seterusnya` | PerubahanPermanenTest | S13 |
| FR-08 | Keputusan perubahan permanen | `/admin/perubahan-jadwal` | PerubahanPermanenTest | S13 |
| FR-09 | Pengajuan peminjaman | `/mahasiswa/peminjaman/ajukan`, `/mahasiswa/peminjaman` | PengajuanPeminjamanTest, SkenarioPrdTest | S01–S06, S09, S14, S18 |
| FR-10 | Keputusan peminjaman dan surat | `/admin/peminjaman` | PersetujuanPeminjamanTest | S10, S11, S17 |
| FR-11 | Validasi bentrok | Dipakai FR-05 sampai FR-10 dan FR-14 | SkenarioPrdTest, KetersediaanTest, PersetujuanPeminjamanTest, TambahJadwalTest | S01–S07, S10, S14 |
| FR-12 | Status dan notifikasi | `/mahasiswa/peminjaman`, `/mahasiswa/notifikasi` | NotifikasiTest, PersetujuanPeminjamanTest | S11, S16, S18 |
| FR-13 | Riwayat | `/mahasiswa/riwayat`, `/admin/riwayat` | RiwayatTest | S13, S15 |
| FR-14 | Pengelolaan ruangan | `/admin/ruangan`, `/admin/ruangan/{ruangan}/konfirmasi-nonaktif` | RuanganAdminTest | S19 |

## 3. Kriteria selesai

Sebuah fitur dianggap selesai jika semua kriterianya terpenuhi. Kolom terakhir menunjukkan salah satu tes yang membuktikannya.

| FR | Kriteria | Bukti |
| --- | --- | --- |
| FR-01 | Setiap peran hanya bisa membuka halamannya sendiri, termasuk lewat URL langsung. | `AuthenticationTest::test_role_limits_direct_access_to_internal_routes` |
| FR-01 | Tautan kata sandi berlaku 24 jam dan hanya bisa dipakai sekali. | `PasswordSetupTest::test_first_password_preserves_spaces_and_allows_login_only_after_activation` |
| FR-01 | Mahasiswa yang lupa kata sandi bisa menggantinya lewat tautan baru dari admin. | `PasswordSetupTest::test_forgotten_password_is_replaced_through_a_new_link` |
| FR-01 | Satu baris impor yang salah membatalkan seluruh impor. | `ExcelMahasiswaTest::test_duplikasi_file_dan_database_dilaporkan_dengan_posisi_asli` |
| FR-01 | Setiap kelas hanya memiliki satu PJ aktif. | `AkademikSchemaTest::test_dua_pj_aktif_pada_kelas_yang_sama_ditolak` |
| FR-02 | Data awal berisi 8 ruangan sesuai katalog. | `DataMasterSeederTest::test_ruangan_sesuai_katalog` |
| FR-02 | Hasil pencarian memenuhi semua filter yang dipilih. | `DaftarRuanganTest::test_pencarian_dan_kombinasi_filter` |
| FR-03 | Halaman awal menampilkan jadwal hari ini untuk semua ruangan. | `KalenderTest::test_halaman_awal_menampilkan_hari_ini_untuk_seluruh_ruangan` |
| FR-03 | Nama dan keperluan peminjam hanya terlihat oleh pemohon dan admin. | `KalenderTest::test_identitas_peminjam_hanya_terlihat_oleh_pemohon_dan_admin` |
| FR-04 | Ruangan muncul hanya jika kosong sepanjang waktu yang diminta. | `KetersediaanTest::test_ruangan_harus_kosong_sepanjang_rentang_yang_diminta` |
| FR-04 | Hasil pencarian sama dengan pemeriksaan bentrok saat menyimpan. | `KetersediaanTest::test_hasil_pencarian_sama_dengan_pemeriksaan_bentrok` |
| FR-04 | Halaman yang terbuka mengikuti waktu WITA tepat saat kegiatan mulai dan selesai. | `WaktuBerjalanTest::test_penanda_berubah_tepat_saat_kuliah_mulai_dan_selesai` |
| FR-05 | Jam selesai kuliah dihitung 50 menit per SKS. | `TambahJadwalTest::test_kuliah_dihitung_50_menit_per_sks_dan_membuat_pertemuan_satu_semester` |
| FR-05 | Perubahan di tengah semester tidak mengubah pertemuan yang sudah berlangsung. | `KelolaJadwalTest::test_ubah_di_tengah_semester_menjaga_riwayat_dan_pertemuan_yang_dipindahkan` |
| FR-06 | Hanya PJ aktif kelas itu yang bisa memindahkan pertemuan. | `PerpindahanPertemuanTest::test_hanya_pj_aktif_kelas_itu_yang_dapat_memindahkan` |
| FR-06 | Pertemuan bisa dikembalikan jika waktu dan ruang asal masih kosong. | `PerpindahanPertemuanTest::test_tidak_dapat_kembali_jika_ruang_asal_terpakai_atau_waktunya_lewat` |
| FR-07 | Jadwal lama tetap berlaku selama usulan menunggu. | `PerubahanPermanenTest::test_usulan_menunggu_tidak_mengubah_jadwal_dan_dapat_dibatalkan` |
| FR-08 | Pertemuan yang sudah dipindahkan sementara tidak menjadi ganda. | `PerubahanPermanenTest::test_pertemuan_yang_dipindahkan_sementara_tetap_dan_tidak_menjadi_ganda` |
| FR-09 | Pengajuan tersimpan atas nama akun yang sedang login dan berstatus Menunggu. | `PengajuanPeminjamanTest::test_pengajuan_valid_berstatus_menunggu_atas_nama_akun_sendiri` |
| FR-10 | Penolakan dan pembatalan oleh admin wajib disertai alasan. | `PersetujuanPeminjamanTest::test_menolak_wajib_beralasan_dan_alasannya_terbaca_pemohon` |
| FR-11 | Bentrok diperiksa ulang saat admin menyetujui. | `PersetujuanPeminjamanTest::test_bentrok_diperiksa_ulang_dan_batas_jam_boleh_bersentuhan` |
| FR-12 | Notifikasi tidak terkirim jika perubahan gagal disimpan. | `NotifikasiTest::test_perubahan_yang_gagal_tidak_mengirim_kabar` |
| FR-13 | Pengalihan bisa ditelusuri admin tanpa membuka identitas kepada mahasiswa lain. | `RiwayatTest::test_pengalihan_dapat_ditelusuri_admin_dan_tetap_menjaga_privasi_mahasiswa` |
| FR-14 | Ruangan tidak bisa dinonaktifkan selama masih punya kegiatan mendatang. | `RuanganAdminTest::test_pertemuan_mendatang_menahan_penonaktifan_dan_ditampilkan` |

## 4. Skenario pengujian fungsional

Kolom **Hasil** berasal dari tes yang disebut di kolom **Bukti**. Nama kelas, tanggal, dan jam di dalam tes bisa berbeda dari contoh PRD, tetapi aturan yang diuji sama.

### Bentrok waktu dan ruangan

Kondisi awal: kelas 2 SKS berlangsung setiap Senin di A12 pukul 08.00–09.40. A13 kosong.

| No. | Yang dicoba | Hasil yang diharapkan | Hasil | Bukti |
| --- | --- | --- | --- | --- |
| S01 | Pinjam A12, 08.00–09.40 | Ditolak karena waktunya sama persis | Sesuai | `SkenarioPrdTest::test_pengajuan_di_sekitar_jam_kuliah` |
| S02 | Pinjam A12, 09.30–10.30 | Ditolak karena beririsan 10 menit | Sesuai | Sama dengan S01 |
| S03 | Pinjam A12, 08.15–09.00 | Ditolak karena berada di dalam jam kuliah | Sesuai | Sama dengan S01 |
| S04 | Pinjam A12, 07.30–10.30 | Ditolak karena mencakup seluruh jam kuliah | Sesuai | Sama dengan S01 |
| S05 | Pinjam A12, 09.40–11.00 | Diterima karena kelas sudah selesai | Sesuai | Sama dengan S01 |
| S06 | Pinjam A13, 08.00–09.40 | Diterima karena ruangannya berbeda | Sesuai | Sama dengan S01 |
| S07 | Pindahkan kelas Senin pertama ke A13 | A12 kosong pada Senin pertama dan tetap terisi pada Senin berikutnya | Sesuai | `SkenarioPrdTest::test_kelas_yang_pindah_hanya_membebaskan_senin_pertama` |

### Akun, pengajuan, dan keputusan

| No. | Yang dicoba | Hasil yang diharapkan | Hasil | Bukti |
| --- | --- | --- | --- | --- |
| S08 | Mahasiswa membuka halaman admin. Admin membuat jadwal untuk kelas tanpa PJ | Mahasiswa ditolak. Jadwal tersimpan | Sesuai | `AuthenticationTest::test_role_limits_direct_access_to_internal_routes`, `TambahJadwalTest::test_kuliah_dihitung_50_menit_per_sks_dan_membuat_pertemuan_satu_semester` |
| S09 | Cari ruang untuk 45 orang dengan komputer. Ajukan peminjaman di waktu yang masih Menunggu | Hanya Laboratorium Big Data yang muncul. Status Menunggu belum mengunci ruang | Sesuai | `KetersediaanTest::test_filter_kapasitas_jenis_fasilitas_dan_status`, `PengajuanPeminjamanTest::test_hanya_peminjaman_disetujui_yang_menghalangi_pengajuan` |
| S10 | Dua admin menyetujui A14 pada jam yang sama | Hanya satu yang berhasil | Sesuai | `SkenarioPrdTest::test_target_demo_pertama` dan uji bersamaan di bagian 5 |
| S11 | Tolak pengajuan tanpa alasan, lalu dengan alasan | Hanya percobaan kedua yang berhasil. Alasannya hanya terbaca oleh pemohon | Sesuai | `PersetujuanPeminjamanTest::test_menolak_wajib_beralasan_dan_alasannya_terbaca_pemohon`, `NotifikasiTest::test_notifikasi_menuju_peminjaman_dan_hanya_milik_sendiri_yang_ditandai` |
| S12 | PJ mengubah kelasnya, praktikumnya, dan paralel lain | Kelas dan praktikumnya bisa diubah. Paralel lain ditolak | Sesuai | `PerpindahanPertemuanTest::test_hanya_pj_aktif_kelas_itu_yang_dapat_memindahkan`, `PerpindahanPertemuanTest::test_praktikum_memakai_jam_selesai_yang_diisi` |
| S13 | Setujui dan tolak perubahan permanen | Hanya persetujuan yang mengubah jadwal mulai tanggal efektif. Riwayat lama tetap ada | Sesuai | `PerubahanPermanenTest::test_persetujuan_memindahkan_pertemuan_mendatang_dan_menjaga_riwayat`, `PerubahanPermanenTest::test_penolakan_wajib_beralasan_dan_pj_dapat_mengusulkan_lagi` |
| S14 | Pinjam pada Minggu, Sabtu di ruang kelas, di luar jam buka, dengan durasi nol, dan di ruang nonaktif. Pinjam laboratorium kosong pada Sabtu | Semua ditolak kecuali laboratorium pada Sabtu | Sesuai | `PengajuanPeminjamanTest::test_isian_yang_melanggar_aturan_ditolak`, `PengajuanPeminjamanTest::test_sabtu_hanya_laboratorium_yang_bisa_diajukan`, `PengajuanPeminjamanTest::test_ruangan_nonaktif_ditolak`, `SkenarioPrdTest::test_durasi_nol_ditolak` |
| S15 | Setujui satu dari dua calon PJ. PJ berhenti dari satu kelas. Ganti semester | Calon lain ditolak otomatis. Kelas lain tetap dipegang. Semua tugas PJ berakhir saat semester berganti | Sesuai | `PenugasanPjTest::test_persetujuan_hanya_menolak_pesaing_di_kelas_yang_sama`, `PenugasanPjTest::test_mundur_satu_kelas_dan_pencabutan_tetap_menyimpan_riwayat`, `PenugasanPjTest::test_pergantian_semester_menjaga_riwayat_dan_aman_diulang` |
| S16 | PJ mengambil alih pinjaman tanpa surat, dengan dan tanpa konfirmasi | Hanya konfirmasi yang mengalihkan pinjaman dan mengirim notifikasi | Sesuai | `PerpindahanPertemuanTest::test_mengambil_alih_peminjaman_hanya_setelah_konfirmasi` |
| S17 | Admin memverifikasi surat saat peringatan masih terbuka di layar PJ | Konfirmasi PJ gagal. Jadwal dan pinjaman tidak berubah | Sesuai | `PerpindahanPertemuanTest::test_surat_yang_diverifikasi_saat_peringatan_terbuka_tetap_melindungi` |
| S18 | Batalkan semenit sebelum mulai, lalu tepat saat mulai. Tunggu pinjaman lain berakhir | Hanya yang pertama berhasil. Pinjaman yang berakhir menjadi Selesai | Sesuai | `PengajuanPeminjamanTest::test_pemohon_membatalkan_sebelum_jam_mulai`, `PengajuanPeminjamanTest::test_pembatalan_ditutup_saat_jam_mulai_tiba_atau_status_sudah_final`, `PengajuanPeminjamanTest::test_peminjaman_yang_berakhir_otomatis_ditandai_selesai_sekali_saja` |
| S19 | Nonaktifkan ruang yang masih punya kegiatan mendatang | Ditahan sampai semua kegiatannya ditangani | Sesuai | `RuanganAdminTest::test_pertemuan_mendatang_menahan_penonaktifan_dan_ditampilkan`, `RuanganAdminTest::test_hanya_peminjaman_disetujui_yang_menahan` |
| S20 | Aktivasi mahasiswa, akses dosen, serta jadwal manual dan Excel | Mahasiswa masuk setelah membuat kata sandi. Dosen hanya melihat jadwal. Kuliah 2 SKS berdurasi 100 menit. Jam praktikum mengikuti isian admin | Sesuai | `PasswordSetupTest::test_first_password_preserves_spaces_and_allows_login_only_after_activation`, `KalenderTest::test_akses_kalender_mengikuti_peran`, `TambahJadwalTest::test_praktikum_memakai_jam_selesai_manual_dan_mata_kuliah_praktikum`, `ImporJadwalTest::test_impor_membuat_jadwal_pertemuan_dan_log` |

## 5. Target mutu

| Target di PRD | Yang sudah diperiksa | Status |
| --- | --- | --- |
| Halaman dimuat paling lama 3 detik | Delapan halaman utama, masing-masing dibuka lima kali di laptop pengembang. Server menjawab dalam 55–332 milidetik | Terpenuhi di laptop. Di server online, 13 halaman admin terbuka dalam 318–661 milidetik dengan data sedikit |
| Dua persetujuan bersamaan tidak menghasilkan data ganda | Dua proses admin menyetujui 20 pasang peminjaman dan 20 pasang calon PJ pada saat yang sama di MariaDB. Setiap pasang menghasilkan tepat satu persetujuan | Terpenuhi |
| Izin akses, sesi, kata sandi, dan CSRF | AuthenticationTest, PasswordSetupTest, dan ProfilTest | Terpenuhi |
| Privasi peminjam | KalenderTest dan RiwayatTest | Terpenuhi |
| Tampilan ponsel | Lebar 320 sampai 430 piksel di browser bawaan alat pengembang, yang memakai mesin yang sama dengan Chrome. Alur peminjaman juga selesai di satu ponsel Android | Sebagian. Ulangi di ponsel lain dan halaman lainnya |
| Chrome, Firefox, dan Edge | Alur mahasiswa sudah dicoba di Chrome Android. Firefox dan Edge belum | Sebagian |
| HTTPS | Di Railway, alamat HTTP dialihkan ke HTTPS dan cookie sesi hanya dikirim lewat HTTPS | Terpenuhi |
| Minimal 80% peserta bisa meminjam tanpa bantuan | Menunggu UAT | Belum |

Waktu muat diukur dengan data uji yang sedikit dan tanpa jaringan internet. Angka laptop tidak sama dengan angka di server online. Setelah web tertidur, kunjungan pertama bisa lebih lama.

## 6. Temuan dan keputusan tim

| No. | Temuan | Perilaku sekarang | Yang perlu diputuskan |
| --- | --- | --- | --- |
| K1 | Mahasiswa yang lupa kata sandi | Admin menerbitkan tautan baru. Kata sandi lama berlaku sampai yang baru disimpan | Sudah diputuskan dan tertulis di FR-01 |
| K2 | Admin pertama di server online | Pengelola server membuatnya dengan perintah `php artisan admin:akun` | Sudah diputuskan dan tertulis di FR-01 |
| K3 | Identitas login admin | Nama pengguna bebas, maksimal 30 karakter tanpa spasi | Nama pengguna resmi Admin Prodi |
| K4 | Pengajuan PJ yang masih menunggu saat semester berganti | Otomatis dibatalkan dengan alasan "Semester berganti." | Setujui perilaku ini atau ubah |
| K5 | Jam selesai kuliah | Selalu dihitung 50 menit per SKS | Bolehkah admin mengubahnya dalam kondisi khusus? |

## 7. Menjalankan ulang pengujian

Jalankan dari folder `web/`. Tes memakai database dalam memori, jadi data di MariaDB tidak berubah.

```powershell
php artisan test
```

Untuk menjalankan satu kelompok tes, tambahkan nama berkasnya.

```powershell
php artisan test --filter=SkenarioPrdTest
```

Setelah memperbaiki bug, jalankan ulang semua tes. Perbarui tanggal dan jumlah tes di bagian 1 jika hasilnya akan dipakai di laporan.
