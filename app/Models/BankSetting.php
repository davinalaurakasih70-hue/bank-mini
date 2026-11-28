<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function integer(string $key, ?int $default = null): ?int
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value === null ? $default : (int) $value;
    }
}
