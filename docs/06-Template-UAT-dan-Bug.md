# Template UAT dan Pencatatan Bug

Gunakan dokumen ini saat pengguna mencoba aplikasi secara langsung. Hasil tes otomatis ada di [dokumen pengujian](05-Pengujian-Sistem.md). Semua kolom hasil di bawah masih kosong dan diisi saat pengujian berlangsung.

## 1. Persiapan UAT

- [ ] Siapkan aplikasi dengan data fiktif: satu semester aktif, beberapa kelas, dan jadwal di A12.
- [ ] Siapkan satu akun untuk setiap peserta. Jangan memakai kata sandi pribadi mereka.
- [ ] Minta persetujuan peserta sebelum merekam layar atau mengambil foto.
- [ ] Siapkan ponsel dan laptop. Catat perangkat dan browser yang dipakai.
- [ ] Beri pengenalan paling lama lima menit, lalu biarkan peserta mencoba sendiri.

Pencatat tidak menunjukkan tombol yang harus ditekan. Jika peserta bertanya, catat pertanyaannya dan tandai tugas itu sebagai **dibantu**.

## 2. Tugas untuk peserta

Bacakan tugasnya, bukan langkahnya. Kolom **Selesai jika** hanya untuk pencatat.

### Mahasiswa

| Kode | Tugas | Selesai jika |
| --- | --- | --- |
| M1 | Masuk ke aplikasi dengan akun yang diberikan. | Beranda mahasiswa terbuka. |
| M2 | Cari ruangan yang kosong besok pukul 13.00–15.00 untuk 45 orang. | Peserta menyebutkan ruangan yang tepat. |
| M3 | Pinjam ruangan itu untuk belajar kelompok. | Pengajuan muncul dengan status Menunggu. |
| M4 | Cari tahu apakah pengajuanmu sudah disetujui. | Peserta membuka notifikasi atau halaman Peminjaman. |
| M5 | Kamu batal memakai ruangan. Batalkan peminjamannya. | Status berubah menjadi Dibatalkan. |
| M6 | Ajukan diri menjadi PJ sebuah kelas. | Pengajuan PJ berstatus Menunggu. |

Jika besok hari Sabtu atau Minggu, ganti tanggal di M2 dengan hari Senin.

### PJ

| Kode | Tugas | Selesai jika |
| --- | --- | --- |
| P1 | Dosen berhalangan. Pindahkan satu pertemuan kelasmu ke hari lain. | Kalender menampilkan pertemuan di waktu baru. |
| P2 | Kembalikan pertemuan itu ke jadwal semula. | Pertemuan kembali ke waktu asal. |
| P3 | Usulkan perubahan jadwal sampai akhir semester. | Usulan berstatus Menunggu. |

### Admin Prodi

| Kode | Tugas | Selesai jika |
| --- | --- | --- |
| A1 | Setujui satu peminjaman dan tolak satu lainnya. | Kedua status berubah dan penolakan memiliki alasan. |
| A2 | Tambahkan jadwal kuliah baru di ruangan yang kosong. | Jadwal muncul di kalender. |
| A3 | Setujui seorang calon PJ. | Nama PJ muncul pada kelas tersebut. |
| A4 | Tambahkan akun mahasiswa baru. | Akun muncul di daftar mahasiswa. |
| A5 | Cari tahu siapa yang mengalihkan sebuah peminjaman. | Peserta menemukannya di Riwayat. |

### Dosen

| Kode | Tugas | Selesai jika |
| --- | --- | --- |
| D1 | Cari jadwal penggunaan A12 minggu ini. | Kalender mingguan A12 terbuka. |

## 3. Lembar hasil per peserta

Salin lembar ini untuk setiap peserta. Gunakan kode seperti M-01, bukan nama asli.

| Data | Isi |
| --- | --- |
| Kode peserta | |
| Peran | |
| Tanggal | |
| Perangkat dan browser | |
| Pencatat | |

| Kode tugas | Berhasil sendiri / Dibantu / Gagal | Waktu | Catatan |
| --- | --- | --- | --- |
| | | | |

Setelah semua tugas selesai, minta nilai 1 sampai 5. Nilai 1 berarti sangat tidak setuju dan 5 berarti sangat setuju.

| Pernyataan | Nilai |
| --- | --- |
| Aplikasinya mudah dipahami saat pertama kali dipakai. | |
| Tulisan dan tombolnya jelas. | |
| Saya tahu apa yang terjadi setelah menekan tombol. | |
| Tampilannya nyaman di perangkat saya. | |
| Saya mau memakai aplikasi ini untuk meminjam ruangan. | |

Tutup dengan dua pertanyaan: bagian mana yang paling membingungkan, dan apa yang ingin diubah?

## 4. Rekap UAT

| Ukuran | Cara menghitung | Target | Hasil |
| --- | --- | --- | --- |
| Meminjam tanpa bantuan | Peserta mahasiswa yang berhasil sendiri di M3 ÷ seluruh peserta mahasiswa × 100% | Minimal 80% | |
| Tugas selesai tanpa bantuan | Seluruh tugas yang berhasil sendiri ÷ seluruh tugas yang dicoba × 100% | Tentukan bersama tim | |
| Nilai rata-rata | Jumlah nilai ÷ banyaknya jawaban | Tentukan bersama tim | |

**Kesimpulan:** Diterima / Diterima dengan perbaikan / Belum diterima

**Disetujui oleh:** ______________________ **Tanggal:** ______________

## 5. Pencatatan bug

Buat satu GitHub Issue untuk setiap bug, lalu masukkan ringkasannya ke daftar ini.

| No. | Tanggal | Masalah | FR | Tingkat | Issue | Status | Diuji ulang oleh |
| --- | --- | --- | --- | --- | --- | --- | --- |
| B01 | | | | | | | |

| Tingkat | Arti | Contoh |
| --- | --- | --- |
| Kritis | Data salah, bocor, atau aplikasi tidak bisa dipakai | Dua peminjaman disetujui di ruangan dan jam yang sama |
| Tinggi | Fitur utama gagal dan tidak ada cara lain | Mahasiswa tidak bisa mengirim pengajuan |
| Sedang | Fitur terganggu, tetapi masih ada cara lain | Filter ruangan tidak berfungsi |
| Rendah | Gangguan tampilan atau tulisan | Gambar terpotong di ponsel |

Status yang dipakai: **Baru**, **Dikerjakan**, **Menunggu uji ulang**, **Selesai**, atau **Tidak diperbaiki** beserta alasannya.

### Isi laporan bug

```markdown
**Masalah**
Apa yang terjadi?

**Langkah untuk mengulangi**
1.
2.
3.

**Yang seharusnya terjadi**

**Perangkat, browser, dan peran akun**

**Tingkat dan FR terkait**

**Screenshot**
Tutupi nama, NIM, email, dan tautan kata sandi.
```

Bug ditutup setelah langkah yang sama diulang dan masalahnya tidak muncul lagi. Jika memungkinkan, tambahkan tes otomatis agar masalah itu tidak kembali.
