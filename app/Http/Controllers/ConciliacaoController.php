<?php

namespace App\Http\Controllers;

use App\Models\ConciliacaoImportacao;
use App\Models\ConciliacaoLancamento;
use App\Models\ContaReceber;
use App\Services\ConciliacaoService;
use Illuminate\Http\Request;

/**
 * Conciliacao bancaria: importacao de extrato (OFX/CSV), fila de
 * lancamentos com sugestao de casamento e confirmacao que baixa
 * a conta a receber correspondente.
 */
class ConciliacaoController extends Controller
{
    public function __construct(private ConciliacaoService $service) {}

    public function index()
    {
        $lancamentos = ConciliacaoLancamento::query()
            ->with(['importacao', 'contaSugerida'])
            ->orderByRaw("CASE WHEN status = 'pendente' THEN 0 ELSE 1 END")
            ->orderByDesc('data')
            ->paginate(30);

        $importacoes = ConciliacaoImportacao::query()->latest('id')->limit(5)->get();

        $pendentes = ConciliacaoLancamento::query()->where('status', 'pendente')->count();

        return view('conciliacao.index', [
            'titulo' => 'Conciliação bancária',
            'lancamentos' => $lancamentos,
            'importacoes' => $importacoes,
            'totalPendentes' => $pendentes,
        ]);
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
