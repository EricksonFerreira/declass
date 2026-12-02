<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Reserva de um slot de atendimento feita pela familia no portal.
 * Fluxo: agendado -> realizado (equipe) ou cancelado (familia/equipe).
 */
class Agendamento extends Model
{
    use HasAuditColumns, SoftDeletes;

    public const STATUS = [
        'agendado' => 'Agendado',
        'realizado' => 'Realizado',
        'cancelado' => 'Cancelado',
    ];

    protected $fillable = [
        'empresa_id', 'slot_id', 'user_id', 'aluno_id', 'assunto',
        'status', 'observacoes', 'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    public function slot(): BelongsTo
    {
        return $this->belongsTo(AgendamentoSlot::class, 'slot_id');
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getStatusCorAttribute(): string
    {
        return match ($this->status) {
            'agendado' => 'info',
            'realizado' => 'success',
            'cancelado' => 'secondary',
            default => 'secondary',
        };
    }
}
