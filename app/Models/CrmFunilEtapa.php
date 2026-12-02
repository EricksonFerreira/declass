<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Etapa do funil de captacao (ex.: Novo interesse, Visita agendada).
 * Tipo 'aberta' compoe o funil ativo; 'ganho'/'perdido' fecham o lead.
 */
class CrmFunilEtapa extends Model
{
    protected $table = 'crm_funil_etapas';

    protected $fillable = [
        'empresa_id',
        'nome',
        'ordem',
        'cor',
        'tipo',
        'ativo',
    ];

    protected $casts = [
        'ordem' => 'int',
        'ativo' => 'bool',
    ];

    /** Etapas padrao semeadas na criacao do tenant. */
    public const ETAPAS_PADRAO = [
        ['nome' => 'Novo interesse', 'ordem' => 1, 'cor' => '#3b82f6', 'tipo' => 'aberta'],
        ['nome' => 'Contato feito', 'ordem' => 2, 'cor' => '#8b5cf6', 'tipo' => 'aberta'],
        ['nome' => 'Visita agendada', 'ordem' => 3, 'cor' => '#f59e0b', 'tipo' => 'aberta'],
        ['nome' => 'Proposta enviada', 'ordem' => 4, 'cor' => '#06b6d4', 'tipo' => 'aberta'],
        ['nome' => 'Matriculado', 'ordem' => 5, 'cor' => '#22c55e', 'tipo' => 'ganho'],
        ['nome' => 'Perdido', 'ordem' => 6, 'cor' => '#ef4444', 'tipo' => 'perdido'],
    ];

    public function leads()
    {
        return $this->hasMany(CrmLead::class, 'etapa_id');
    }

    public function getTipoLabelAttribute(): string
    {
        return ['aberta' => 'Em andamento', 'ganho' => 'Ganho', 'perdido' => 'Perdido'][$this->tipo] ?? $this->tipo;
    }
}
