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
        return Attribute::get(fn () => Str::of($this->jenis_tindakan)->replace(['.', '_'], ' ')->ucfirst()->replaceMatches('/^Pj\b/', 'PJ')->toString());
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
