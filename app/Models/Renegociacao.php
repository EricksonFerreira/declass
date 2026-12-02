<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Renegociacao de dividas do aluno: agrupa mensalidades em aberto
 * (origem, canceladas) em um novo parcelamento com desconto/acrescimo.
 */
class Renegociacao extends Model
{
    use HasAuditColumns;

    protected $table = 'renegociacoes';

    protected $fillable = [
        'empresa_id',
        'matricula_id',
        'valor_original',
        'desconto',
        'acrescimo',
        'valor_total',
        'parcelas',
        'primeiro_vencimento',
        'observacao',
        'status',
    ];

    protected $casts = [
        'valor_original' => 'float',
        'desconto' => 'float',
        'acrescimo' => 'float',
        'valor_total' => 'float',
        'parcelas' => 'int',
        'primeiro_vencimento' => 'date',
    ];

    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class, 'matricula_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(RenegociacaoItem::class, 'renegociacao_id');
    }

    public function itensOrigem(): HasMany
    {
        return $this->itens()->where('tipo', 'origem');
    }

    public function itensNovos(): HasMany
    {
        return $this->itens()->where('tipo', 'nova');
    }

    /**
     * Situacao derivada: cancelada vence sempre; quitada quando todas
     * as parcelas novas estao pagas; senao ativa.
     */
    public function getSituacaoAttribute(): string
    {
        if ($this->status === 'cancelada') {
            return 'cancelada';
        }

        $novas = $this->itensNovos()->with('mensalidade')->get();
        if ($novas->isNotEmpty() && $novas->every(fn ($item) => $item->mensalidade?->status === 'paga')) {
            return 'quitada';
        }

        return 'ativa';
    }

    public function getSituacaoLabelAttribute(): string
    {
        return ucfirst($this->situacao);
    }
}
