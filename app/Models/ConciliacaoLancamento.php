<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lancamento do extrato importado. Status: pendente (aguardando
 * casamento), conciliado (baixado numa conta a receber) ou ignorado
 * (descartado pelo usuario — ex.: tarifa bancaria).
 */
class ConciliacaoLancamento extends Model
{
    use HasAuditColumns;

    protected $table = 'conciliacao_lancamentos';

    public const STATUS = [
        'pendente' => 'Pendente',
        'conciliado' => 'Conciliado',
        'ignorado' => 'Ignorado',
    ];

    protected $fillable = [
        'empresa_id', 'importacao_id', 'data', 'descricao', 'valor', 'tipo',
        'hash_lancamento', 'conta_receber_id', 'conta_sugerida_id', 'status',
        'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    protected $casts = [
        'data' => 'date',
        'valor' => 'decimal:2',
    ];

    public function importacao(): BelongsTo
    {
        return $this->belongsTo(ConciliacaoImportacao::class, 'importacao_id');
    }

    public function contaSugerida(): BelongsTo
    {
        return $this->belongsTo(ContaReceber::class, 'conta_sugerida_id');
    }

    public function contaReceber(): BelongsTo
    {
        return $this->belongsTo(ContaReceber::class, 'conta_receber_id');
    }

    public function getValorFormatadoAttribute(): string
    {
        return 'R$ '.number_format((float) $this->valor, 2, ',', '.');
    }

    public function getTipoLabelAttribute(): string
    {
        return $this->tipo === 'credito' ? 'Crédito' : 'Débito';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getStatusCorAttribute(): string
    {
        return match ($this->status) {
            'pendente' => 'warning',
            'conciliado' => 'success',
            default => 'secondary',
        };
    }
}
