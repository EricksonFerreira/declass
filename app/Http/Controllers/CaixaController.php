<?php

namespace App\Http\Controllers;

use App\Models\Caixa;
use App\Models\CaixaMovimentacao;
use Illuminate\Http\Request;

/**
 * Controle de caixa diario: um caixa aberto por vez por empresa,
 * movimentacoes manuais de entrada/saida enquanto aberto e
 * fechamento com conferencia do saldo fisico informado.
 */
class CaixaController extends Controller
{
    public function index()
    {
        $aberto = Caixa::query()->where('status', 'aberto')->latest('id')->first();

        $fechados = Caixa::query()
            ->where('status', 'fechado')
            ->with('usuarioAbertura')
            ->latest('id')
            ->paginate(15);

        return view('caixa.index', [
            'titulo' => 'Controle de caixa',
            'caixaAberto' => $aberto?->load('movimentacoes'),
            'fechados' => $fechados,
        ]);
    }

    public function abrir(Request $request)
    {
        $dados = $request->validate([
            'saldo_inicial' => 'required|numeric|min:0',
            'observacoes' => 'nullable|string|max:2000',
        ]);

        if (Caixa::query()->where('status', 'aberto')->exists()) {
            return back()->with('error', 'Já existe um caixa aberto — feche-o antes de abrir outro.');
        }

        Caixa::create([
            'user_abertura_id' => auth()->id(),
            'data_abertura' => now(),
            'saldo_inicial' => $dados['saldo_inicial'],
            'observacoes' => $dados['observacoes'] ?? null,
            'status' => 'aberto',
        ]);

        return back()->with('success', 'Caixa aberto.');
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
