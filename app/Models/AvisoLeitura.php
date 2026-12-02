<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Registro de confirmacao de leitura de um aviso por um usuario
 * do portal (responsavel ou aluno). Unico por aviso+usuario.
 */
class AvisoLeitura extends Model
{
    protected $table = 'aviso_leituras';

    protected $fillable = [
        'empresa_id',
        'aviso_id',
        'user_id',
        'lido_em',
    ];

    protected $casts = [
        'lido_em' => 'datetime',
    ];

    public function aviso()
    {
        return $this->belongsTo(Aviso::class, 'aviso_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
