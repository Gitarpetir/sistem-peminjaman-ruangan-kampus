<?php

namespace App\Models;

use App\Services\TemplateExcelJadwal;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = [
        'semester_id',
        'mata_kuliah_id',
        'nama',
    ];

    protected function ringkasanJadwal(): Attribute
    {
        return Attribute::get(fn () => $this->jadwalTerbaru
            ->map(fn (JadwalUtama $jadwal) => TemplateExcelJadwal::HARI[$jadwal->hari].' '.str_replace(':', '.', substr($jadwal->jam_mulai, 0, 5)))
            ->implode(', ') ?: 'Belum ada jadwal');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'mata_kuliah_id');
    }

    public function jadwalTerbaru(): HasMany
    {
        return $this->hasMany(JadwalUtama::class, 'kelas_id')->terbaru()->orderBy('hari')->orderBy('jam_mulai');
    }

    public function pengajuanPj(): HasMany
    {
        return $this->hasMany(PengajuanPj::class, 'kelas_id');
    }

    /** Seluruh riwayat penugasan PJ, termasuk yang sudah berakhir. */
    public function penugasanPj(): HasMany
    {
        return $this->hasMany(PenugasanPj::class, 'kelas_id');
    }

    /** PJ yang sedang aktif pada kelas ini (maksimal satu). */
    public function penugasanAktif(): HasOne
    {
        return $this->hasOne(PenugasanPj::class, 'kelas_id')->where('aktif', 1);
    }
}
