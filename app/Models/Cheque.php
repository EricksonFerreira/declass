<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Cheque recebido pela escola sob custodia ate a liquidacao.
 * Fluxo: em_custodia -> depositado -> liquidado (ou devolvido
 * em qualquer momento anterior a liquidacao).
 */
class Cheque extends Model
{
    use HasAuditColumns, SoftDeletes;

    public const STATUS = [
        'em_custodia' => 'Em custódia',
        'depositado' => 'Depositado',
        'liquidado' => 'Liquidado',
        'devolvido' => 'Devolvido',
    ];

    protected $fillable = [
        'empresa_id', 'escola_id', 'conta_receber_id', 'pagador', 'banco',
        'agencia', 'conta', 'numero_cheque', 'valor', 'data_emissao',
        'data_vencimento', 'status', 'data_deposito', 'data_liquidacao',
        'data_devolucao', 'observacoes', 'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'data_emissao' => 'date',
        'data_vencimento' => 'date',
        'data_deposito' => 'date',
        'data_liquidacao' => 'date',
        'data_devolucao' => 'date',
    ];

    public function contaReceber(): BelongsTo
    {
        return $this->belongsTo(ContaReceber::class, 'conta_receber_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getStatusCorAttribute(): string
    {
        return match ($this->status) {
            'em_custodia' => 'info',
            'depositado' => 'warning',
            'liquidado' => 'success',
            'devolvido' => 'danger',
            default => 'secondary',
        };
    }

    public function getValorFormatadoAttribute(): string
    {
        return 'R$ '.number_format((float) $this->valor, 2, ',', '.');
    }

    /** Proximo status permitido ou null quando o fluxo terminou. */
    public function getProximoStatusAttribute(): ?string
    {
        return match ($this->status) {
            'em_custodia' => 'depositado',
            'depositado' => 'liquidado',
            default => null,
        };
    }
}
