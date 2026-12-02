<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mensalidade extends Model
{
    use HasAuditColumns, SoftDeletes;

    protected $fillable = [
        'empresa_id',
        'escola_id',
        'matricula_id',
        'plano_mensalidade_id',
        'competencia',
        'valor',
        'vencimento',
        'status',
        'data_pagamento',
        'forma_pagamento',
        'observacoes',
        'boleto_path',
        'boleto_nome',
        'lembrete_a_vencer_em',
        'lembrete_vencida_em',
        'gateway',
        'metodo_cobranca',
        'gateway_payment_id',
        'gateway_status',
        'boleto_url',
        'linha_digitavel',
        'pix_copia_cola',
        'pix_qr_base64',
        'gateway_synced_at',
    ];

    protected $casts = [
        'valor' => 'float',
        'vencimento' => 'date',
        'data_pagamento' => 'date',
        'lembrete_a_vencer_em' => 'datetime',
        'lembrete_vencida_em' => 'datetime',
        'gateway_synced_at' => 'datetime',
    ];

    public const STATUS = [
        'pendente' => 'Pendente',
        'paga' => 'Paga',
        'cancelada' => 'Cancelada',
    ];

    public const FORMAS_PAGAMENTO = [
        'dinheiro' => 'Dinheiro',
        'pix' => 'Pix',
        'cartao_credito' => 'Cartão de crédito',
        'cartao_debito' => 'Cartão de débito',
        'boleto' => 'Boleto',
        'transferencia' => 'Transferência',
    ];

    /** Metodos de cobranca aceitos no gateway (UNDEFINED = familia escolhe na fatura). */
    public const METODOS_COBRANCA = [
        'UNDEFINED' => 'Todos os meios (família escolhe)',
        'BOLETO' => 'Boleto',
        'PIX' => 'Pix',
        'CREDIT_CARD' => 'Cartão de crédito',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class, 'matricula_id');
    }

    public function planoMensalidade(): BelongsTo
    {
        return $this->belongsTo(PlanoMensalidade::class, 'plano_mensalidade_id');
    }

    public function reguaEnvios(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReguaCobrancaEnvio::class, 'mensalidade_id');
    }

    /** Situacao derivada: pendente com vencimento passado = vencida. */
    public function getSituacaoAttribute(): string
    {
        if ($this->status === 'pendente' && $this->vencimento?->isPast()) {
            return 'vencida';
        }

        return $this->status;
    }

    /** Nome amigavel do arquivo de boleto para download. */
    public function boletoNomeDownload(): string
    {
        return 'boleto-'.$this->competencia.'.pdf';
    }
}
