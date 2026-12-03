<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Regra da regua de cobranca: dispara lembrete de mensalidade
 * X dias antes (negativo) ou depois (positivo) do vencimento,
 * pelos canais in-app e/ou e-mail.
 */
class ReguaCobranca extends Model
{
    use HasAuditColumns;

    protected $table = 'reguas_cobranca';

    protected $fillable = [
        'empresa_id',
        'dias',
        'canal_app',
        'canal_email',
        'canal_whatsapp',
        'ativo',
    ];

    protected $casts = [
        'dias' => 'int',
        'canal_app' => 'bool',
        'canal_email' => 'bool',
        'canal_whatsapp' => 'bool',
        'ativo' => 'bool',
    ];

    /** Regras padrao semeadas na criacao do tenant. */
    public const DIAS_PADRAO = [-3, 1, 7];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function envios(): HasMany
    {
        return $this->hasMany(ReguaCobrancaEnvio::class, 'regua_cobranca_id');
    }

    /** Rotulo legivel do momento do disparo ("3 dias antes", "no dia", "7 dias apos"). */
    public function getMomentoLabelAttribute(): string
    {
        return match (true) {
            $this->dias < 0 => abs($this->dias).' dia(s) antes do vencimento',
            $this->dias === 0 => 'No dia do vencimento',
            default => $this->dias.' dia(s) após o vencimento',
        };
    }

    /** Resumo dos canais ativos para exibicao ("Portal + E-mail"). */
    public function getCanaisLabelAttribute(): string
    {
        $canais = [];
        if ($this->canal_app) {
            $canais[] = 'Portal';
        }
        if ($this->canal_email) {
            $canais[] = 'E-mail';
        }
        if ($this->canal_whatsapp) {
            $canais[] = 'WhatsApp';
        }

        return $canais ? implode(' + ', $canais) : 'Nenhum';
    }

    /** Cria as regras padrao para a empresa se ela ainda nao tem nenhuma. */
    public static function criarPadroesSeVazio(int $empresaId): void
    {
        $existe = static::withoutGlobalScopes()->where('empresa_id', $empresaId)->exists();
        if ($existe) {
            return;
        }

        foreach (self::DIAS_PADRAO as $dias) {
            static::withoutGlobalScopes()->create([
                'empresa_id' => $empresaId,
                'dias' => $dias,
                'canal_app' => true,
                'canal_email' => true,
                'ativo' => true,
            ]);
        }
    }
}
