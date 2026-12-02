<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Mensagem de WhatsApp na fila de envio manual: texto pronto e
 * telefone normalizado — a secretaria dispara pelo link wa.me
 * e confirma o envio, registrando usuario e momento.
 */
class WhatsappMensagem extends Model
{
    protected $table = 'whatsapp_mensagens';

    protected $fillable = [
        'empresa_id',
        'mensalidade_id',
        'regua_cobranca_id',
        'origem',
        'destinatario_nome',
        'telefone',
        'mensagem',
        'status',
        'tentativas',
        'enviado_em',
        'enviado_por',
    ];

    protected $casts = [
        'enviado_em' => 'datetime',
    ];

    public const STATUS = [
        'pendente' => 'Pendente',
        'enviada' => 'Enviada',
        'cancelada' => 'Cancelada',
        'erro' => 'Erro no envio',
    ];

    public function mensalidade()
    {
        return $this->belongsTo(Mensalidade::class, 'mensalidade_id');
    }

    public function enviadoPor()
    {
        return $this->belongsTo(User::class, 'enviado_por');
    }

    /** URL wa.me com o texto pronto (telefone normalizado com DDI 55). */
    public function getWaUrlAttribute(): string
    {
        $digitos = preg_replace('/\D+/', '', (string) $this->telefone);
        if (! str_starts_with($digitos, '55')) {
            $digitos = '55'.$digitos;
        }

        return 'https://wa.me/'.$digitos.'?text='.rawurlencode($this->mensagem);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getStatusCorAttribute(): string
    {
        return match ($this->status) {
            'enviada' => 'success',
            'cancelada' => 'secondary',
            'erro' => 'danger',
            default => 'warning',
        };
    }
}
