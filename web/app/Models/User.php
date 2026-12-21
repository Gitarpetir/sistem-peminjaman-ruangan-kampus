<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_DOSEN = 'dosen';
    public const ROLE_MAHASISWA = 'mahasiswa';

    protected $table = 'users';

    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function profilMahasiswa(): HasOne
    {
        return $this->hasOne(ProfilMahasiswa::class, 'user_id');
    }

    public function tautanKataSandi(): HasMany
    {
        return $this->hasMany(TautanKataSandi::class, 'user_id');
    }

    /** Riwayat pengajuan PJ yang dibuat mahasiswa ini. */
    public function pengajuanPj(): HasMany
    {
        return $this->hasMany(PengajuanPj::class, 'mahasiswa_id');
    }

    /** Seluruh penugasan PJ mahasiswa ini, aktif maupun riwayat. */
    public function penugasanPj(): HasMany
    {
        return $this->hasMany(PenugasanPj::class, 'mahasiswa_id');
    }

    /** Penugasan PJ yang sedang aktif (satu mahasiswa boleh memegang beberapa kelas). */
    public function penugasanPjAktif(): HasMany
    {
        return $this->hasMany(PenugasanPj::class, 'mahasiswa_id')->where('aktif', 1);
    }
}
