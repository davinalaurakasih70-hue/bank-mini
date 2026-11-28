<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rekening extends Model
{
    protected $fillable = [
        'nasabah_id',
        'no_rekening',
        'saldo',
        'status',
        'is_closed',
    ];

    protected function casts(): array
    {
        return [
            'saldo' => 'decimal:2',
            'is_closed' => 'boolean',
        ];
    }

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class)->withTrashed();
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }
}
