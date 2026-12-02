<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\Caixa;
use App\Models\CaixaMovimentacao;
use App\Services\BreadcrumbService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Controle de caixa diario: um caixa aberto por vez por empresa,
 * movimentacoes manuais de entrada/saida enquanto aberto e
 * fechamento com conferencia do saldo fisico informado.
 */
class CaixaController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Controle de caixa';
        $this->nomeFiltro = 'caixa';

        $this->middleware('can:caixa.index')->only('index');
        $this->middleware('can:caixa.abrir')->only(['create', 'abrir']);
        $this->middleware('can:caixa.movimentar')->only(['movimentar', 'destroyMovimentacao']);
        $this->middleware('can:caixa.fechar')->only('fechar');
        $this->middleware('can:caixa.filtro')->only('filtro');
        $this->middleware('can:caixa.removerFiltro')->only('removerFiltro');
    }

    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);

        $aberto = Caixa::query()->where('status', 'aberto')->latest('id')->first();

        $query = Caixa::query()
            ->where('status', 'fechado')
            ->with('usuarioAbertura')
            ->latest('id');

        $fechados = $this->aplicarFiltros($query, $itensFiltered)
            ->paginate(15)
            ->withQueryString();

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('caixa.index', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Controle de caixa', 'Financeiro'),
            'caixaAberto' => $aberto?->load('movimentacoes'),
            'fechados' => $fechados,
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
        session()->put("$this->nomeFiltro.urlPadrao", 'caixa');
        session()->put("$this->nomeFiltro.rotaRedirect", 'caixa.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            ['name' => 'operador', 'label' => 'Operador', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    public function obterFiltrosSecundarios(): array
    {
        return [
            ['name' => 'data_abertura', 'label' => 'Abertura', 'type' => 'date', 'typeWhere' => 'where'],
            [
                'name' => 'conferencia', 'label' => 'Conferência', 'type' => 'select',
                'typeWhere' => 'where', 'options' => ['ok' => 'Sem diferença', 'divergente' => 'Com diferença'],
            ],
        ];
    }

    /** Aplica os filtros — operador e conferencia precisam de traducao. */
    private function aplicarFiltros($query, array $filters)
    {
        foreach ($filters as $field => $value) {
            if (! is_array($value) || ! array_key_exists('valor', $value)) {
                continue;
            }

            $typeWhere = $value['typeWhere'] ?? 'where';
            $val = $value['valor'];

            if ($field === 'operador') {
                $query->whereHas('usuarioAbertura', fn ($q) => $q->where('name', 'like', '%'.$val.'%'));
            } elseif ($field === 'data_abertura') {
                // coluna e datetime — igualdade de string nao casa
                $query->whereDate('data_abertura', $val);
            } elseif ($field === 'conferencia') {
                $saldoCalc = 'saldo_inicial + COALESCE((SELECT SUM(CASE WHEN tipo = \'entrada\' THEN valor ELSE -valor END) FROM caixa_movimentacoes WHERE caixa_movimentacoes.caixa_id = caixas.id), 0)';
                if ($val === 'ok') {
                    $query->whereRaw("ABS(COALESCE(saldo_final_informado, 0) - ({$saldoCalc})) < 0.01");
                } elseif ($val === 'divergente') {
                    $query->whereRaw("ABS(COALESCE(saldo_final_informado, 0) - ({$saldoCalc})) >= 0.01");
                }
            } elseif ($typeWhere === 'like') {
                $query->where($field, 'like', '%'.$val.'%');
            } else {
                $query->where($field, $val);
            }
        }

        return $query;
    }

    /** Tela de abertura de caixa — formulario separado no padrao do sistema. */
    public function create()
    {
        if (Caixa::query()->where('status', 'aberto')->exists()) {
            return redirect()->route('caixa.index')->with('error', 'Já existe um caixa aberto — feche-o antes de abrir outro.');
        }

        return view('caixa.create', [
            'titulo' => 'Abrir caixa',
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Abrir caixa', 'Controle de caixa'),
        ]);
    }

    public function abrir(Request $request)
    {
        $dados = $request->validate([
            'saldo_inicial' => 'required|numeric|min:0',
            'observacoes' => 'nullable|string|max:2000',
        ]);

        if (Caixa::query()->where('status', 'aberto')->exists()) {
            return redirect()->route('caixa.index')->with('error', 'Já existe um caixa aberto — feche-o antes de abrir outro.');
        }

        Caixa::create([
            'user_abertura_id' => auth()->id(),
            'data_abertura' => now(),
            'saldo_inicial' => $dados['saldo_inicial'],
            'observacoes' => $dados['observacoes'] ?? null,
            'status' => 'aberto',
        ]);

        return redirect()->route('caixa.index')->with('success', 'Caixa aberto.');
    }

    public function movimentar(Request $request, Caixa $caixa)
    {
        if (! $caixa->aberto) {
            return back()->with('error', 'Caixa fechado não aceita movimentações.');
        }

        $dados = $request->validate([
            'tipo' => 'required|in:entrada,saida',
            'valor' => 'required|numeric|min:0.01',
            'descricao' => 'required|string|max:200',
        ]);

        $caixa->movimentacoes()->create($dados);

        return back()->with('success', 'Movimentação registrada.');
    }

    public function fechar(Request $request, Caixa $caixa)
    {
        $dados = $request->validate([
            'saldo_final_informado' => 'required|numeric|min:0',
        ]);

        if (! $caixa->aberto) {
            return back()->with('error', 'Este caixa já está fechado.');
        }

        $caixa->update([
            'status' => 'fechado',
            'user_fechamento_id' => auth()->id(),
            'data_fechamento' => now(),
            'saldo_final_informado' => $dados['saldo_final_informado'],
        ]);

        $diferenca = $caixa->fresh()->diferenca;
        $msg = 'Caixa fechado.';
        if ($diferenca !== null && abs($diferenca) >= 0.01) {
            $msg .= ' Atenção: diferença de R$ '.number_format($diferenca, 2, ',', '.').' na conferência.';
        }

        return back()->with('success', $msg);
    }

    public function destroyMovimentacao(CaixaMovimentacao $movimentacao)
    {
        if (! $movimentacao->caixa->aberto) {
            return back()->with('error', 'Caixa fechado — movimentação não pode ser removida.');
        }

        $movimentacao->delete();

        return back()->with('success', 'Movimentação removida.');
    }
}
