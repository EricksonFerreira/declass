<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vinculo da renegociacao com mensalidades — tipo 'origem' (divida
 * original cancelada) ou 'nova' (parcela do acordo).
 */
class RenegociacaoItem extends Model
{
    protected $table = 'renegociacao_itens';

    protected $fillable = [
        'empresa_id',
        'renegociacao_id',
        'mensalidade_id',
        'tipo',
        'valor',
    ];

    protected $casts = [
        'valor' => 'float',
    ];

    public function renegociacao(): BelongsTo
    {
        return $this->belongsTo(Renegociacao::class, 'renegociacao_id');
    }

    public function mensalidade(): BelongsTo
    {
        return $this->belongsTo(Mensalidade::class, 'mensalidade_id');
    }
}
