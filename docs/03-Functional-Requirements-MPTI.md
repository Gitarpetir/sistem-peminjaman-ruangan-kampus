# Kebutuhan Fungsional Sistem Peminjaman Ruangan Kampus

**Kelompok 4 · Manajemen Proyek TI · Fakultas Teknik ULM Banjarmasin**

Aplikasi ini mengatur penggunaan ruangan di **Program Studi S1 Teknologi Informasi, Fakultas Teknik ULM**. Aplikasi tidak mengelola KRS, daftar peserta kelas, atau dosen pengampu mata kuliah. Tidak ada integrasi dengan SIMARI.

**Panduan untuk tim dan AI** — Baca FR-01 untuk memahami hak akses, lalu baca bagian fitur yang dikerjakan. Untuk fitur yang memakai ruangan, ikuti juga aturan bentrok di FR-11. Jika ada aturan yang belum jelas, tanyakan kepada tim sebelum menambahkan fitur atau batasan baru.

<!-- Acuan awal adalah Tugas Lanjutan UTS, bagian 3.1, Tabel 5. Jika berbeda dengan proposal UTS, gunakan Tugas Lanjutan UTS. Catat revisi hak akses, penugasan PJ, data ruangan, jam operasional, dan peminjaman umum dalam usulan perubahan UAS. -->

## A. Akses dan informasi ruangan

### FR-01 — Login dan hak akses

**Aktor** — Mahasiswa, Dosen, dan Admin Program Studi (Admin Prodi)

Semua pengguna harus login untuk melihat jadwal dan menggunakan fitur aplikasi. Admin Prodi menyiapkan akun mahasiswa dan dosen. Pengguna tidak bisa mendaftar sendiri.

#### Bagaimana pengguna mendapatkan akun?

- **Mahasiswa** menggunakan NIM sebagai username. Admin mengelola data per angkatan yang memuat NIM unik, nama, email, dan profil mahasiswa. Admin dapat menambahkan akun satu per satu atau mengimpor data mahasiswa melalui Excel.
- **Dosen** menggunakan NIP sebagai username. Admin membuat akun dengan NIP unik dan memberikan kata sandi langsung kepada masing-masing dosen. Dosen bisa langsung login tanpa perlu mengatur ulang kata sandi.
- **Admin Prodi** masuk dengan akun admin yang sudah disiapkan. Pengelola server membuat akun pertama atau mengganti kata sandi admin yang lupa lewat perintah `php artisan admin:akun`.

#### Bagaimana admin mengimpor akun mahasiswa?

1. Admin Prodi dengan akun aktif mengunduh template Excel `.xlsx`. Urutan kolomnya adalah **NIM**, **Nama**, **Email**, dan **Angkatan**. Pertahankan format teks pada kolom NIM agar angka nol di depan tetap tersimpan.
2. Admin mengisi satu baris per mahasiswa, lalu mengunggah berkas. Sistem melewati baris kosong. Setiap baris yang berisi data harus memiliki keempat nilai. Sistem menolak formula, alamat email yang tidak valid, dan angkatan yang bukan bilangan bulat.
3. Sistem memeriksa apakah NIM atau email berulang dalam berkas atau sudah dipakai oleh akun yang ada. Jika ada kesalahan data, sistem menunjukkan nomor baris, kolom, dan alasannya. **Jika satu baris gagal, seluruh impor dibatalkan.** Admin memperbaiki berkas lalu mengunggahnya kembali.
4. Jika semua baris berhasil, sistem menyimpan akun dan profil mahasiswa baru tanpa menimpa akun lama. Kata sandi awal masih kosong. Admin menerbitkan tautan aktivasi secara terpisah setelah impor.

Lihat [panduan impor mahasiswa dan ekspor tautan aktivasi](Impor-Mahasiswa.md) untuk batas ukuran berkas, jumlah baris, dan aturan setiap kolom.

#### Bagaimana mahasiswa mengatur kata sandi?

Admin menerbitkan tautan untuk satu mahasiswa atau sekaligus untuk satu angkatan. Tautan per angkatan hanya untuk mahasiswa dengan akun aktif yang belum membuat kata sandi. Setiap mahasiswa mendapat tautan berbeda yang berlaku selama **24 jam** sejak diterbitkan.

Saat menerbitkan tautan, hanya admin yang bisa mengunduh rekap Excel berisi **NIM**, **Nama**, **Tautan Atur Kata Sandi**, dan **Status**. Admin mengirimkan tautan milik masing-masing mahasiswa secara pribadi. File rekap tetap dipegang admin.

Mahasiswa membuka tautan untuk membuat dan mengonfirmasi kata sandinya. Tautan hanya dapat digunakan sekali dan baru dianggap terpakai setelah kata sandi berhasil disimpan. Penerbitan ulang mencabut tautan lama. Jika pembuatan rekap gagal, sistem membatalkan penerbitan sehingga tautan lama yang masih berlaku tetap dapat digunakan.

**Jika mahasiswa lupa kata sandi** — Mahasiswa menghubungi Admin Prodi. Admin memastikan identitasnya, lalu menerbitkan tautan baru untuk akun itu dengan aturan yang sama. Kata sandi lama tetap berlaku sampai mahasiswa menyimpan yang baru. Setelah itu, semua perangkat yang masih masuk dengan kata sandi lama otomatis keluar. Jika mahasiswa mengganti sendiri kata sandinya di Profil, tautan yang belum dipakai dicabut. Penerbitan tautan dan penggantian kata sandi tercatat di riwayat tanpa memuat tautan atau kata sandinya.

#### Apa yang boleh dilakukan setelah login?

| Pengguna | Hak akses |
| --- | --- |
| Mahasiswa | Melihat seluruh jadwal TI lintas angkatan, mencari ruangan, mengecek ketersediaan, mengajukan peminjaman, memantau dan membatalkan peminjaman sendiri sesuai FR-09, dan mengajukan diri sebagai PJ. |
| Mahasiswa yang menjadi PJ | Tetap memiliki hak mahasiswa. Hanya untuk kelas yang dipegangnya, PJ bisa mengubah jadwal satu pertemuan dan mengajukan perubahan permanen kepada admin. |
| Dosen | Hanya melihat jadwal dan perubahannya. Dosen tidak bisa meminjam ruangan, mengubah jadwal, atau menyetujui pengajuan. |
| Admin Prodi | Mengelola akun, semester, kelas, PJ, ruangan, dan jadwal utama. Admin juga memproses pengajuan, memverifikasi surat, dan melihat riwayat. |

**Tampilan mahasiswa dan PJ** — Semua mahasiswa mendapat menu **Peminjaman Ruangan** untuk keperluan umum, termasuk di luar mata kuliah. Saat mahasiswa memiliki penugasan PJ aktif, sistem juga menampilkan **Mata Kuliah Saya** untuk mengelola jadwal kuliah dan praktikum kelasnya (FR-05). Setelah penugasan terakhir berakhir, menu khusus PJ hilang. Mahasiswa tetap bisa meminjam ruangan dan melihat riwayatnya.

Sebelum login, pengguna hanya bisa membuka halaman masuk dan mengatur kata sandi melalui tautan yang valid. Jika identitas atau kata sandi salah, sistem menolak login. Sistem memeriksa izin saat pengguna membuka halaman atau mengirim formulir, termasuk lewat URL langsung. Setelah logout, pengguna harus login kembali.

#### Bagaimana mahasiswa menjadi PJ?

Penanggung jawab mata kuliah (PJ) tetap memakai akun mahasiswa yang sama. Satu mahasiswa boleh menjadi PJ beberapa mata kuliah sekaligus. Setiap kelas hanya boleh memiliki **satu PJ aktif per semester**, termasuk saat dua persetujuan diproses bersamaan.

1. Admin membuat kelas reguler atau paralel untuk semester tersebut. Hanya admin yang bisa membuat kelas.
2. Mahasiswa memilih kelas yang belum memiliki PJ dan mengajukan diri. Statusnya **Menunggu**. Sistem tidak membatasi angkatan atau memeriksa KRS.
3. Beberapa mahasiswa boleh mengajukan kelas yang sama. Selama masih menunggu, mahasiswa bisa memilih **Batalkan Pengajuan**. Pengajuan yang dibatalkan tidak bisa disetujui.
4. Admin bisa menolak pengajuan atau menyetujui satu mahasiswa. Setelah satu orang disetujui, sistem otomatis menolak pengajuan lain yang masih menunggu untuk kelas dan semester yang sama.

**Contoh** — Pemrograman Mobile Paralel 1 dan Paralel 2 masing-masing bisa memiliki satu PJ. PJ Paralel 1 tidak bisa mengubah jadwal Paralel 2, kecuali ia juga disetujui sebagai PJ di kelas itu.

#### Kapan hak PJ berakhir?

- **Mahasiswa mengundurkan diri.** PJ memilih kelas, menekan **Berhenti sebagai PJ**, lalu mengonfirmasi. Hak PJ untuk kelas itu langsung berakhir tanpa menunggu persetujuan admin.
- **Admin mencabut penugasan.** Mahasiswa bisa melaporkan penugasan yang keliru melalui **Kontak Admin** di aplikasi. Setelah memeriksa laporan, admin bisa langsung mencabut hak PJ yang bersangkutan.
- **Semester berganti.** Saat admin mengaktifkan semester baru, semua penugasan PJ semester sebelumnya berakhir. Mahasiswa perlu mengajukan diri kembali. Akun, mata kuliah, ruangan, jadwal lama, dan riwayat tetap tersimpan.

Jika PJ berhenti atau dicabut saat semester masih berjalan, kelas kembali terbuka untuk pengajuan. Jika mahasiswa memegang tiga kelas dan berhenti dari satu kelas, ia tetap menjadi PJ di dua kelas lainnya.

Admin bisa melihat riwayat pengajuan, pembatalan, keputusan, pengunduran diri, pencabutan, dan berakhirnya penugasan. Setiap catatan memuat waktu, pelaku, mahasiswa terkait, kelas, semester, serta status sebelum dan sesudah tindakan.

**Masih perlu keputusan tim** — Identitas login admin dan cara menangani pengajuan PJ yang masih menunggu saat semester berganti.

### FR-02 — Informasi ruangan

**Aktor** — Mahasiswa (termasuk PJ) dan Admin Prodi

Pengguna membuka **Daftar Ruangan** untuk mencari ruang yang sesuai dengan jumlah peserta dan fasilitas yang dibutuhkan. Setelah memilih ruang, pengguna bisa melihat jadwal dan mengecek waktu yang tersedia.

#### Ruangan apa saja yang tersedia?

Gunakan delapan ruangan berikut sebagai data awal aplikasi. A1–A11 tidak dimasukkan. Ruang baca dapat digunakan mahasiswa secara gratis di luar aplikasi.

| Ruangan | Jenis | Kapasitas (orang) | Komputer (unit) |
| --- | --- | ---: | ---: |
| A12 | Ruang kelas | 40 | 0 |
| A13 | Ruang kelas | 40 | 0 |
| A14 | Ruang kelas | 75 | 0 |
| A15 | Ruang kelas | 40 | 0 |
| A16 | Ruang kelas | 40 | 0 |
| Laboratorium Big Data | Laboratorium | 50 | 50 |
| Laboratorium Manajemen Teknologi Informasi | Laboratorium | 40 | 40 |
| Laboratorium Komputer Dasar | Laboratorium | 40 | 40 |
| **Total** | **8 ruangan** | **365** | **130** |

- **A12–A16** masing-masing memiliki TV, AC, kursi lipat, meja dosen, dan papan tulis. Tidak ada komputer di ruang kelas.
- **Ketiga laboratorium** memiliki satu komputer per tempat duduk dan dapat digunakan untuk semua mata kuliah maupun praktikum. Fasilitas lain belum dikonfirmasi. Jangan menyalin daftar fasilitas ruang kelas ke laboratorium.

#### Bagaimana pengguna mencari ruangan?

- Cari berdasarkan nama atau kode yang tersedia, lalu saring berdasarkan jenis, kapasitas minimum, dan fasilitas. Hasil harus memenuhi seluruh filter yang dipilih.
- Setiap kartu menampilkan nama atau kode, jenis, kapasitas, fasilitas utama, dan status **Aktif** atau **Nonaktif**. **Lihat Detail** menampilkan seluruh fasilitas yang tercatat beserta jumlah komputer.
- **Lihat Jadwal** membuka jadwal ruangan tersebut (FR-03). **Cek Ketersediaan** membuka kalender untuk ruangan yang sama (FR-04).
- Semua ruangan berada di satu gedung. Lokasi, gedung, lantai, dan foto tidak perlu ditampilkan atau dijadikan filter pada versi ini.

**Contoh** — Jika pengguna mencari ruang untuk minimal 45 orang, hasilnya A14 dan Laboratorium Big Data. Jika pengguna juga memilih fasilitas komputer, hanya Laboratorium Big Data yang sesuai. Pengguna masih perlu mengecek jadwal untuk mengetahui apakah ruang itu kosong.

#### Kapan ruangan bisa digunakan?

Semua waktu menggunakan WITA. Status **Aktif** berarti ruangan dapat digunakan sesuai aturan berikut. Ketersediaan pada jam tertentu bergantung pada jadwal yang sudah tercatat.

| Hari | Ruang kelas A12–A16 | Ketiga laboratorium |
| --- | --- | --- |
| Senin–Jumat | 06.00–18.00 | 06.00–18.00 |
| Sabtu | Khusus mahasiswa magister | 06.00–18.00 |
| Minggu | Tutup | Tutup |

Setiap Sabtu, A12–A16 tetap muncul di daftar. Sistem otomatis memblokir seluruh hari tersebut untuk TI dan menampilkan keterangan **“Ruangan digunakan untuk perkuliahan mahasiswa magister.”** Admin tidak perlu memblokirnya setiap minggu atau memasukkan data mahasiswa magister beserta jadwalnya. Status aktif ruangan tetap sama.

### FR-03 — Jadwal penggunaan ruangan

**Aktor** — Semua pengguna yang sudah login

Semua pengguna dapat melihat jadwal TI lintas angkatan. Kalender menampilkan jadwal yang berlaku pada tanggal pilihan, termasuk perpindahan pertemuan dan peminjaman yang sudah disetujui. Dosen hanya memiliki akses untuk melihat jadwal.

#### Bagaimana pengguna membaca jadwal?

- Saat halaman dibuka, tampilkan jadwal **hari ini untuk seluruh ruangan**. Pengguna bisa beralih ke tampilan mingguan atau bulanan.
- Pengguna dapat menyaring jadwal berdasarkan tanggal, ruangan, mata kuliah, dan jenis kegiatan. Filter **Mata Kuliah Saya** menampilkan kuliah dan praktikum dari kelas yang dipegang PJ aktif.
- Saat pengguna memilih pertemuan, tampilkan mata kuliah, kelas atau paralel, nama PJ jika sudah ada, jenis kegiatan, ruangan, tanggal, jam mulai dan selesai dalam WITA, serta keterangan perubahan jika ada.
- Untuk peminjaman umum, kalender bersama hanya menampilkan **Peminjaman Ruangan**, ruangan, tanggal, dan waktu. Hanya pemohon dan Admin Prodi yang dapat melihat identitas peminjam dan keperluannya.

**Panduan tampilan** — Gunakan kalender seperti Google Calendar. Usulan warna awal adalah biru untuk kuliah, ungu untuk praktikum, oranye untuk perubahan sementara, kuning untuk peminjaman yang disetujui, hijau untuk waktu kosong, dan abu-abu untuk waktu yang diblokir. Sertakan label agar pengguna tetap bisa membedakan kegiatan tanpa mengandalkan warna. Tim frontend boleh menyesuaikan warna dan tata letak selama informasi, filter, dan hak akses tetap tersedia sesuai peran.

### FR-04 — Ketersediaan ruangan

**Aktor** — Mahasiswa (termasuk PJ) dan Admin Prodi

Pengguna yang sudah tahu waktu kegiatannya dapat mencari ruangan kosong tanpa membuka jadwal setiap ruang satu per satu.

1. Pilih tanggal, jam mulai, dan jam selesai dalam WITA. Pengguna dapat memasukkan jam dan menit, misalnya 08.00–09.40. Kapasitas minimum dan jenis ruangan dapat digunakan sebagai filter tambahan.
2. Sistem hanya menampilkan ruangan aktif yang tersedia **sepanjang waktu yang diminta**. Kalender membedakan waktu kosong, terisi, dan diblokir. Pengajuan berstatus **Menunggu** belum mengunci ruangan.
3. Mahasiswa dapat memilih **Ajukan Peminjaman**. Sistem mengisi ruangan, tanggal, dan waktu di formulir FR-09. PJ yang mencari ruang pengganti untuk kelasnya melanjutkan melalui FR-06 atau FR-07.
4. Sistem memeriksa ulang ketersediaan saat pengajuan dikirim dan saat admin menyetujuinya. Aturan bentrok mengikuti FR-11.

**Khusus saat PJ memindahkan satu pertemuan** — Peminjaman yang sudah disetujui tetap ditampilkan sebagai terisi. Jika PJ memilih waktu tersebut melalui FR-06, sistem memeriksa perlindungan surat sesuai FR-11. Pilihan untuk mengambil alih tidak muncul pada formulir peminjaman umum.

Ikuti jam operasional FR-02. Hari Minggu tidak dapat dipilih untuk peminjaman. Tidak ada fitur untuk menetapkan tanggal merah, libur semester, atau hari libur khusus. Sistem tidak memblokir tanggal merah secara otomatis.

**Contoh** — Pada Sabtu pukul 10.00–12.00, A14 diblokir untuk TI. Laboratorium Big Data dapat dipilih jika aktif dan kosong selama dua jam tersebut. Jika ada praktikum mulai pukul 11.30, laboratorium itu tidak muncul dalam hasil pencarian.

## B. Pengelolaan jadwal perkuliahan

### FR-05 — Pengelolaan jadwal utama

**Aktor** — Admin Prodi

#### Bagaimana admin menyusun jadwal satu semester?

1. Admin membuat semester akademik dengan tahun akademik, jenis semester (ganjil atau genap), tanggal mulai, tanggal selesai, dan status aktif.
2. Admin memilih mata kuliah, kelas reguler atau paralel, jenis kegiatan (kuliah atau praktikum), ruangan, hari, dan jam mulai. Cara menentukan jam selesai mengikuti jenis kegiatan.
3. Sistem memeriksa setiap tanggal pertemuan sesuai FR-11 sebelum menyimpan jadwal. Satu jadwal rutin berlaku setiap minggu pada hari yang dipilih selama rentang semester. Admin tidak perlu memasukkan setiap pertemuan secara terpisah.
4. Admin dapat memperbarui jadwal utama atau menghapus jadwal mendatang. Riwayat pertemuan yang sudah berlangsung tetap tersimpan.

**Cara memasukkan data** — Prioritaskan formulir manual untuk satu jadwal. Sediakan juga pilihan mengunduh template Excel dan mengimpor beberapa jadwal sekaligus. Setiap baris mewakili satu jadwal rutin. Keduanya mengikuti aturan durasi dan pemeriksaan bentrok yang sama. Data tidak diambil langsung dari SIMARI.

#### Bagaimana jam selesai ditentukan?

| Jenis kegiatan | Waktu reguler (WITA) | Cara menentukan jam selesai |
| --- | --- | --- |
| Perkuliahan | 08.00–16.00 | Sistem menambahkan 50 menit untuk setiap SKS ke jam mulai. |
| Praktikum | 16.00–18.00 | Admin memasukkan jam mulai dan selesai secara manual sesuai kebutuhan praktikum. Jumlah SKS tidak menentukan durasinya. |

- **Contoh kuliah** — Mata kuliah 3 SKS yang dimulai pukul 08.00 berlangsung 150 menit dan selesai pukul 10.30. Gunakan jumlah SKS perkuliahan tanpa menjumlahkan SKS praktikum.
- **Contoh praktikum** — Praktikum 1 SKS dapat berlangsung pukul 16.00–18.00. Praktikum boleh dimajukan ke 10.00–12.00 jika ruangan tersedia dan memenuhi jam operasional FR-02.

**Masih perlu keputusan tim** — Apakah admin boleh mengubah jam selesai perkuliahan yang dihitung otomatis dalam kondisi khusus? Sampai ada keputusan, gunakan hasil perhitungan SKS sebagai acuan.

#### Siapa PJ praktikum?

Satu penugasan PJ berlaku untuk perkuliahan dan praktikum pada mata kuliah, kelas atau paralel, dan semester yang sama. Misalnya, PJ Pemrograman I Paralel 1 otomatis menjadi PJ Praktikum Pemrograman I Paralel 1. Ia tidak perlu mengajukan diri dua kali. Asisten praktikum tidak memerlukan akun khusus.

Admin dapat menyimpan jadwal walaupun posisi PJ masih kosong. Ketika admin menyetujui pengajuan PJ, sistem menampilkan nama PJ pada kedua jadwal. Jika penugasan berakhir, hak mengelola keduanya ikut berakhir sesuai FR-01.

### FR-06 — Perubahan jadwal sementara

**Aktor** — PJ aktif untuk kelas yang dipilih

PJ dapat memindahkan **satu pertemuan** kuliah atau praktikum tanpa persetujuan admin. PJ mengikuti arahan dosen untuk kuliah dan berkoordinasi dengan asisten untuk praktikum.

1. Di **Mata Kuliah Saya**, PJ memilih kelas, jenis kegiatan, dan pertemuan asal, lalu menekan **Ubah Jadwal Sementara**.
2. PJ mengubah ruangan, tanggal, waktu, atau kombinasinya dan mengisi alasan. Perpindahan boleh mendadak, termasuk beberapa menit sebelum kelas. Pertemuan boleh dipindah ke minggu berikutnya selama masih dalam semester aktif.
3. Sistem memeriksa hak PJ, durasi (FR-05), dan bentrok (FR-11). Jika tujuan terisi peminjaman umum, ikuti aturan pengambilalihan di bawah.
4. Setelah perubahan berhasil, kalender membebaskan waktu asal dan menampilkan pertemuan pengganti. Pertemuan lain tetap mengikuti jadwal utama. Jika perpindahan gagal, jadwal asal tetap berlaku.

**Jika ruangan sudah dipinjam mahasiswa**

- **Tanpa surat terverifikasi** — Sistem memberi tahu PJ bahwa peminjaman akan dibatalkan untuk keperluan kelas. PJ bisa memilih **Kembali** atau **Konfirmasi Perubahan**. Hanya setelah konfirmasi berhasil, status peminjaman menjadi **Dialihkan** dan peminjam menerima notifikasi. Identitas dan keperluan peminjam tetap privat.
- **Dengan surat terverifikasi** — Sistem menolak pengambilalihan. PJ memilih waktu atau ruang lain, atau berkoordinasi dengan dosen dan admin. PJ tidak dapat mengubah status surat.

**Contoh** — PJ ingin memindahkan kuliah ke A14 pukul 13.00–15.00. Jika ada peminjaman biasa dan PJ memilih **Kembali**, peminjaman dan jadwal kuliah tidak berubah. Jika admin memverifikasi surat saat peringatan masih terbuka, sistem menolak pengambilalihan ketika PJ mengonfirmasi.

**Koreksi perpindahan** — PJ dapat mengembalikan pertemuan ke jadwal asal melalui **Batalkan Perubahan** jika waktu dan ruangan asal masih tersedia. Jika belum ada jadwal pengganti, pertemuan tetap tercatat. Tidak ada fitur **Batalkan Pertemuan**.

### FR-07 — Pengajuan perubahan jadwal permanen

**Aktor** — PJ aktif untuk kelas yang dipilih

Perubahan permanen berlaku mulai tanggal yang dipilih sampai akhir semester. PJ memilih jadwal kuliah atau praktikum. Sistem menampilkan nama dan NIM PJ, mata kuliah, kelas, dan jadwal lama. PJ mengisi ruangan, hari, waktu baru, tanggal mulai berlaku, dan alasan perubahan.

Sistem memeriksa seluruh tanggal terdampak sesuai FR-11. Pengajuan yang valid berstatus **Menunggu** dan dapat dibatalkan oleh PJ sebelum admin memutuskan. Jadwal lama tetap berlaku dan waktu baru belum dipesan. Perubahan permanen selalu memerlukan persetujuan Admin Prodi.

### FR-08 — Keputusan perubahan jadwal permanen

**Aktor** — Admin Prodi

Admin membandingkan jadwal lama dan usulan, memeriksa identitas PJ serta alasannya, lalu mengambil keputusan.

- **Setujui** — Sistem memeriksa ulang seluruh pertemuan yang akan berubah. Jika valid, waktu lama dibebaskan dan jadwal baru berlaku sejak tanggal efektif untuk pertemuan mendatang. Riwayat pertemuan yang sudah berlangsung tetap utuh.
- **Tolak** — Admin wajib mengisi alasan. Jadwal lama tetap berlaku. PJ dapat membaca alasan dan mengajukan usulan baru.

Pertemuan yang sudah dipindahkan sementara tetap mengikuti pengecualian tersebut. Jangan membuat pertemuan ganda. Jika muncul bentrok, sistem menunjukkan tanggal dan ruangan yang bermasalah sebelum persetujuan dapat dilanjutkan. Keputusan admin masuk ke notifikasi PJ.

## C. Peminjaman dan validasi bentrok

### FR-09 — Pengajuan peminjaman ruangan

**Aktor** — Mahasiswa, termasuk PJ

Semua mahasiswa dapat mengajukan peminjaman umum tanpa memilih mata kuliah. Untuk memindahkan kelas yang sudah terjadwal, PJ menggunakan FR-06 atau FR-07.

1. Sistem mengisi nama dan NIM dari akun mahasiswa yang sedang login.
2. Mahasiswa memilih ruangan, tanggal, jam mulai, dan jam selesai, lalu menuliskan keperluan. Tidak ada batas minimal waktu pengajuan. Seluruh durasi harus berada dalam jam operasional FR-02.
3. Sistem memeriksa kelengkapan dan ketersediaan sesuai FR-11. Pengajuan yang valid berstatus **Menunggu** dan belum mengunci ruangan.

**Pembatalan mandiri** — Sebelum jam mulai, mahasiswa dapat membatalkan peminjaman miliknya yang masih **Menunggu** atau sudah **Disetujui**. Status berubah menjadi **Dibatalkan**. Jika sebelumnya disetujui, sistem langsung membebaskan waktu tersebut. Saat jam mulai tiba, pembatalan mandiri ditutup.

Peminjaman atas nama HMTI diurus langsung ke prodi di luar aplikasi. HMTI tidak memiliki akun atau menu khusus.

### FR-10 — Pemrosesan pengajuan peminjaman

**Aktor** — Admin Prodi

Admin melihat identitas pemohon, ruangan, waktu, dan keperluan. Jika ada permintaan yang beririsan, sistem memberi peringatan. Admin menilai kelayakan berdasarkan keperluan dan kebijakan prodi.

- **Setujui** — Admin memilih persetujuan dengan atau tanpa surat resmi. Setelah pemeriksaan ulang berhasil, sistem memasukkan peminjaman ke kalender.
- **Tolak** — Admin wajib menulis alasan yang dapat dibaca pemohon. Pengajuan tidak mengisi kalender.
- **Batalkan** — Admin dapat membatalkan peminjaman yang sudah disetujui dengan mencantumkan alasan. Sistem membebaskan waktu dan memberi tahu peminjam.

**Verifikasi surat** — Hanya Admin Prodi yang dapat menetapkan atau memperbarui status surat, termasuk jika surat disusulkan setelah persetujuan. Admin memeriksa surat dari Ketua Program Studi di luar aplikasi. Sistem menyimpan status verifikasi, admin yang memeriksa, dan waktu pemeriksaan. Peminjaman dengan surat terverifikasi dilindungi dari pengambilalihan oleh PJ. Tidak ada fitur unggah surat.

Surat tidak wajib untuk setiap kegiatan. Jika diperlukan, admin dapat memberikan alasan penolakan seperti berikut.

> Untuk kegiatan ini, silakan ajukan surat peminjaman ruangan yang ditandatangani Ketua Program Studi. Hubungi Admin Prodi untuk proses selanjutnya.

### FR-11 — Validasi bentrok jadwal

**Aktor** — Sistem

Pemeriksaan berlaku saat menyimpan jadwal utama, memindahkan pertemuan, mengajukan peminjaman atau perubahan, dan memberi persetujuan. Sistem tetap memeriksa izin serta jadwal saat menerima permintaan langsung di luar kalender.

- Gunakan ruangan aktif dan periksa setiap tanggal sesuai FR-02, termasuk untuk jadwal berulang. Jam penggunaan 06.00–18.00 WITA. Sabtu hanya laboratorium yang tersedia dan Minggu tutup.
- Jam selesai harus lebih akhir dari jam mulai. Gunakan jam dan menit tanpa pembulatan. Durasi kuliah dan praktikum mengikuti FR-05.
- Untuk ruangan dan tanggal yang sama, dua kegiatan bentrok jika `mulai_baru < selesai_lama` dan `selesai_baru > mulai_lama`. Jika kelas berakhir pukul 10.30, kegiatan berikutnya boleh mulai pukul 10.30.
- Gunakan jadwal yang benar-benar berlaku. Saat memindahkan pertemuan, abaikan hanya pertemuan asal yang sedang diganti. Periksa seluruh kegiatan lain yang beririsan.

| Kondisi waktu tujuan | Keputusan sistem |
| --- | --- |
| Kosong dan memenuhi aturan operasional | Lanjutkan sesuai alur pengajuan atau perubahan. |
| Kuliah atau praktikum lain, termasuk yang sudah dipindahkan | Tolak karena bentrok. |
| Pengajuan masih menunggu | Waktu belum terkunci. Beri peringatan kepada admin jika pengajuan beririsan. |
| Peminjaman disetujui tanpa surat terverifikasi | Waktu terisi. Hanya perpindahan sementara oleh PJ aktif yang dapat mengambil alih setelah konfirmasi FR-06. |
| Peminjaman disetujui dengan surat terverifikasi | Blokir pengambilalihan oleh PJ. |
| Pengajuan ditolak, dibatalkan, atau dialihkan | Pengajuan lama tidak mengunci waktu. Untuk pengalihan, jadwal kelas pengganti yang berlaku. |

**Saat menyimpan** — Periksa ulang seluruh bentrok dan status surat terbaru. Dua persetujuan bersamaan tidak boleh menghasilkan pemesanan ganda. Simpan perpindahan kelas dan pengalihan peminjaman dalam satu transaksi. Jika ada satu bentrok yang tidak dapat diatasi, pertahankan seluruh jadwal sebelumnya. Kirim notifikasi hanya setelah perubahan berhasil.

## D. Status dan riwayat

### FR-12 — Pemantauan status dan notifikasi

**Aktor** — Pemohon dan Admin Prodi sesuai kewenangan

Pemohon dapat melihat perkembangan pengajuannya sendiri. Admin dapat memantau pengajuan yang dikelolanya.

| Status peminjaman umum | Arti |
| --- | --- |
| Menunggu | Admin belum mengambil keputusan. |
| Disetujui | Ruangan sudah dipesan untuk waktu yang diajukan. |
| Ditolak | Admin menolak pengajuan dan menyampaikan alasannya. |
| Dibatalkan | Pemohon atau admin membatalkan peminjaman. Sistem menampilkan pihak yang membatalkan dan alasan jika pembatalan dilakukan admin. |
| Dialihkan | PJ mengambil alih waktu untuk kuliah atau praktikum. Peminjam kehilangan jadwal tersebut dan tidak otomatis mendapat ruangan pengganti. |
| Selesai | Sistem otomatis mengubah peminjaman yang masih berstatus **Disetujui** ketika waktu penggunaan berakhir. |

Untuk perubahan jadwal permanen, PJ dapat melihat status **Menunggu**, **Disetujui**, **Ditolak**, atau **Dibatalkan**. Alasan penolakan dapat dibaca oleh PJ. Status **Selesai** dan **Dialihkan** hanya berlaku untuk peminjaman umum.

**Notifikasi** — Ikon lonceng di aplikasi menampilkan perubahan status kepada pemohon, termasuk keputusan admin, pembatalan, dan pengalihan. Cantumkan ruangan, tanggal, jam, status baru, serta alasan yang relevan. Versi ini tidak mengirim notifikasi melalui WhatsApp atau email.

**Pembaruan otomatis** — Halaman yang sedang dilihat mengikuti perubahan data dalam beberapa detik tanpa dimuat ulang, termasuk lonceng, status pengajuan, jadwal, dan ketersediaan ruangan. Isian formulir yang belum dikirim dan popup yang sedang terbuka tidak diubah. Pemeriksaan bentrok saat menyimpan tetap menjadi penentu.

**Contoh notifikasi pengalihan**

> Peminjaman A14 pada 21 Desember pukul 13.00–15.00 WITA dialihkan untuk perkuliahan. Silakan pilih ruangan atau waktu lain jika masih diperlukan.

### FR-13 — Riwayat penggunaan dan aktivitas

**Aktor** — Mahasiswa, PJ, dan Admin Prodi sesuai kewenangan

| Pengguna | Riwayat yang dapat dilihat |
| --- | --- |
| Mahasiswa | Peminjaman dan pengajuan PJ miliknya, termasuk keputusan, pembatalan, pengalihan, dan alasannya. |
| PJ | Seluruh riwayatnya sebagai mahasiswa serta perubahan jadwal yang pernah dilakukannya. |
| Admin Prodi | Seluruh peminjaman dan keputusan, perubahan jadwal, pengambilalihan oleh PJ, penugasan dan pencabutan PJ, verifikasi surat, serta perubahan data ruangan. |

Catat waktu, pelaku atau sistem, jenis tindakan, data yang terdampak, status sebelum dan sesudah, serta alasan jika ada. Untuk pengalihan, hubungkan catatan peminjaman dengan perubahan jadwal kelas agar admin dapat menelusuri siapa yang mengonfirmasi dan kapan.

Riwayat dapat disaring berdasarkan tanggal, ruangan, pengguna, jenis aktivitas, dan semester sesuai hak akses. Tidak ada fitur hapus riwayat, termasuk bagi admin. Pergantian semester, berakhirnya hak PJ, dan penonaktifan ruangan tetap mempertahankan catatan lama.

## E. Data ruangan

### FR-14 — Pengelolaan data ruangan

**Aktor** — Admin Prodi

Admin mengelola data awal FR-02 dan dapat menambah atau memperbarui nama, kode jika tersedia, jenis ruangan, kapasitas, fasilitas, jumlah komputer, serta status aktif. Kode yang diisi harus unik. Gunakan nama lengkap laboratorium selama kode resminya belum dikonfirmasi. Lokasi, gedung, lantai, dan foto tidak perlu diisi.

#### Bagaimana admin menonaktifkan ruangan?

1. Admin memilih **Nonaktifkan**. Sistem menampilkan daftar pertemuan kuliah, praktikum, dan peminjaman mendatang yang terdampak, lengkap dengan tanggal dan waktu.
2. Jika masih ada jadwal kuliah atau praktikum mendatang, ruangan tetap aktif. Admin harus memindahkan seluruh pertemuan terdampak ke ruangan yang tersedia sesuai FR-11. Peminjaman yang sudah disetujui juga perlu ditangani secara eksplisit. Jika harus dibatalkan, admin memakai alur FR-10 agar peminjam menerima alasan.
3. Saat admin mengonfirmasi kembali, sistem memeriksa ulang jadwal. Penonaktifan baru berlaku setelah tidak ada jadwal mendatang yang masih menggunakan ruangan. Sistem tidak menghapus atau membatalkan kegiatan secara otomatis.
4. Ruangan nonaktif tidak menerima jadwal, peminjaman, atau persetujuan baru. Admin dapat mengaktifkannya kembali. Riwayat tetap tersimpan.

**Contoh** — A14 akan direnovasi. Jika masih ada jadwal kuliah setiap Senin, admin harus memindahkan seluruh pertemuan mendatang sebelum menonaktifkan A14. Pembatasan rutin A12–A16 pada Sabtu tetap berjalan otomatis tanpa penonaktifan manual.
