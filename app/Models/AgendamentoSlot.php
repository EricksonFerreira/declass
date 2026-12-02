<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Horario de atendimento aberto pela coordenacao/secretaria para
 * a familia reservar pelo portal. `vagas` permite atendimento
 * simultaneo de mais de uma familia no mesmo horario.
 */
class AgendamentoSlot extends Model
{
    use HasAuditColumns, SoftDeletes;

    protected $table = 'agendamento_slots';

    protected $fillable = [
        'empresa_id', 'escola_id', 'user_id', 'data', 'hora_inicio',
        'duracao_min', 'vagas', 'ativo',
        'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    protected $casts = [
        'data' => 'date',
        'ativo' => 'boolean',
        'vagas' => 'int',
        'duracao_min' => 'int',
    ];

    public function atendente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class, 'slot_id');
    }

    /** Agendamentos ativos (nao cancelados) ocupando vagas. */
    public function agendamentosAtivos(): HasMany
    {
        return $this->agendamentos()->where('status', '!=', 'cancelado');
    }

    public function getVagasDisponiveisAttribute(): int
    {
        return max(0, $this->vagas - $this->agendamentosAtivos()->count());
    }

    public function getHoraFormatadaAttribute(): string
    {
        return substr((string) $this->hora_inicio, 0, 5);
    }

    public function getPassadoAttribute(): bool
    {
        return $this->data->startOfDay()->lt(now()->startOfDay());
    }
}
