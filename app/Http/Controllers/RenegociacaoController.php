<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\Aluno;
use App\Models\Renegociacao;
use App\Services\BreadcrumbService;
use App\Services\RenegociacaoService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Renegociacao de dividas: formulario a partir do extrato do aluno
 * (mensalidades filtradas), lista de acordos e cancelamento.
 */
class RenegociacaoController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        protected RenegociacaoService $service,
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Renegociações';
        $this->nomeFiltro = 'renegociacao';

        $this->middleware('can:renegociacao.index')->only('index');
        $this->middleware('can:renegociacao.create')->only('create');
        $this->middleware('can:renegociacao.store')->only('store');
        $this->middleware('can:renegociacao.cancelar')->only('cancelar');
        $this->middleware('can:renegociacao.filtro')->only('filtro');
        $this->middleware('can:renegociacao.removerFiltro')->only('removerFiltro');
    }

    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);

        $query = Renegociacao::query()
            ->with(['matricula.aluno.pessoa', 'itensNovos.mensalidade'])
            ->orderByDesc('id');

        $renegociacoes = $this->aplicarFiltros($query, $itensFiltered)->paginate(15);

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('renegociacao.index', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Renegociações', 'Financeiro'),
            'renegociacoes' => $renegociacoes,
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
        session()->put("$this->nomeFiltro.urlPadrao", 'financeiro/renegociacao');
        session()->put("$this->nomeFiltro.rotaRedirect", 'renegociacao.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            ['name' => 'aluno_nome', 'label' => 'Aluno', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    public function obterFiltrosSecundarios(): array
    {
        return [
            [
                'name' => 'status', 'label' => 'Situação', 'type' => 'select',
                'typeWhere' => 'where', 'options' => ['ativa' => 'Ativa', 'cancelada' => 'Cancelada'],
            ],
        ];
    }

    /** Aplica os filtros de sessao — aluno_nome filtra pela relacao matricula.aluno. */
    private function aplicarFiltros($query, array $filters)
    {
        foreach ($filters as $field => $value) {
            if (! is_array($value) || ! array_key_exists('valor', $value)) {
                continue;
            }

            $typeWhere = $value['typeWhere'] ?? 'where';
            $val = $value['valor'];

            if ($field === 'aluno_nome') {
                $query->whereHas('matricula.aluno.pessoa', fn ($q) => $q->where('nome', 'like', '%'.$val.'%'));
            } elseif ($typeWhere === 'like') {
                $query->where($field, 'like', '%'.$val.'%');
            } else {
                $query->where($field, $val);
            }
        }

        return $query;
    }

    public function create(Request $request)
    {
        $aluno = Aluno::with('pessoa')->findOrFail((int) $request->input('aluno_id'));
        $abertas = $this->service->abertasDoAluno($aluno->id);

        abort_if($abertas->isEmpty(), 422, 'O aluno não tem mensalidades em aberto para renegociar.');

        return view('renegociacao.create', [
            'titulo' => 'Nova Renegociação',
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbCreate('Renegociações', 'renegociacao.index', 'Nova Renegociação', 'Financeiro'),
            'aluno' => $aluno,
            'abertas' => $abertas,
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'aluno_id' => 'required|integer',
            'mensalidade_ids' => 'required|array|min:1',
            'mensalidade_ids.*' => 'integer',
            'desconto' => 'nullable|numeric|min:0',
            'acrescimo' => 'nullable|numeric|min:0',
            'parcelas' => 'required|integer|min:1|max:36',
            'primeiro_vencimento' => 'required|date',
            'observacao' => 'nullable|string|max:2000',
        ], [
            'mensalidade_ids.required' => 'Selecione ao menos uma mensalidade em aberto.',
        ]);

        try {
            $renegociacao = $this->service->renegociar((int) $dados['aluno_id'], $dados);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('renegociacao.index')
            ->with('success', "Acordo #{$renegociacao->id} criado: {$renegociacao->parcelas} parcela(s) de R$ "
                .number_format($renegociacao->valor_total / $renegociacao->parcelas, 2, ',', '.')
                .'. Cobranças antigas foram canceladas.');
    }

    public function cancelar(int $id)
    {
        $renegociacao = Renegociacao::findOrFail($id);

        try {
            $this->service->cancelar($renegociacao);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Acordo cancelado — as mensalidades originais voltaram a ficar em aberto.');
    }
}
