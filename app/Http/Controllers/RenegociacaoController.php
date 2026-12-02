<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\Renegociacao;
use App\Services\BreadcrumbService;
use App\Services\RenegociacaoService;
use Illuminate\Http\Request;

/**
 * Renegociacao de dividas: formulario a partir do extrato do aluno
 * (mensalidades filtradas), lista de acordos e cancelamento.
 */
class RenegociacaoController extends Controller
{
    public function __construct(
        protected RenegociacaoService $service,
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->middleware('can:renegociacao.index')->only('index');
        $this->middleware('can:renegociacao.create')->only('create');
        $this->middleware('can:renegociacao.store')->only('store');
        $this->middleware('can:renegociacao.cancelar')->only('cancelar');
    }

    public function index()
    {
        $renegociacoes = Renegociacao::query()
            ->with(['matricula.aluno.pessoa', 'itensNovos.mensalidade'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('renegociacao.index', [
            'titulo' => 'Renegociações',
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Renegociações', 'Financeiro'),
            'renegociacoes' => $renegociacoes,
        ]);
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
