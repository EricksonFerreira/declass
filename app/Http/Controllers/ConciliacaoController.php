<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\ConciliacaoImportacao;
use App\Models\ConciliacaoLancamento;
use App\Models\ContaReceber;
use App\Services\BreadcrumbService;
use App\Services\ConciliacaoService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Conciliacao bancaria: importacao de extrato (OFX/CSV) via modal,
 * fila de lancamentos com filtro padrao, sugestao de casamento e
 * confirmacao que baixa a conta a receber correspondente.
 */
class ConciliacaoController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        private ConciliacaoService $service,
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Conciliação bancária';
        $this->nomeFiltro = 'conciliacao';

        $this->middleware('can:conciliacao.index')->only('index');
        $this->middleware('can:conciliacao.importar')->only('importar');
        $this->middleware('can:conciliacao.conciliar')->only('conciliar');
        $this->middleware('can:conciliacao.ignorar')->only('ignorar');
        $this->middleware('can:conciliacao.filtro')->only('filtro');
        $this->middleware('can:conciliacao.removerFiltro')->only('removerFiltro');
    }

    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);

        $query = ConciliacaoLancamento::query()
            ->with(['importacao', 'contaSugerida'])
            ->orderByRaw("CASE WHEN status = 'pendente' THEN 0 ELSE 1 END")
            ->orderByDesc('data');

        $lancamentos = $this->aplicarFiltros($query, $itensFiltered)
            ->paginate(30)
            ->withQueryString();

        $importacoes = ConciliacaoImportacao::query()->latest('id')->limit(5)->get();

        $totais = ConciliacaoLancamento::query()
            ->selectRaw('status, COUNT(*) as quantidade')
            ->groupBy('status')
            ->pluck('quantidade', 'status');

        $creditoPendente = ConciliacaoLancamento::query()
            ->where('status', 'pendente')
            ->where('tipo', 'credito')
            ->sum('valor');

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('conciliacao.index', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Conciliação bancária', 'Financeiro'),
            'lancamentos' => $lancamentos,
            'importacoes' => $importacoes,
            'totais' => $totais,
            'creditoPendente' => $creditoPendente,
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
        session()->put("$this->nomeFiltro.urlPadrao", 'conciliacao');
        session()->put("$this->nomeFiltro.rotaRedirect", 'conciliacao.index');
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
            [
                'name' => 'status', 'label' => 'Situação', 'type' => 'select',
                'typeWhere' => 'where', 'options' => ConciliacaoLancamento::STATUS,
            ],
            [
                'name' => 'tipo', 'label' => 'Tipo', 'type' => 'select',
                'typeWhere' => 'where', 'options' => ['credito' => 'Crédito', 'debito' => 'Débito'],
            ],
            ['name' => 'data', 'label' => 'Data', 'type' => 'date', 'typeWhere' => 'where'],
        ];
    }

    /** Aplica os filtros de sessao — todos em colunas diretas do lancamento. */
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
            } elseif ($field === 'data') {
                // coluna e datetime no banco — igualdade de string nao casa
                $query->whereDate('data', $val);
            } else {
                $query->where($field, $val);
            }
        }

        return $query;
    }

    public function importar(Request $request)
    {
        $request->validate([
            'extrato' => 'required|file|max:2048',
        ]);

        $arquivo = $request->file('extrato');
        $conteudo = file_get_contents($arquivo->getPathname());

        $importacao = $this->service->importar(
            $conteudo,
            $arquivo->getClientOriginalName(),
            (int) app(\App\Support\EmpresaContext::class)->empresaId()
        );

        return redirect()->route('conciliacao.index')->with(
            'success',
            "Extrato importado: {$importacao->total_lancamentos} lançamento(s) novo(s). Lançamentos repetidos são ignorados automaticamente."
        );
    }

    /** Confirma o casamento sugerido (ou o informado) e baixa a conta. */
    public function conciliar(Request $request, ConciliacaoLancamento $lancamento)
    {
        $contaId = $request->input('conta_receber_id') ?: $lancamento->conta_sugerida_id;
        $conta = ContaReceber::query()->findOrFail($contaId);

        try {
            $this->service->conciliar($lancamento, $conta);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Lançamento conciliado — conta baixada como recebida.');
    }

    public function ignorar(ConciliacaoLancamento $lancamento)
    {
        if ($lancamento->status !== 'pendente') {
            return back()->with('error', 'Lançamento já processado.');
        }

        $lancamento->update(['status' => 'ignorado', 'conta_sugerida_id' => null]);

        return back()->with('success', 'Lançamento ignorado.');
    }
}
