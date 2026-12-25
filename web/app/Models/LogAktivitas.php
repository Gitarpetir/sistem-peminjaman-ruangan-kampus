<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use LogicException;

/**
 * Riwayat aktivitas bersifat append-only: dapat dibuat, tidak dapat diubah atau dihapus
 * lewat Eloquent.
 */
class LogAktivitas extends Model
{
    public const UPDATED_AT = null;

    public const JENIS = [
        'peminjaman' => 'Peminjaman',
        'jadwal' => 'Jadwal',
        'pj' => 'PJ',
        'ruangan' => 'Ruangan',
        'kelas' => 'Kelas',
        'semester' => 'Semester',
        'akun' => 'Akun',
        'pesan' => 'Pesan',
    ];

    public const JENIS_MAHASISWA = ['peminjaman', 'jadwal', 'pj', 'pesan'];

    public const TINDAKAN = [
        'peminjaman' => [
            'peminjaman.diajukan' => 'Peminjaman diajukan',
            'peminjaman.disetujui' => 'Peminjaman disetujui',
            'peminjaman.ditolak' => 'Peminjaman ditolak',
            'peminjaman.dibatalkan' => 'Peminjaman dibatalkan',
            'peminjaman.dialihkan' => 'Peminjaman dialihkan',
            'peminjaman.selesai' => 'Peminjaman selesai',
            'surat.diverifikasi' => 'Surat peminjaman diverifikasi',
            'surat.dicabut' => 'Verifikasi surat dicabut',
        ],
        'jadwal' => [
            'jadwal.dibuat' => 'Jadwal ditambahkan',
            'jadwal.diubah' => 'Jadwal diubah',
            'jadwal.dihapus' => 'Jadwal dihapus',
            'jadwal.diimpor' => 'Jadwal diimpor dari Excel',
            'pertemuan.dipindahkan' => 'Pertemuan dipindahkan',
            'pertemuan.dikembalikan' => 'Pertemuan kembali ke jadwal asal',
            'jadwal_permanen.diajukan' => 'Perubahan jadwal tetap diajukan',
            'jadwal_permanen.disetujui' => 'Perubahan jadwal tetap disetujui',
            'jadwal_permanen.ditolak' => 'Perubahan jadwal tetap ditolak',
            'jadwal_permanen.dibatalkan' => 'Perubahan jadwal tetap dibatalkan',
        ],
        'pj' => [
            'pj.diajukan' => 'Pengajuan PJ dikirim',
            'pj.disetujui' => 'Pengajuan PJ disetujui',
            'pj.ditolak' => 'Pengajuan PJ ditolak',
            'pj.dibatalkan' => 'Pengajuan PJ dibatalkan',
            'pj.mundur' => 'Berhenti sebagai PJ',
            'pj.dicabut' => 'Tugas PJ dicabut',
            'pj.semester_berganti' => 'Tugas PJ selesai',
        ],
        'ruangan' => [
            'ruangan.dibuat' => 'Ruangan ditambahkan',
            'ruangan.diubah' => 'Data ruangan diubah',
            'ruangan.diaktifkan' => 'Ruangan diaktifkan',
            'ruangan.dinonaktifkan' => 'Ruangan dinonaktifkan',
        ],
        'kelas' => [
            'kelas.dibuat' => 'Kelas ditambahkan',
            'kelas.diubah' => 'Data kelas diubah',
            'kelas.dihapus' => 'Kelas dihapus',
        ],
        'semester' => [
            'semester.dibuat' => 'Semester ditambahkan',
            'semester.diubah' => 'Data semester diubah',
            'semester.diaktifkan' => 'Semester diaktifkan',
        ],
        'akun' => [
            'akun.mahasiswa.dibuat' => 'Akun mahasiswa ditambahkan',
            'akun.mahasiswa.diubah' => 'Data mahasiswa diubah',
            'akun.mahasiswa.diaktifkan' => 'Akun mahasiswa diaktifkan',
            'akun.mahasiswa.dinonaktifkan' => 'Akun mahasiswa dinonaktifkan',
            'akun.mahasiswa.tautan_dibuat' => 'Tautan ganti kata sandi dibuat',
            'akun.kata_sandi_diganti' => 'Kata sandi diganti pemiliknya',
            'akun.admin.dibuat' => 'Akun admin ditambahkan',
            'akun.admin.kata_sandi_diubah' => 'Kata sandi admin diganti',
            'akun.dosen.dibuat' => 'Akun dosen ditambahkan',
            'akun.dosen.diubah' => 'Data dosen diubah',
            'akun.dosen.kata_sandi_diubah' => 'Kata sandi dosen diganti',
            'akun.dosen.diaktifkan' => 'Akun dosen diaktifkan',
            'akun.dosen.dinonaktifkan' => 'Akun dosen dinonaktifkan',
        ],
        'pesan' => [
            'pesan.dikirim' => 'Pesan ke admin dikirim',
            'pesan.dibalas' => 'Pesan ke admin dibalas',
        ],
    ];

    protected $table = 'log_aktivitas';

    protected $fillable = [
        'pelaku_id',
        'jenis_tindakan',
        'subjek_type',
        'subjek_id',
        'pengguna_terkait_id',
        'ruangan_id',
        'semester_id',
        'status_sebelum',
        'status_sesudah',
        'alasan',
        'data',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Riwayat aktivitas tidak boleh diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Riwayat aktivitas tidak boleh dihapus.');
        });
    }

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected function namaTindakan(): Attribute
    {
        return Attribute::get(fn () => self::TINDAKAN[$this->jenis][$this->jenis_tindakan]
            ?? Str::of($this->jenis_tindakan)->replace(['.', '_'], ' ')->ucfirst()->replaceMatches('/^Pj\b/', 'PJ')->toString());
    }

    protected function jenis(): Attribute
    {
        return Attribute::get(fn () => collect(self::TINDAKAN)->search(fn (array $tindakan) => isset($tindakan[$this->jenis_tindakan])) ?: null);
    }

    /** Pengguna yang melakukan tindakan. NULL berarti sistem. */
    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelaku_id');
    }

    public function penggunaTerkait(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_terkait_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    /** Objek yang terdampak (peminjaman, penugasan PJ, dan sebagainya). */
    public function subjek(): MorphTo
    {
        return $this->morphTo('subjek', 'subjek_type', 'subjek_id');
    }
}
