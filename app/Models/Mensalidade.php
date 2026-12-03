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

    /** Competencia formatada para exibicao (12/2026). */
    public function getCompetenciaLabelAttribute(): string
    {
        try {
            return \Carbon\Carbon::createFromFormat('Y-m', (string) $this->competencia)->format('m/Y');
        } catch (\Throwable) {
            return (string) $this->competencia;
        }
    }

    /** Valor em reais formatado para exibicao. */
    public function getValorFormatadoAttribute(): string
    {
        return 'R$ '.number_format((float) $this->valor, 2, ',', '.');
    }

    /** Linha de pagamento pronta para exibicao: data + forma. */
    public function getPagamentoLabelAttribute(): string
    {
        if ($this->status !== 'paga') {
            return '—';
        }

        $forma = self::FORMAS_PAGAMENTO[$this->forma_pagamento] ?? $this->forma_pagamento;

        return trim(($this->data_pagamento?->format('d/m/Y') ?? '').($forma ? ' · '.$forma : ''));
    }

    /** Rotulo amigavel da situacao derivada. */
    public function getSituacaoLabelAttribute(): string
    {
        return ucfirst($this->situacao);
    }

    /** Cor ux-card da situacao para as badges pill. */
    public function getSituacaoCorUxAttribute(): string
    {
        return [
            'pendente' => 'amber',
            'vencida' => 'red',
            'paga' => 'green',
            'cancelada' => 'gray',
        ][$this->situacao] ?? 'gray';
    }
}
