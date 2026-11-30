<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    // Sanctum trait dihapus
    use Notifiable;

    protected $fillable = [
        'name', 'email', 'username', 'nis', 'password', 'role',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    public function isAdmin(): bool   { return $this->role === 'admin';   }
    public function isPetugas(): bool { return $this->role === 'petugas'; }
    public function isNasabah(): bool { return $this->role === 'nasabah'; }

    public function nasabah()
    {
        return $this->hasOne(Nasabah::class, 'nis', 'nis');
    }
}