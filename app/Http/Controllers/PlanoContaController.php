<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\PlanoConta;
use App\Services\BreadcrumbService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Plano de contas multinivel: arvore de receitas e despesas com
 * codigo hierarquico sugerido automaticamente. A exclusao so e
 * permitida em contas sem filhos e sem lancamentos vinculados.
 */
class PlanoContaController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Plano de contas';
        $this->nomeFiltro = 'plano_contas';

        $this->middleware('can:plano_contas.index')->only('index');
        $this->middleware('can:plano_contas.create')->only(['create', 'store']);
        $this->middleware('can:plano_contas.update')->only(['edit', 'update']);
        $this->middleware('can:plano_contas.destroy')->only('destroy');
        $this->middleware('can:plano_contas.filtro')->only('filtro');
        $this->middleware('can:plano_contas.removerFiltro')->only('removerFiltro');
    }

    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);

        $query = PlanoConta::query()->with('parent')->orderBy('codigo');

        // arvore pequena e hierarquica — sem paginacao para nao quebrar a leitura
        $contas = $this->aplicarFiltros($query, $itensFiltered)->get();

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('plano_contas.index', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Plano de contas', 'Financeiro'),
            'contas' => $contas,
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
        session()->put("$this->nomeFiltro.urlPadrao", 'plano-contas');
        session()->put("$this->nomeFiltro.rotaRedirect", 'plano_contas.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            ['name' => 'nome', 'label' => 'Conta', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    public function obterFiltrosSecundarios(): array
    {
        return [
            [
                'name' => 'tipo', 'label' => 'Tipo', 'type' => 'select',
                'typeWhere' => 'where', 'options' => ['receita' => 'Receita', 'despesa' => 'Despesa'],
            ],
            [
                'name' => 'ativo', 'label' => 'Situação', 'type' => 'select',
                'typeWhere' => 'where', 'options' => ['1' => 'Ativa', '0' => 'Inativa'],
            ],
        ];
    }

    /** Aplica os filtros de sessao — todos em colunas diretas da conta. */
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
        return view('plano_contas.form', [
            'titulo' => 'Nova conta',
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Nova conta', 'Plano de contas'),
            'conta' => null,
            'pais' => PlanoConta::query()->orderBy('codigo')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome' => 'required|string|max:120',
            'tipo' => 'required|in:receita,despesa',
            'parent_id' => 'nullable|exists:plano_contas,id',
        ]);

        $empresaId = (int) app(\App\Support\EmpresaContext::class)->empresaId();

        $parent = ! empty($dados['parent_id'])
            ? PlanoConta::query()->findOrFail($dados['parent_id'])
            : null;

        // filho herda o tipo do pai — a arvore separa receita de despesa
        $codigo = PlanoConta::proximoCodigo($empresaId, $parent?->id, $parent?->codigo ?? '');

        PlanoConta::create([
            'empresa_id' => $empresaId,
            'parent_id' => $parent?->id,
            'codigo' => $codigo,
            'nome' => $dados['nome'],
            'tipo' => $parent?->tipo ?? $dados['tipo'],
            'ativo' => true,
        ]);

        return redirect()->route('plano_contas.index')->with('success', "Conta {$codigo} criada.");
    }

    public function edit(PlanoConta $planoConta)
    {
        return view('plano_contas.form', [
            'titulo' => 'Editar conta',
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Editar conta', 'Plano de contas'),
            'conta' => $planoConta,
            'pais' => collect(),
        ]);
    }

    public function update(Request $request, PlanoConta $planoConta)
    {
        $dados = $request->validate([
            'nome' => 'required|string|max:120',
            'ativo' => 'nullable|boolean',
        ]);

        $planoConta->update([
            'nome' => $dados['nome'],
            'ativo' => $request->boolean('ativo'),
        ]);

        return redirect()->route('plano_contas.index')->with('success', 'Conta atualizada.');
    }

    public function destroy(PlanoConta $planoConta)
    {
        if ($planoConta->filhos()->exists()) {
            return back()->with('error', 'Conta com subcontas — remova-as antes.');
        }

        $usada = \App\Models\ContaReceber::withoutGlobalScopes()->where('plano_conta_id', $planoConta->id)->exists()
            || \App\Models\Despesa::withoutGlobalScopes()->where('plano_conta_id', $planoConta->id)->exists();

        if ($usada) {
            return back()->with('error', 'Conta já usada em lançamentos — inative em vez de excluir.');
        }

        $planoConta->delete();

        return back()->with('success', 'Conta removida.');
    }
}
