<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pedido de desconto/bolsa feito pelo responsavel no portal.
 * Status: pendente (aguardando analise), aprovada (desconto
 * aplicado na matricula ativa) ou negada (com resposta).
 */
class SolicitacaoBolsa extends Model
{
    use HasAuditColumns;
    use SoftDeletes;

    protected $table = 'solicitacoes_bolsa';

    protected $fillable = [
        'empresa_id',
        'aluno_id',
        'responsavel_id',
        'tipo',
        'valor_pedido',
        'motivo',
        'status',
        'resposta',
        'percentual_aplicado',
        'valor_aplicado',
        'respondida_por',
        'respondida_em',
    ];

    protected $casts = [
        'valor_pedido' => 'float',
        'percentual_aplicado' => 'float',
        'valor_aplicado' => 'float',
        'respondida_em' => 'datetime',
    ];

    public const STATUS = [
        'pendente' => 'Pendente',
        'aprovada' => 'Aprovada',
        'negada' => 'Negada',
    ];

    public const TIPOS = [
        'percentual' => 'Percentual sobre mensalidade',
        'valor' => 'Valor fixo por mensalidade',
        'integral' => 'Bolsa integral (100%)',
    ];

    public function aluno()
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function responsavel()
    {
        return $this->belongsTo(Responsavel::class, 'responsavel_id');
    }

    public function respondidaPor()
    {
        return $this->belongsTo(User::class, 'respondida_por');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getTipoLabelAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function getStatusCorAttribute(): string
    {
        return match ($this->status) {
            'aprovada' => 'success',
            'negada' => 'danger',
            default => 'warning',
        };
    }

    public function getValorPedidoLabelAttribute(): string
    {
        if ($this->tipo === 'integral') {
            return '100%';
        }

        if ($this->valor_pedido === null) {
            return '—';
        }

        return $this->tipo === 'percentual'
            ? number_format($this->valor_pedido, 1, ',', '.').'%'
            : 'R$ '.number_format($this->valor_pedido, 2, ',', '.');
    }
}
