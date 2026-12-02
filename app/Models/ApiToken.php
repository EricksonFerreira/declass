<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Token de acesso a API publica do tenant. O valor em claro e
 * exibido uma unica vez na criacao — no banco fica so o hash.
 */
class ApiToken extends Model
{
    protected $table = 'api_tokens';

    protected $fillable = [
        'empresa_id',
        'user_id',
        'nome',
        'token_hash',
        'prefixo',
        'ativo',
        'ultimo_uso_em',
    ];

    protected $casts = [
        'ativo' => 'bool',
        'ultimo_uso_em' => 'datetime',
    ];

    /** Gera um par (token em claro, hash) no formato dcl_xxxx. */
    public static function gerar(): array
    {
        $token = 'dcl_'.Str::random(48);

        return [$token, hash('sha256', $token)];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
