<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Avaliacao do aluno numa competencia por periodo letivo: nivel
 * de desenvolvimento (nao avaliado, em desenvolvimento, atingido
 * parcialmente, atingido) — base do relatorio descritivo.
 */
class CompetenciaAvaliacao extends Model
{
    use HasAuditColumns;

    protected $table = 'competencia_avaliacoes';

    public const NIVEIS = [
        'nao_avaliado' => 'Não avaliado',
        'em_desenvolvimento' => 'Em desenvolvimento',
        'atingido_parcialmente' => 'Atingido parcialmente',
        'atingido' => 'Atingido',
    ];

    protected $fillable = [
        'empresa_id', 'competencia_id', 'matricula_id', 'periodo_letivo_id',
        'nivel', 'observacao', 'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    public function competencia(): BelongsTo
    {
        return $this->belongsTo(Competencia::class, 'competencia_id');
    }

    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class, 'matricula_id');
    }

    public function getNivelLabelAttribute(): string
    {
        return self::NIVEIS[$this->nivel] ?? $this->nivel;
    }

    public function getNivelCorAttribute(): string
    {
        return match ($this->nivel) {
            'atingido' => 'success',
            'atingido_parcialmente' => 'info',
            'em_desenvolvimento' => 'warning',
            default => 'secondary',
        };
    }
}
