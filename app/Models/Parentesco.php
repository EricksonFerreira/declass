<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parentesco extends Model
{
    protected $table = 'parentescos';

    protected $fillable = ['nome', 'ordem', 'ativo'];

    /** Lista ordenada nome => nome para selects (valor gravado e o proprio nome). */
    public static function opcoes(): array
    {
        return static::query()
            ->where('ativo', true)
            ->orderBy('ordem')
            ->pluck('nome', 'nome')
            ->all();
    }
}
