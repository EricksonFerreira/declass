<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;

/**
 * Emissao de NFS-e vinculada a uma mensalidade recebida. Status:
 * pendente (aguardando envio), processando, emitida, cancelada, erro.
 */
class NfseEmissao extends Model
{
    use HasAuditColumns;

    protected $table = 'nfse_emissoes';

    public const STATUS = [
        'pendente' => ['label' => 'Pendente', 'cor' => 'warning'],
        'processando' => ['label' => 'Processando', 'cor' => 'info'],
        'emitida' => ['label' => 'Emitida', 'cor' => 'success'],
        'cancelada' => ['label' => 'Cancelada', 'cor' => 'secondary'],
        'erro' => ['label' => 'Erro', 'cor' => 'danger'],
    ];

    protected $fillable = [
        'empresa_id',
        'mensalidade_id',
        'matricula_id',
        'status',
        'valor',
        'descricao',
        'tomador_nome',
        'tomador_documento',
        'tomador_email',
        'competencia',
        'numero_nfse',
        'codigo_verificacao',
        'link_pdf',
        'referencia_externa',
        'erro_mensagem',
        'emitida_em',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'emitida_em' => 'datetime',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status]['label'] ?? $this->status;
    }

    public function getStatusCorAttribute(): string
    {
        return self::STATUS[$this->status]['cor'] ?? 'secondary';
    }

    public function mensalidade()
    {
        return $this->belongsTo(Mensalidade::class, 'mensalidade_id');
    }

    public function matricula()
    {
        return $this->belongsTo(Matricula::class, 'matricula_id');
    }
}
