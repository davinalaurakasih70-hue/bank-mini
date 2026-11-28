<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Nasabah extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nis',
        'kategori',
        'nama',
        'kelas',
        'alamat',
        'no_hp',
    ];

    public function rekenings(): HasMany
    {
        return $this->hasMany(Rekening::class);
    }
}
