<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Movimentacao manual do caixa: entrada ou saida com descricao
 * livre (pagamento recebido em dinheiro, sangria, suprimento...).
 */
class CaixaMovimentacao extends Model
{
    use HasAuditColumns;

    protected $table = 'caixa_movimentacoes';

    protected $fillable = [
        'empresa_id', 'caixa_id', 'tipo', 'valor', 'descricao',
        'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    protected $casts = ['valor' => 'decimal:2'];

    public function caixa(): BelongsTo
    {
        return $this->belongsTo(Caixa::class, 'caixa_id');
    }

    public function getValorFormatadoAttribute(): string
    {
        return 'R$ '.number_format((float) $this->valor, 2, ',', '.');
    }

    public function getTipoLabelAttribute(): string
    {
        return $this->tipo === 'entrada' ? 'Entrada' : 'Saída';
    }
}
