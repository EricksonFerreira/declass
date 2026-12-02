<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Caixa diario: abertura com saldo inicial, movimentacoes manuais
 * (entradas e saidas — ex.: pagamentos em dinheiro, sangria,
 * suprimento) e fechamento com conferencia do saldo fisico.
 */
class Caixa extends Model
{
    use HasAuditColumns;

    protected $fillable = [
        'empresa_id', 'escola_id', 'user_abertura_id', 'data_abertura',
        'saldo_inicial', 'user_fechamento_id', 'data_fechamento',
        'saldo_final_informado', 'status', 'observacoes',
        'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    protected $casts = [
        'data_abertura' => 'datetime',
        'data_fechamento' => 'datetime',
        'saldo_inicial' => 'decimal:2',
        'saldo_final_informado' => 'decimal:2',
    ];

    public function movimentacoes(): HasMany
    {
        return $this->hasMany(CaixaMovimentacao::class, 'caixa_id')->orderBy('id');
    }

    public function usuarioAbertura(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_abertura_id');
    }

    /** Saldo calculado: inicial + entradas - saidas. */
    public function getSaldoCalculadoAttribute(): float
    {
        $entradas = $this->movimentacoes()->where('tipo', 'entrada')->sum('valor');
        $saidas = $this->movimentacoes()->where('tipo', 'saida')->sum('valor');

        return round((float) $this->saldo_inicial + $entradas - $saidas, 2);
    }

    /** Diferenca de conferencia no fechamento (positivo = sobra). */
    public function getDiferencaAttribute(): ?float
    {
        if ($this->saldo_final_informado === null) {
            return null;
        }

        return round((float) $this->saldo_final_informado - $this->saldo_calculado, 2);
    }

    public function getAbertoAttribute(): bool
    {
        return $this->status === 'aberto';
    }

    public function getSaldoCalculadoFormatadoAttribute(): string
    {
        return 'R$ '.number_format($this->saldo_calculado, 2, ',', '.');
    }
}
