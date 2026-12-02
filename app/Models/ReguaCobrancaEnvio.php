<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log de disparo da regua: garante um unico envio por regra
 * por mensalidade e registra os canais usados.
 */
class ReguaCobrancaEnvio extends Model
{
    protected $table = 'regua_cobranca_envios';

    protected $fillable = [
        'empresa_id',
        'regua_cobranca_id',
        'mensalidade_id',
        'canais',
        'enviado_em',
    ];

    protected $casts = [
        'enviado_em' => 'datetime',
    ];

    public function regua(): BelongsTo
    {
        return $this->belongsTo(ReguaCobranca::class, 'regua_cobranca_id');
    }

    public function mensalidade(): BelongsTo
    {
        return $this->belongsTo(Mensalidade::class, 'mensalidade_id');
    }
}
