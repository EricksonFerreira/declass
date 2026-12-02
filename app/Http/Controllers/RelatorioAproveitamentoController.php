<?php

namespace App\Http\Controllers;

use App\Models\AnoLetivo;
use App\Models\Escola;
use App\Models\Etapa;
use App\Models\Turma;
use App\Services\BreadcrumbService;
use App\Services\RelatorioAproveitamentoService;
use App\Support\EscolaContext;
use Illuminate\Http\Request;

class RelatorioAproveitamentoController extends BaseController
{
    public function __construct(
        protected RelatorioAproveitamentoService $relatorioService,
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->middleware('can:relatorio_aproveitamento.index')->only(['index', 'exportExcel', 'exportPdf']);
    }

    /**
     * Aproveitamento academico consolidado por turma:
     * alunos, media geral, aprovados (>= 7) e cobertura.
     */
    public function index(Request $request)
    {
        $filtros = $request->only(['escola_id', 'ano_letivo_id', 'etapa_id', 'turma_id', 'turno', 'situacao']);
        $dados = $this->dadosFiltrados($filtros);

        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('Relatório de Aproveitamento', 'Relatórios');

        return view('relatorio_aproveitamento.index', [
            'titulo' => 'Relatório de Aproveitamento',
            'breadcrumb' => $breadcrumb,
            'linhas' => $dados['linhas'],
            'resumo' => $dados['resumo'],
            'filtros' => $filtros,
            'escolas' => Escola::query()->orderBy('nome')->get(['id', 'nome']),
            'anosLetivos' => AnoLetivo::query()->orderBy('ano', 'desc')->get(['id', 'ano']),
            'etapas' => Etapa::query()->orderBy('nome')->get(['id', 'nome']),
            'turnos' => \App\Models\Turma::query()->whereNotNull('turno')->distinct()->orderBy('turno')->pluck('turno')->filter()->values(),
            'turmas' => Turma::query()->orderBy('nome')->get(['id', 'nome']),
            'notaAprovacao' => RelatorioAproveitamentoService::NOTA_APROVACAO,
        ]);
    }

    /**
     * Linhas do relatorio com os mesmos filtros da tela: ano letivo em
     * curso por padrao, escola do contexto e situacao de decisao.
     */
    private function dadosFiltrados(array $filtros): array
    {
        // Padrao: ano letivo em curso quando o usuario nao filtrou nada.
        if (empty($filtros['ano_letivo_id'])) {
            $filtros['ano_letivo_id'] = AnoLetivo::query()->where('status', 'letivo')->orderByDesc('ano')->value('id');
        }

        // O service usa DB::table (sem escopo global): com escola ativa no
        // contexto, forca o filtro para a unidade selecionada.
        $escolaContexto = app(EscolaContext::class);
        if ($escolaContexto->filtrar()) {
            $filtros['escola_id'] = $escolaContexto->escolaId();
        }

        $dados = $this->relatorioService->porTurma($filtros);

        // Situacao para decisao: em risco (<60% aprovacao) vs boas (>=80%)
        $situacao = $filtros['situacao'] ?? null;
        if ($situacao) {
            $dados['linhas'] = $dados['linhas']->filter(function ($l) use ($situacao) {
                $pct = $l['pct_aprovacao'];
                if ($situacao === 'risco') {
                    return $pct !== null && $pct < 60;
                }

                return $pct !== null && $pct >= 80;
            })->values();
        }

        return $dados;
    }

    /** Colunas e linhas do relatorio para exportacao. */
    private function dadosExportacao(Request $request): array
    {
        $dados = $this->dadosFiltrados($request->only(['escola_id', 'ano_letivo_id', 'etapa_id', 'turma_id', 'turno', 'situacao']));

        $cabecalhos = ['Turma', 'Escola', 'Etapa', 'Ano letivo', 'Alunos', 'Com média', 'Média geral', 'Aprovados', '% aprovação'];
        $linhas = $dados['linhas']->map(fn ($l) => [
            $l['turma'],
            $l['escola'],
            $l['etapa'],
            $l['ano_letivo'],
            $l['alunos'],
            $l['alunos_com_media'],
            $l['media_geral'] !== null ? number_format((float) $l['media_geral'], 1, ',', '.') : '—',
            $l['aprovados'],
            $l['pct_aprovacao'] !== null ? number_format((float) $l['pct_aprovacao'], 1, ',', '.') : '—',
        ])->all();

        return [$cabecalhos, $linhas];
    }

    /** Exporta o relatorio filtrado em planilha XLSX. */
    public function exportExcel(Request $request, \App\Services\RelatorioExportService $export)
    {
        [$cabecalhos, $linhas] = $this->dadosExportacao($request);

        return $export->excelDownload('Relatório de Aproveitamento', $cabecalhos, $linhas, 'relatorio-aproveitamento.xlsx');
    }

    /** Exporta o relatorio filtrado em PDF (paisagem). */
    public function exportPdf(Request $request, \App\Services\RelatorioExportService $export)
    {
        [$cabecalhos, $linhas] = $this->dadosExportacao($request);

        return $export->pdfDownload('Relatório de Aproveitamento', $cabecalhos, $linhas, 'relatorio-aproveitamento.pdf');
    }
}

