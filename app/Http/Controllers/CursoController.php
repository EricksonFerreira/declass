<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\Curso;
use App\Models\CursoAula;
use App\Services\BreadcrumbService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * EAD/AVA — gestao de cursos pela equipe: cadastro, trilha de
 * aulas (video embed), atribuicao a turmas e acompanhamento do
 * progresso dos alunos.
 */
class CursoController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Cursos EAD';
        $this->nomeFiltro = 'curso';

        $this->middleware('can:curso.index')->only('index');
        $this->middleware('can:curso.create')->only('create');
        $this->middleware('can:curso.store')->only('store');
        $this->middleware('can:curso.show')->only('show');
        $this->middleware('can:curso.destroy')->only('destroy');
        $this->middleware('can:curso.store')->only(['storeAula', 'destroyAula', 'sincronizarTurmas']);
        $this->middleware('can:curso.filtro')->only('filtro');
        $this->middleware('can:curso.removerFiltro')->only('removerFiltro');
    }

    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);

        $query = Curso::query()
            ->withCount('aulas')
            ->with('turmas')
            ->orderBy('nome');

        $cursos = $this->aplicarFiltros($query, $itensFiltered)
            ->paginate(12)
            ->withQueryString();

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('curso.index', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Cursos EAD', 'Vida Acadêmica'),
            'cursos' => $cursos,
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
        session()->put("$this->nomeFiltro.urlPadrao", 'curso');
        session()->put("$this->nomeFiltro.rotaRedirect", 'curso.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            ['name' => 'nome', 'label' => 'Curso', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    public function obterFiltrosSecundarios(): array
    {
        return [
            [
                'name' => 'visibilidade', 'label' => 'Visibilidade no portal', 'type' => 'select',
                'typeWhere' => 'where',
                'options' => [
                    ['value' => 'com_turma', 'label' => 'Com turma vinculada', 'selected' => false],
                    ['value' => 'sem_turma', 'label' => 'Sem turma (invisível no portal)', 'selected' => false],
                ],
            ],
        ];
    }

    /** Aplica os filtros de sessao — visibilidade e calculada, nao coluna. */
    private function aplicarFiltros($query, array $filters)
    {
        foreach ($filters as $field => $value) {
            if (! is_array($value) || ! array_key_exists('valor', $value)) {
                continue;
            }

            $typeWhere = $value['typeWhere'] ?? 'where';
            $val = $value['valor'];

            if ($field === 'visibilidade') {
                if ($val === 'sem_turma') {
                    $query->doesntHave('turmas');
                } elseif ($val === 'com_turma') {
                    $query->has('turmas');
                }

                continue;
            }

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
        return view('curso.add-edit', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbCreate('Cursos EAD', 'curso.index', 'Novo curso', 'Vida Acadêmica'),
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome' => 'required|string|max:150',
            'descricao' => 'nullable|string|max:2000',
        ]);

        $curso = Curso::create($dados);

        return redirect()->route('curso.show', $curso)
            ->with('success', 'Curso criado — adicione as aulas da trilha.');
    }

    public function show(Curso $curso)
    {
        return view('curso.show', [
            'titulo' => $curso->nome,
            'curso' => $curso->load(['aulas', 'turmas']),
            'turmasDisponiveis' => \App\Models\Turma::query()
                ->with(['anoLetivo', 'etapa'])
                ->whereHas('anoLetivo', fn ($q) => $q->whereIn('status', ['letivo', 'planejamento']))
                ->orderBy('nome')
                ->get(['id', 'nome', 'ano_letivo_id', 'etapa_id']),
        ]);
    }

    public function destroy(Curso $curso)
    {
        $curso->delete();

        return redirect()->route('curso.index')->with('success', 'Curso removido.');
    }

    public function storeAula(Request $request, Curso $curso)
    {
        $dados = $request->validate([
            'titulo' => 'required|string|max:150',
            'video_url' => 'nullable|url|max:300',
            'descricao' => 'nullable|string|max:2000',
            'duracao_min' => 'nullable|integer|min:1|max:600',
        ]);

        $dados['ordem'] = (int) $curso->aulas()->max('ordem') + 1;

        $curso->aulas()->create($dados);

        return back()->with('success', 'Aula adicionada à trilha.');
    }

    public function destroyAula(CursoAula $aula)
    {
        $aula->delete();

        return back()->with('success', 'Aula removida.');
    }

    /** Atribui/remove turmas do curso — alunos delas passam a ver no portal. */
    public function sincronizarTurmas(Request $request, Curso $curso)
    {
        $dados = $request->validate([
            'turmas' => 'nullable|array',
            'turmas.*' => 'exists:turmas,id',
        ]);

        $curso->turmas()->sync($dados['turmas'] ?? []);

        return back()->with('success', 'Turmas atualizadas — alunos já veem o curso no portal.');
    }
}
