<?php

namespace App\Http\Controllers;

use App\Models\Escola;
use App\Services\BreadcrumbService;
use App\Services\RelatorioTransporteService;
use App\Support\EscolaContext;
use Illuminate\Http\Request;

class RelatorioTransporteController extends BaseController
{
    public function __construct(
        protected RelatorioTransporteService $relatorioService,
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->middleware('can:relatorio_transporte.index')->only(['index', 'exportExcel', 'exportPdf']);
    }

    /**
     * Ocupacao do transporte: rotas com veiculo, capacidade,
     * passageiros ativos e percentual de ocupacao.
     */
    public function index(Request $request)
    {
        $filtros = $request->only(['escola_id', 'situacao', 'apenas_ativas']);
        $filtros['apenas_ativas'] = $request->boolean('apenas_ativas');

        if (app(EscolaContext::class)->filtrar()) {
            unset($filtros['escola_id']);
        }

        $linhas = $this->relatorioService->relatorio($filtros);
        $resumo = $this->relatorioService->resumo($filtros);

        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('Relatório de Transporte', 'Relatórios');

        return view('relatorio_transporte.index', [
            'titulo' => 'Relatório de Transporte',
            'breadcrumb' => $breadcrumb,
            'linhas' => $linhas,
            'resumo' => $resumo,
            'filtros' => $filtros,
            'escolas' => Escola::query()->orderBy('nome')->get(['id', 'nome']),
            'situacoes' => [
                'sem_veiculo' => 'Sem veículo',
                'sem_capacidade' => 'Sem capacidade',
                'superlotada' => 'Superlotada (>100%)',
                'lotada' => 'Lotada (≥90%)',
                'ok' => 'Com vagas',
            ],
        ]);
    }

    /** Colunas e linhas do relatorio para exportacao (mesmos filtros da tela). */
    private function dadosExportacao(Request $request): array
    {
        $filtros = $request->only(['escola_id', 'situacao', 'apenas_ativas']);
        $filtros['apenas_ativas'] = $request->boolean('apenas_ativas');

        if (app(EscolaContext::class)->filtrar()) {
            unset($filtros['escola_id']);
        }

        $situacoes = [
            'sem_veiculo' => 'Sem veículo',
            'sem_capacidade' => 'Sem capacidade',
            'superlotada' => 'Superlotada',
            'lotada' => 'Lotada',
            'ok' => 'Com vagas',
        ];

        $cabecalhos = ['Rota', 'Escola', 'Veículo', 'Capacidade', 'Passageiros', 'Vagas livres', 'Ocupação %', 'Situação'];
        $linhas = $this->relatorioService->relatorio($filtros)->map(function ($l) use ($situacoes) {
            $veiculo = $l['veiculo']
                ? trim(($l['veiculo']->placa ?? '').' '.($l['veiculo']->modelo ?? ''))
                : '—';

            return [
                $l['rota']->nome ?? '—',
                $l['escola'] ?? '—',
                $veiculo,
                $l['capacidade'] ?? '—',
                $l['passageiros'],
                $l['vagas_livres'] ?? '—',
                $l['pct'] !== null ? number_format((float) $l['pct'], 1, ',', '.') : '—',
                $situacoes[$l['situacao']] ?? $l['situacao'],
            ];
        })->all();

        return [$cabecalhos, $linhas];
    }

    /** Exporta o relatorio filtrado em planilha XLSX. */
    public function exportExcel(Request $request, \App\Services\RelatorioExportService $export)
    {
        [$cabecalhos, $linhas] = $this->dadosExportacao($request);

        return $export->excelDownload('Relatório de Transporte', $cabecalhos, $linhas, 'relatorio-transporte.xlsx');
    }

    /** Exporta o relatorio filtrado em PDF (paisagem). */
    public function exportPdf(Request $request, \App\Services\RelatorioExportService $export)
    {
        [$cabecalhos, $linhas] = $this->dadosExportacao($request);

        return $export->pdfDownload('Relatório de Transporte', $cabecalhos, $linhas, 'relatorio-transporte.pdf');
    }
}

