<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Mensalidade;
use Illuminate\Support\Collection;

/**
 * Bloqueio de servicos do portal por inadimplencia. A empresa escolhe
 * quais areas ficam bloqueadas (config bloqueio_inadimplencia, json)
 * quando qualquer aluno vinculado tem mensalidade vencida alem da
 * tolerancia. O financeiro nunca entra na lista — a familia precisa
 * ver e pagar a pendencia.
 */
class BloqueioInadimplenciaService
{
    /**
     * Servicos bloqueaveis e seus rotulos para a tela de configuracao.
     */
    public const SERVICOS = [
        'notas' => 'Notas e boletim',
        'tarefas' => 'Tarefas e materiais do classroom',
        'frequencia' => 'Frequência',
        'horarios' => 'Horários',
    ];

    /**
     * Verifica se o usuario tem algum aluno com mensalidade vencida
     * alem da tolerancia e devolve os servicos bloqueados para ele.
     *
     * @return array<int, string> servicos bloqueados (ex.: ['notas'])
     */
    public function servicosBloqueados(Collection $alunos, ?Empresa $empresa = null): array
    {
        $empresa = $empresa ?? Empresa::withoutGlobalScopes()->find(
            app(\App\Support\EmpresaContext::class)->empresaId()
        );

        $configurados = $empresa?->bloqueio_inadimplencia ?? [];
        if (! is_array($configurados) || $configurados === [] || $alunos->isEmpty()) {
            return [];
        }

        $tolerancia = (int) ($empresa->bloqueio_tolerancia_dias ?? 0);
        $limite = now()->subDays($tolerancia)->toDateString();

        $emAtraso = Mensalidade::query()
            ->whereHas('matricula', fn ($q) => $q->whereIn('aluno_id', $alunos->pluck('id')))
            ->where('status', 'pendente')
            ->where('vencimento', '<', $limite)
            ->exists();

        if (! $emAtraso) {
            return [];
        }

        return array_values(array_intersect($configurados, array_keys(self::SERVICOS)));
    }

    /**
     * Se o servico esta bloqueado para os alunos, devolve a resposta
     * de bloqueio (view amigavel); senao null e o fluxo segue normal.
     */
    public function respostaBloqueio(string $servico, Collection $alunos)
    {
        $bloqueados = $this->servicosBloqueados($alunos);

        if (! in_array($servico, $bloqueados, true)) {
            return null;
        }

        return response()->view('portal.bloqueado', [
            'titulo' => self::SERVICOS[$servico].' — acesso suspenso',
            'servicoLabel' => self::SERVICOS[$servico],
            'breadcrumb' => [['name' => 'Home', 'url' => route('portal.index')], ['name' => 'Acesso suspenso', 'active' => true]],
        ], 200);
    }
}
