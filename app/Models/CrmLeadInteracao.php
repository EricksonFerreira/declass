<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Interacao na timeline do lead: nota, ligacao, whatsapp, e-mail
 * ou visita, com data opcional de proxima acao (follow-up).
 */
class CrmLeadInteracao extends Model
{
    protected $table = 'crm_lead_interacoes';

    protected $fillable = [
        'empresa_id',
        'lead_id',
        'user_id',
        'tipo',
        'descricao',
        'proxima_acao_em',
    ];

    protected $casts = [
        'proxima_acao_em' => 'datetime',
    ];

    public const TIPOS = [
        'nota' => 'Nota interna',
        'ligacao' => 'Ligação',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-mail',
        'visita' => 'Visita',
    ];

    public function lead()
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getTipoLabelAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function getTipoIconeAttribute(): string
    {
        return [
            'nota' => 'fa-sticky-note',
            'ligacao' => 'fa-phone',
            'whatsapp' => 'fa-whatsapp',
            'email' => 'fa-envelope',
            'visita' => 'fa-walking',
        ][$this->tipo] ?? 'fa-sticky-note';
    }
}
