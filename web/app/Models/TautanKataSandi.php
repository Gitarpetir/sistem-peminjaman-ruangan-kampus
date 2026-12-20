<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TautanKataSandi extends Model
{
    protected $table = 'tautan_kata_sandi';

    protected $fillable = [
        'user_id',
        'dibuat_oleh',
        'token_hash',
        'kedaluwarsa_pada',
        'maks_pemakaian',
        'jumlah_pemakaian',
        'dipakai_pada',
        'dicabut_pada',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'kedaluwarsa_pada' => 'datetime',
            'dipakai_pada' => 'datetime',
            'dicabut_pada' => 'datetime',
            'maks_pemakaian' => 'integer',
            'jumlah_pemakaian' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
