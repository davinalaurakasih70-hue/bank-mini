<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutupKasir extends Model
{
    protected $fillable = [
        'sesi',
        'penanggung_jawab_jadwal_id',
        'user_id',
        'saldo_awal_kas',
        'total_setor',
        'total_tarik',
        'kas_seharusnya',
        'uang_fisik',
        'selisih',
        'catatan',
        'status',
        'catatan_admin',
        'ditinjau_oleh',
        'dikirim_pada',
        'ditinjau_pada',
        'revisi',
    ];

    protected function casts(): array
    {
        return [
            'saldo_awal_kas' => 'decimal:2',
            'total_setor' => 'decimal:2',
            'total_tarik' => 'decimal:2',
            'kas_seharusnya' => 'decimal:2',
            'uang_fisik' => 'decimal:2',
            'selisih' => 'decimal:2',
            'dikirim_pada' => 'datetime',
            'ditinjau_pada' => 'datetime',
        ];
    }

    public function penanggungJawabJadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPiket::class, 'penanggung_jawab_jadwal_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adminPeninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }
}
