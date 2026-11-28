<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPiket extends Model
{
    protected $fillable = [
        'user_id',
        'sesi',
        'nama_sesi',
        'starts_at',
        'ends_at',
        'peran',
        'status',
    ];

    protected static function booted(): void
    {
        static::saving(function (JadwalPiket $jadwal): void {
            $jadwal->penanggung_jawab_sesi = $jadwal->status === 'aktif'
                && $jadwal->peran === 'penanggung_jawab'
                ? $jadwal->sesi
                : null;
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActiveAt(Builder $query, string $localDateTime): Builder
    {
        return $query->where('status', 'aktif')
            ->where('starts_at', '<=', $localDateTime)
            ->where('ends_at', '>=', $localDateTime);
    }
}
