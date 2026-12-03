<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\Aluno;
use App\Models\Competencia;
use App\Models\CompetenciaAvaliacao;
use App\Services\BreadcrumbService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Avaliacao por competencias (BNCC): catalogo da empresa, marcacao
 * dos niveis por aluno e relatorio descritivo individual.
 */
class CompetenciaController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Competências e habilidades';
        $this->nomeFiltro = 'competencia';

        $this->middleware('can:competencia.index')->only('index');
        $this->middleware('can:competencia.create')->only('create');
        $this->middleware('can:competencia.store')->only('store');
        $this->middleware('can:competencia.destroy')->only('destroy');
        $this->middleware('can:competencia.avaliar')->only(['avaliar', 'salvarAvaliacao']);
        $this->middleware('can:competencia.relatorio')->only('relatorio');
        $this->middleware('can:competencia.filtro')->only('filtro');
        $this->middleware('can:competencia.removerFiltro')->only('removerFiltro');
    }

    /** Catalogo de competencias da empresa. */
    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);

        $query = Competencia::query()
            ->with(['disciplina', 'etapa'])
            ->orderBy('codigo')
            ->orderBy('descricao');

        $competencias = $this->aplicarFiltros($query, $itensFiltered)
            ->paginate(20)
            ->withQueryString();

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('competencia.index', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Competências', 'Vida Acadêmica'),
            'competencias' => $competencias,
            'niveis' => CompetenciaAvaliacao::NIVEIS,
            'filters' => $filters,
            'itensFiltered' => $itensFiltered,
            'additionalFilters' => $additionalFilters,
            'nomeFiltro' => $this->nomeFiltro,
        ]);
    }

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
        session()->put("$this->nomeFiltro.urlPadrao", 'competencias');
        session()->put("$this->nomeFiltro.rotaRedirect", 'competencia.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            ['name' => 'descricao', 'label' => 'Descrição', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    public function obterFiltrosSecundarios(): array
    {
        return [
            ['name' => 'codigo', 'label' => 'Código BNCC', 'type' => 'text', 'typeWhere' => 'like'],
            [
                'name' => 'disciplina_id', 'label' => 'Disciplina', 'type' => 'select',
                'typeWhere' => 'where',
                'options' => \App\Models\Disciplina::query()->orderBy('nome')->get(['id', 'nome'])
                    ->map(fn ($d) => ['value' => $d->id, 'label' => $d->nome, 'selected' => false])->values()->all(),
            ],
            [
                'name' => 'etapa_id', 'label' => 'Etapa', 'type' => 'select',
                'typeWhere' => 'where',
                'options' => \App\Models\Etapa::query()->orderBy('nome')->get(['id', 'nome'])
                    ->map(fn ($e) => ['value' => $e->id, 'label' => $e->nome, 'selected' => false])->values()->all(),
            ],
        ];
    }

    /** Aplica os filtros de sessao — colunas diretas da competencia. */
    private function aplicarFiltros($query, array $filters)
    {
        foreach ($filters as $field => $value) {
            if (! is_array($value) || ! array_key_exists('valor', $value)) {
                continue;
            }

            $typeWhere = $value['typeWhere'] ?? 'where';
            $val = $value['valor'];

            if ($typeWhere === 'like') {
                $query->where($field, 'like', '%'.$val.'%');
            } else {
                $query->where($field, $val);
            }
        }

        return $query;
    }

    public function create()
    {
        return view('competencia.add-edit', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbCreate('Competências', 'competencia.index', 'Nova competência', 'Vida Acadêmica'),
            'disciplinas' => \App\Models\Disciplina::query()->orderBy('nome')->get(['id', 'nome']),
            'etapas' => \App\Models\Etapa::query()->orderBy('nome')->get(['id', 'nome']),
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'codigo' => 'nullable|string|max:20',
            'descricao' => 'required|string|max:400',
            'disciplina_id' => 'nullable|exists:disciplinas,id',
            'etapa_id' => 'nullable|exists:etapas,id',
        ]);

        Competencia::create($dados);

        return redirect()->route('competencia.index')->with('success', 'Competência cadastrada.');
    }

    public function destroy(Competencia $competencia)
    {
        if (CompetenciaAvaliacao::withoutGlobalScopes()->where('competencia_id', $competencia->id)->exists()) {
            return back()->with('error', 'Competência já avaliada em alunos — inative em vez de excluir.');
        }

        $competencia->delete();

        return back()->with('success', 'Competência removida.');
    }

    /** Tela de marcacao dos niveis do aluno por periodo. */
    public function avaliar(Request $request, Aluno $aluno)
    {
        $matricula = $aluno->matriculas()->with('turma.etapa')->latest('id')->first();
        abort_unless($matricula, 404);

        $periodos = \App\Models\PeriodoLetivo::query()
            ->where('ano_letivo_id', $matricula->ano_letivo_id)
            ->orderBy('ordem')
            ->get(['id', 'nome']);

        $periodoId = (int) $request->input('periodo_letivo_id') ?: (int) ($periodos->first()->id ?? 0);

        // competencias da etapa do aluno + as sem etapa definida (gerais)
        $competencias = Competencia::query()
            ->with('disciplina')
            ->where('ativo', true)
            ->where(function ($q) use ($matricula) {
                $q->whereNull('etapa_id')
                    ->orWhere('etapa_id', $matricula->turma->etapa_id);
            })
            ->orderBy('codigo')
            ->orderBy('descricao')
            ->get();

        $avaliacoes = CompetenciaAvaliacao::query()
            ->where('matricula_id', $matricula->id)
            ->where('periodo_letivo_id', $periodoId)
            ->get()
            ->keyBy('competencia_id');

        return view('competencia.avaliar', [
            'titulo' => 'Avaliação por competências — '.$aluno->pessoa->nome,
            'aluno' => $aluno,
            'matricula' => $matricula,
            'periodos' => $periodos,
            'periodoId' => $periodoId,
            'competencias' => $competencias,
            'avaliacoes' => $avaliacoes,
            'niveis' => CompetenciaAvaliacao::NIVEIS,
        ]);
    }

    /** Grava as marcacoes do aluno — uma por competencia/periodo. */
    public function salvarAvaliacao(Request $request, Aluno $aluno)
    {
        $dados = $request->validate([
            'periodo_letivo_id' => 'required|exists:periodos_letivos,id',
            'niveis' => 'required|array',
            'niveis.*' => 'nullable|in:'.implode(',', array_keys(CompetenciaAvaliacao::NIVEIS)),
            'observacoes' => 'nullable|array',
            'observacoes.*' => 'nullable|string|max:2000',
        ]);

        $matricula = $aluno->matriculas()->latest('id')->first();
        abort_unless($matricula, 404);

        foreach ($dados['niveis'] as $competenciaId => $nivel) {
            if (! $nivel) {
                continue;
            }

            CompetenciaAvaliacao::withoutGlobalScopes()->updateOrCreate(
                [
                    'competencia_id' => (int) $competenciaId,
                    'matricula_id' => $matricula->id,
                    'periodo_letivo_id' => (int) $dados['periodo_letivo_id'],
                ],
                [
                    'empresa_id' => $matricula->empresa_id,
                    'nivel' => $nivel,
                    'observacao' => $dados['observacoes'][$competenciaId] ?? null,
                ]
            );
        }

        return redirect()->route('competencia.avaliar', ['aluno' => $aluno, 'periodo_letivo_id' => $dados['periodo_letivo_id']])
            ->with('success', 'Avaliações de competências gravadas.');
    }

    /** Relatorio descritivo individual do aluno por periodo. */
    public function relatorio(Request $request, Aluno $aluno)
    {
        $matricula = $aluno->matriculas()->with(['turma.etapa', 'turma.anoLetivo'])->latest('id')->first();
        abort_unless($matricula, 404);

        $periodoId = (int) $request->input('periodo_letivo_id');

        $avaliacoes = CompetenciaAvaliacao::query()
            ->with(['competencia.disciplina'])
            ->where('matricula_id', $matricula->id)
            ->when($periodoId, fn ($q) => $q->where('periodo_letivo_id', $periodoId))
            ->where('nivel', '!=', 'nao_avaliado')
            ->get()
            ->sortBy('competencia.codigo')
            ->groupBy('competencia.disciplina.nome');

        $periodos = \App\Models\PeriodoLetivo::query()
            ->where('ano_letivo_id', $matricula->ano_letivo_id)
            ->orderBy('ordem')
            ->get(['id', 'nome']);

        return view('competencia.relatorio', [
            'titulo' => 'Relatório descritivo — '.$aluno->pessoa->nome,
            'aluno' => $aluno,
            'matricula' => $matricula,
            'avaliacoesPorDisciplina' => $avaliacoes,
            'periodos' => $periodos,
            'periodoId' => $periodoId,
            'periodoNome' => $periodos->firstWhere('id', $periodoId)?->nome ?? 'Todos os períodos',
        ]);
    }
}
