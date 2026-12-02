<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Lead de captacao: interessado em matricular um aluno, percorrendo
 * as etapas do funil ate a conversao (ganho) ou perda.
 */
class CrmLead extends Model
{
    use HasAuditColumns;
    use SoftDeletes;

    protected $table = 'crm_leads';

    protected $fillable = [
        'empresa_id',
        'escola_id',
        'etapa_id',
        'nome_responsavel',
        'email',
        'telefone',
        'nome_aluno',
        'serie_pretendida',
        'ano_letivo_id',
        'origem',
        'observacoes',
        'responsavel_user_id',
        'matricula_id',
        'perdido_motivo',
        'fechado_em',
    ];

    protected $casts = [
        'fechado_em' => 'datetime',
    ];

    public const ORIGENS = [
        'indicacao' => 'Indicação',
        'google' => 'Google / pesquisa',
        'redes_sociais' => 'Redes sociais',
        'visita' => 'Visita à escola',
        'evento' => 'Evento',
        'site' => 'Site / formulário',
        'outros' => 'Outros',
    ];

    public function etapa()
    {
        return $this->belongsTo(CrmFunilEtapa::class, 'etapa_id');
    }

    public function escola()
    {
        return $this->belongsTo(Escola::class, 'escola_id');
    }

    public function anoLetivo()
    {
        return $this->belongsTo(AnoLetivo::class, 'ano_letivo_id');
    }

    public function responsavelUser()
    {
        return $this->belongsTo(User::class, 'responsavel_user_id');
    }

    public function interacoes()
    {
        return $this->hasMany(CrmLeadInteracao::class, 'lead_id')->orderByDesc('id');
    }

    public function getOrigemLabelAttribute(): string
    {
        return self::ORIGENS[$this->origem] ?? $this->origem;
    }

    /** Telefone em formato wa.me (somente digitos, DDI 55 quando ausente). */
    public function getTelefoneWaAttribute(): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $this->telefone);
        if ($digitos === '') {
            return null;
        }

        return str_starts_with($digitos, '55') ? $digitos : '55'.$digitos;
    }
}
