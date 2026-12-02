<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\AnoLetivo;
use App\Services\BreadcrumbService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use App\Services\HorarioExportService;
use App\Services\PdfService;
use App\Services\TurmaGradeService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Visao geral das grades horarias: lista as turmas da escola
 * atual e exporta todas as grades em XLSX (uma aba por turma)
 * ou PDF consolidado.
 */
class HorarioController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        protected TurmaGradeService $gradeService,
        protected HorarioExportService $exportService,
        protected PdfService $pdfService,
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Grades de Horário';
        $this->nomeFiltro = 'horarios';

        $this->middleware('can:horarios.index')->only(['index']);
        $this->middleware('can:horarios.exportar')->only(['exportar']);
        $this->middleware('can:horarios.vincular')->only(['vincular']);
        $this->middleware('can:horarios.gerar')->only(['gerar', 'gerarTodas']);
        $this->middleware('can:horarios.filtro')->only('filtro');
        $this->middleware('can:horarios.removerFiltro')->only('removerFiltro');
    }

    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);
        $valorFiltro = function (string $campo) use ($itensFiltered) {
            $v = $itensFiltered[$campo]['valor'] ?? null;

            return ($v === null || $v === '') ? null : $v;
        };

        $anoLetivoId = ($v = $valorFiltro('ano_letivo_id')) !== null ? (int) $v : null;
        $escolaId = ($v = $valorFiltro('escola_id')) !== null ? (int) $v : null;
        $turno = $valorFiltro('turno');
        $horarioId = $valorFiltro('horario_id');
        $turmaNome = $valorFiltro('turma_nome');

        $query = \App\Models\Turma::query()
            ->where('ativo', 'S')
            ->with(['escola', 'anoLetivo:id,ano', 'etapa:id,nome', 'horario:id,nome'])
            ->orderBy('nome');

        if ($turmaNome) {
            $query->where('nome', 'like', '%'.$turmaNome.'%');
        }
        if ($anoLetivoId) {
            $query->where('ano_letivo_id', $anoLetivoId);
        }
        if ($escolaId) {
            $query->where('escola_id', $escolaId);
        }
        if ($turno) {
            $query->where('turno', $turno);
        }
        if ($horarioId === 'sem') {
            $query->whereNull('horario_id');
        } elseif ($horarioId) {
            $query->where('horario_id', (int) $horarioId);
        }

        $turmas = $query->get()->map(function ($t) {
            $t->ano_ativo = $t->anoLetivo?->esta_ativo ?? false;
            $t->aulas_count = \App\Models\HorarioTurma::query()->where('turma_id', $t->id)->count();
            $t->tem_matriz = \App\Models\HorarioSlot::query()
                ->when($t->horario_id, fn ($q) => $q->where('horario_id', $t->horario_id))
                ->when(! $t->horario_id && $t->escola_id && $t->turno,
                    fn ($q) => $q->where('escola_id', $t->escola_id)->where('turno', $t->turno))
                ->when(! $t->horario_id && ! ($t->escola_id && $t->turno), fn ($q) => $q->whereRaw('1 = 0'))
                ->exists();

            return $t;
        });

        $anosLetivos = AnoLetivo::query()->orderByDesc('ano')->get(['id', 'ano', 'escola_id']);

        // Arvore de collapses: escola > ano letivo > turno > turmas.
        $grupos = $turmas->groupBy('escola_id')
            ->map(function ($porEscola, $escolaId) {
                return [
                    'id' => $escolaId,
                    'escola' => $porEscola->first()->escola,
                    'total' => $porEscola->count(),
                    'anos' => $porEscola->groupBy('ano_letivo_id')
                        ->map(function ($porAno, $anoId) {
                            return [
                                'id' => $anoId,
                                'ano' => $porAno->first()->anoLetivo->ano ?? '—',
                                'total' => $porAno->count(),
                                'turnos' => $porAno->groupBy('turno')
                                    ->map(fn ($porTurno, $turno) => [
                                        'turno' => $turno,
                                        'label' => \App\Models\Turma::TURNOS[$turno] ?? $turno,
                                        'total' => $porTurno->count(),
                                        'turmas' => $porTurno->sortBy('nome')->values(),
                                    ])
                                    ->sortBy(fn ($g) => array_search($g['turno'], array_keys(\App\Models\Turma::TURNOS)))
                                    ->values(),
                            ];
                        })
                        ->sortByDesc('ano')
                        ->values(),
                ];
            })
            ->sortBy(fn ($g) => $g['escola']->nome ?? '')
            ->values();

        $matrizes = \App\Models\Horario::query()
            ->where('empresa_id', auth()->user()->empresa_id)
            ->withCount('slots')
            ->orderBy('nome')
            ->get(['id', 'nome', 'escola_id', 'turno', 'ativo']);

        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('Grades de Horário', 'Estrutura Acadêmica');

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('horarios.index', [
            'filters' => $filters,
            'itensFiltered' => $itensFiltered,
            'additionalFilters' => $additionalFilters,
            'nomeFiltro' => $this->nomeFiltro,
            'turmas' => $turmas,
            'grupos' => $grupos,
            'anosLetivos' => $anosLetivos,
            'anoLetivoId' => $anoLetivoId,
            'matrizes' => $matrizes,
            'matrizesJs' => $matrizes->map(fn ($m) => [
                'id' => $m->id, 'nome' => $m->nome, 'escola_id' => $m->escola_id,
                'turno' => $m->turno, 'slots' => $m->slots_count, 'ativo' => $m->ativo,
            ])->values(),
            'escolas' => \App\Models\Escola::query()->orderBy('nome')->pluck('nome', 'id')->all(),
            'turnos' => \App\Models\Turma::TURNOS,
            'filtros' => [
                'escola_id' => $escolaId,
                'turno' => $turno,
                'horario_id' => $horarioId,
            ],
            'breadcrumb' => $breadcrumb,
        ])->with('titulo', $this->titulo);
    }

    /**
     * Vincula uma matriz de horario (escola+turno compativeis) a
     * uma turma que esta sem grade. A partir dai a turma usa os
     * slots dessa matriz especifica.
     */
    public function filtro(Request $request)
    {
        $this->criarFiltros($request, $this->nomeFiltro);

        return $this->redirecionaRotaRedirect($this->nomeFiltro);
    }

    public function removerFiltro(Request $request)
    {
        $this->removeSessao($this->nomeFiltro, $request->input('atributo'));

        return $this->redirecionaRotaRedirect($this->nomeFiltro);
    }

    public function configurarSessao()
    {
        session()->put("$this->nomeFiltro.urlPadrao", 'horarios');
        session()->put("$this->nomeFiltro.rotaRedirect", 'horarios.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            ['name' => 'turma_nome', 'label' => 'Turma', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    public function obterFiltrosSecundarios(): array
    {
        return [
            [
                'name' => 'escola_id', 'label' => 'Escola', 'type' => 'select',
                'typeWhere' => 'where', 'options' => \App\Models\Escola::query()->orderBy('nome')->pluck('nome', 'id')->all(),
            ],
            [
                'name' => 'ano_letivo_id', 'label' => 'Ano letivo', 'type' => 'select',
                'typeWhere' => 'where', 'options' => AnoLetivo::query()->orderByDesc('ano')->pluck('ano', 'id')->all(),
            ],
            [
                'name' => 'turno', 'label' => 'Turno', 'type' => 'select',
                'typeWhere' => 'where', 'options' => \App\Models\Turma::TURNOS,
            ],
            [
                'name' => 'horario_id', 'label' => 'Matriz', 'type' => 'select',
                'typeWhere' => 'where',
                'options' => ['sem' => 'Sem matriz vinculada'] + \App\Models\Horario::query()->orderBy('nome')->pluck('nome', 'id')->all(),
            ],
        ];
    }

    /** Anos letivos inativos sao imutaveis: nada de gerar/vincular grades neles. */
    private function anoLetivoEditavelOuErro(\App\Models\Turma $turma)
    {
        if (! ($turma->anoLetivo?->esta_ativo ?? false)) {
            return redirect()->route('horarios.index')
                ->with('error', "O ano letivo da turma {$turma->nome} não está ativo — grades de anos encerrados não podem ser alteradas.");
        }

        return null;
    }

    public function vincular(Request $request, $turmaId)
    {
        $turma = \App\Models\Turma::query()
            ->where('empresa_id', auth()->user()->empresa_id)
            ->findOrFail($turmaId);

        if ($bloqueio = $this->anoLetivoEditavelOuErro($turma)) {
            return $bloqueio;
        }

        $data = $request->validate([
            'horario_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('horarios', 'id')
                    ->where('empresa_id', $turma->empresa_id)
                    ->where('escola_id', $turma->escola_id)
                    ->where('turno', $turma->turno),
            ],
        ], [], ['horario_id' => 'matriz de horários']);

        $turma->update(['horario_id' => $data['horario_id']]);

        $matriz = \App\Models\Horario::find($data['horario_id']);

        return redirect()->route('horarios.index', $request->only(['ano_letivo_id', 'escola_id', 'turno', 'horario_id']))
            ->with('success', "Matriz \"{$matriz->nome}\" vinculada à turma {$turma->nome}.");
    }

    /**
     * Gera a grade automaticamente para uma turma: distribui a carga
     * semanal das disciplinas nos slots vagos da matriz, espalhando
     * pelos dias e evitando conflito de professor entre turmas.
     */
    public function gerar(Request $request, $turmaId, \App\Services\GeradorGradeService $gerador)
    {
        $turma = \App\Models\Turma::query()
            ->where('empresa_id', auth()->user()->empresa_id)
            ->findOrFail($turmaId);

        if ($bloqueio = $this->anoLetivoEditavelOuErro($turma)) {
            return $bloqueio;
        }

        $resumo = $gerador->gerar($turma);

        if ($resumo['sem_slots']) {
            return back()->with('error', "A turma {$turma->nome} não tem matriz de horários com slots — vincule uma matriz antes de gerar.");
        }

        $msg = "Grade da turma {$turma->nome}: {$resumo['colocadas']} aula(s) posicionadas.";
        if ($resumo['pendentes']) {
            $detalhe = collect($resumo['pendentes'])->map(fn ($n, $d) => "{$d} ({$n})")->implode(', ');
            $msg .= " Não couberam: {$detalhe} — amplie a matriz ou ajuste a carga horária.";
        }

        return redirect()->route('horarios.index', $request->only(['ano_letivo_id', 'escola_id', 'turno', 'horario_id']))
            ->with($resumo['pendentes'] ? 'warning' : 'success', $msg);
    }

    /** Gera a grade de todas as turmas com matriz e carga pendentes. */
    public function gerarTodas(Request $request, \App\Services\GeradorGradeService $gerador)
    {
        $turmas = \App\Models\Turma::query()
            ->where('empresa_id', auth()->user()->empresa_id)
            ->where('ativo', 'S')
            ->whereNotNull('horario_id')
            ->whereHas('anoLetivo', fn ($q) => $q->where('ativo', 'S'))
            ->when($request->integer('ano_letivo_id'), fn ($q, $ano) => $q->where('ano_letivo_id', $ano))
            ->when($request->integer('escola_id'), fn ($q, $escola) => $q->where('escola_id', $escola))
            ->orderBy('nome')
            ->get();

        $totalColocadas = 0;
        $turmasComPendencia = [];
        foreach ($turmas as $turma) {
            $resumo = $gerador->gerar($turma);
            $totalColocadas += $resumo['colocadas'];
            if ($resumo['pendentes']) {
                $turmasComPendencia[] = $turma->nome;
            }
        }

        $msg = "Geração em lote: {$totalColocadas} aula(s) posicionadas em {$turmas->count()} turma(s).";
        if ($turmasComPendencia) {
            $msg .= ' Ficaram pendências em: '.implode(', ', $turmasComPendencia).'.';
        }

        return redirect()->route('horarios.index', $request->only(['ano_letivo_id', 'escola_id', 'turno', 'horario_id']))
            ->with($turmasComPendencia ? 'warning' : 'success', $msg);
    }

    public function exportar(Request $request)
    {
        $data = $request->validate([
            'formato' => ['required', 'in:xlsx,pdf'],
            'exibir' => ['nullable', 'in:disciplina,professor'],
            'ano_letivo_id' => ['nullable', 'integer', 'exists:anos_letivos,id'],
        ]);

        $comProfessor = ($data['exibir'] ?? 'disciplina') === 'professor';

        $query = \App\Models\Turma::query()
            ->where('ativo', 'S')
            ->with(['escola', 'anoLetivo:id,ano', 'etapa:id,nome'])
            ->orderBy('nome');

        if (! empty($data['ano_letivo_id'])) {
            $query->where('ano_letivo_id', $data['ano_letivo_id']);
        }

        $turmas = $query->get();
        abort_if($turmas->isEmpty(), 404, 'Nenhuma turma encontrada para exportar.');

        $sufixo = $comProfessor ? '-com-professores' : '';

        if ($data['formato'] === 'xlsx') {
            $spreadsheet = $this->exportService->planilha($turmas, $comProfessor);

            return new StreamedResponse(function () use ($spreadsheet) {
                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                $writer->save('php://output');
            }, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="grades-horarias'.$sufixo.'.xlsx"',
                'Cache-Control' => 'max-age=0',
            ]);
        }

        $itensPdf = $this->exportService->dadosPdf($turmas, $comProfessor);

        return $this->pdfService->download(
            'pdf.horarios-todas',
            [
                'turmas' => $itensPdf,
                'empresaPdf' => ($itensPdf[0]['turma'] ?? null)?->escola?->empresa,
                'dias' => \App\Models\HorarioSlot::DIAS,
                'comProfessor' => $comProfessor,
            ],
            'grades-horarias'.$sufixo.'.pdf',
            'a4',
            'landscape'
        );
    }
}
