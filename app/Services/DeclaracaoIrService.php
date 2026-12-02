<?php

namespace App\Services;

use App\Models\Aluno;
use App\Models\ContaReceber;
use App\Models\Mensalidade;

/**
 * Informe anual de pagamentos para imposto de renda do responsavel:
 * mensalidades pagas no ano-calendario + demais receitas vinculadas
 * ao aluno recebidas no periodo (taxas, material etc.).
 */
class DeclaracaoIrService
{
    /**
     * Monta os dados da declaracao do aluno no ano:
     * linhas mensais (competencia x pagamento x valor) e totais.
     */
    public function dados(Aluno $aluno, int $ano): array
    {
        $mensalidades = Mensalidade::query()
            ->where('status', 'paga')
            ->whereHas('matricula', fn ($q) => $q->where('aluno_id', $aluno->id))
            ->whereYear('data_pagamento', $ano)
            ->with(['matricula.turma'])
            ->orderBy('data_pagamento')
            ->get();

        $outrasReceitas = ContaReceber::query()
            ->where('status', 'recebida')
            ->where('aluno_id', $aluno->id)
            ->whereYear('data_recebimento', $ano)
            ->orderBy('data_recebimento')
            ->get();

        $linhas = collect();

        foreach ($mensalidades as $m) {
            $linhas->push([
                'data' => $m->data_pagamento,
                'descricao' => 'Mensalidade '.\Carbon\Carbon::createFromFormat('Y-m', $m->competencia)->format('m/Y'),
                'valor' => (float) $m->valor,
            ]);
        }

        foreach ($outrasReceitas as $r) {
            $linhas->push([
                'data' => $r->data_recebimento,
                'descricao' => $r->descricao,
                'valor' => (float) $r->valor,
            ]);
        }

        $linhas = $linhas->sortBy('data')->values();

        // Responsavel financeiro/legais do aluno para identificar o declarante.
        $responsavel = $aluno->responsaveis
            ->sortByDesc(fn ($r) => $r->pivot->principal ?? false)
            ->first();

        return [
            'aluno' => $aluno,
            'responsavel' => $responsavel,
            'ano' => $ano,
            'linhas' => $linhas,
            'total' => round($linhas->sum('valor'), 2),
        ];
    }

    /** Anos com pagamentos do aluno — opcoes do seletor da declaracao. */
    public function anosComPagamento(Aluno $aluno): array
    {
        // Anos extraidos em PHP: volume por aluno e pequeno e evita
        // YEAR() do MySQL, inexistente no SQLite dos testes.
        $anos = Mensalidade::query()
            ->where('status', 'paga')
            ->whereHas('matricula', fn ($q) => $q->where('aluno_id', $aluno->id))
            ->whereNotNull('data_pagamento')
            ->pluck('data_pagamento')
            ->map(fn ($data) => (int) \Illuminate\Support\Carbon::parse($data)->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        // Sempre oferece o ano anterior (tipico pedido de IR, fev/abr).
        $anoPadrao = (int) now()->year - 1;
        if (! in_array($anoPadrao, $anos, true)) {
            $anos[] = $anoPadrao;
            rsort($anos);
        }

        return $anos;
    }
}
