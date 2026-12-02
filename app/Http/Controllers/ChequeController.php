<?php

namespace App\Http\Controllers;

use App\Models\Cheque;
use App\Models\ContaReceber;
use Illuminate\Http\Request;

/**
 * Controle de cheques recebidos: custodia, deposito, liquidacao
 * e devolucao, com filtro por status e vencimento. A exclusao so
 * e permitida enquanto o cheque nao foi liquidado.
 */
class ChequeController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status');
        $query = Cheque::query()
            ->with('contaReceber')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('data_vencimento');

        $cheques = $query->paginate(20)->withQueryString();

        $totais = Cheque::query()
            ->selectRaw('status, COUNT(*) as quantidade, SUM(valor) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('cheque.index', [
            'titulo' => 'Cheques',
            'cheques' => $cheques,
            'totais' => $totais,
            'statusFiltro' => $status,
            'statusLista' => Cheque::STATUS,
        ]);
    }

    public function create()
    {
        return view('cheque.create', [
            'titulo' => 'Novo cheque',
            'contasPendentes' => ContaReceber::query()
                ->whereIn('status', ['pendente', 'vencido'])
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
