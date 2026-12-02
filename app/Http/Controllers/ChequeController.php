<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\Cheque;
use App\Models\ContaReceber;
use App\Services\BreadcrumbService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Controle de cheques recebidos: custodia, deposito, liquidacao
 * e devolucao, com filtro padrao de sessao. A exclusao so
 * e permitida enquanto o cheque nao foi liquidado.
 */
class ChequeController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Cheques';
        $this->nomeFiltro = 'cheque';

        $this->middleware('can:cheque.index')->only('index');
        $this->middleware('can:cheque.create')->only('create');
        $this->middleware('can:cheque.store')->only('store');
        $this->middleware('can:cheque.transicionar')->only('transicionar');
        $this->middleware('can:cheque.destroy')->only('destroy');
        $this->middleware('can:cheque.filtro')->only('filtro');
        $this->middleware('can:cheque.removerFiltro')->only('removerFiltro');
    }

    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);

        $query = Cheque::query()
            ->with('contaReceber')
            ->orderBy('data_vencimento');

        $cheques = $this->aplicarFiltros($query, $itensFiltered)
            ->paginate(20)
            ->withQueryString();

        $totais = Cheque::query()
            ->selectRaw('status, COUNT(*) as quantidade, SUM(valor) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $quantidades = Cheque::query()
            ->selectRaw('status, COUNT(*) as quantidade')
            ->groupBy('status')
            ->pluck('quantidade', 'status');

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('cheque.index', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Cheques', 'Financeiro'),
            'cheques' => $cheques,
            'totais' => $totais,
            'quantidades' => $quantidades,
            'statusLista' => Cheque::STATUS,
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
        session()->put("$this->nomeFiltro.urlPadrao", 'cheque');
        session()->put("$this->nomeFiltro.rotaRedirect", 'cheque.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            ['name' => 'pagador', 'label' => 'Pagador', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    public function obterFiltrosSecundarios(): array
    {
        return [
            [
                'name' => 'status', 'label' => 'Situação', 'type' => 'select',
                'typeWhere' => 'where', 'options' => Cheque::STATUS,
            ],
            ['name' => 'banco', 'label' => 'Banco', 'type' => 'text', 'typeWhere' => 'like'],
            ['name' => 'numero_cheque', 'label' => 'Nº do cheque', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    /** Aplica os filtros de sessao — todos em colunas diretas do cheque. */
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
        return view('cheque.create', [
            'titulo' => 'Novo cheque',
            'contasPendentes' => ContaReceber::query()
                ->where('status', 'prevista')
                ->orderBy('data_vencimento')
                ->limit(200)
                ->get(['id', 'descricao', 'valor', 'data_vencimento']),
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'pagador' => 'required|string|max:150',
            'banco' => 'nullable|string|max:60',
            'agencia' => 'nullable|string|max:20',
            'conta' => 'nullable|string|max:30',
            'numero_cheque' => 'nullable|string|max:30',
            'valor' => 'required|numeric|min:0.01',
            'data_emissao' => 'nullable|date',
            'data_vencimento' => 'required|date',
            'conta_receber_id' => 'nullable|exists:contas_receber,id',
            'observacoes' => 'nullable|string|max:2000',
        ]);

        $dados['status'] = 'em_custodia';

        $cheque = Cheque::create($dados);

        return redirect()->route('cheque.index')
            ->with('success', "Cheque de {$cheque->valor_formatado} registrado em custódia.");
    }

    /**
     * Avanca o status do cheque no fluxo, gravando a data da transicao.
     */
    public function transicionar(Request $request, Cheque $cheque)
    {
        $acao = $request->input('acao');

        if (! in_array($acao, ['depositado', 'liquidado', 'devolvido'], true)) {
            abort(422);
        }

        // liquidado exige ter passado pelo deposito; devolvido nao pode
        // acontecer depois de liquidado.
        $permitido = match ($acao) {
            'depositado' => $cheque->status === 'em_custodia',
            'liquidado' => $cheque->status === 'depositado',
            'devolvido' => in_array($cheque->status, ['em_custodia', 'depositado'], true),
        };

        if (! $permitido) {
            return back()->with('error', "Não é possível marcar como {$acao} um cheque {$cheque->status_label}.");
        }

        $cheque->update([
            'status' => $acao,
            'data_deposito' => $acao === 'depositado' ? now()->toDateString() : $cheque->data_deposito,
            'data_liquidacao' => $acao === 'liquidado' ? now()->toDateString() : $cheque->data_liquidacao,
            'data_devolucao' => $acao === 'devolvido' ? now()->toDateString() : $cheque->data_devolucao,
        ]);

        return back()->with('success', 'Cheque atualizado para '.$cheque->fresh()->status_label.'.');
    }

    public function destroy(Cheque $cheque)
    {
        if ($cheque->status === 'liquidado') {
            return back()->with('error', 'Cheque já liquidado não pode ser excluído — registre estorno se necessário.');
        }

        $cheque->delete();

        return redirect()->route('cheque.index')->with('success', 'Cheque excluído.');
    }
}
