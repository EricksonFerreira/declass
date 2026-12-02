<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Matricula;
use App\Models\Mensalidade;

/**
 * Checkout da matricula: quando a empresa configura o valor da taxa,
 * toda matricula nova gera automaticamente uma cobranca especial
 * (mensalidade marcada como taxa) — como e uma mensalidade comum,
 * todo o fluxo de pagamento ja existente funciona: PIX, boleto e
 * cartao no portal, baixa pelo webhook e regua de cobranca.
 */
class TaxaMatriculaService
{
    public const MARCADOR = 'Taxa de matrícula';

    /**
     * Gera a cobranca da taxa para a matricula quando configurada
     * na empresa. Idempotente — nunca duplica a taxa.
     */
    public function gerarSeConfigurada(Matricula $matricula): ?Mensalidade
    {
        $empresa = Empresa::withoutGlobalScopes()->find($matricula->empresa_id);
        $valor = (float) ($empresa->taxa_matricula_valor ?? 0);

        if ($valor <= 0) {
            return null;
        }

        $existente = Mensalidade::withoutGlobalScopes()
            ->where('matricula_id', $matricula->id)
            ->where('observacoes', 'like', self::MARCADOR.'%')
            ->exists();

        if ($existente) {
            return null;
        }

        return Mensalidade::create([
            'empresa_id' => $matricula->empresa_id,
            'escola_id' => $matricula->escola_id,
            'matricula_id' => $matricula->id,
            'plano_mensalidade_id' => null,
            'competencia' => now()->format('Y-m'),
            'valor' => $valor,
            'vencimento' => now()->addDays(7)->toDateString(),
            'status' => 'pendente',
            'observacoes' => self::MARCADOR.' — pagamento no ato da matrícula',
        ]);
    }
}
