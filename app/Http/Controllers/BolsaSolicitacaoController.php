<?php

namespace App\Http\Controllers;

use App\Models\SolicitacaoBolsa;
use App\Services\BreadcrumbService;
use Illuminate\Http\Request;

/**
 * Analise dos pedidos de bolsa/desconto feitos pelos responsaveis
 * no portal: aprovacao aplica o desconto na matricula ativa do
 * aluno; negativa exige justificativa para a familia.
 */
class BolsaSolicitacaoController extends BaseController
{
    public function __construct(
        private BreadcrumbService $breadcrumbService,
    ) {
        $this->middleware('can:bolsa_solicitacao.index')->only('index');
        $this->middleware('can:bolsa_solicitacao.update')->only('update');
    }

    /** Fila de pedidos, pendentes primeiro. */
    public function index()
    {
        $solicitacoes = SolicitacaoBolsa::query()
            ->with(['aluno.pessoa:id,nome', 'responsavel.pessoa:id,nome'])
            ->orderByRaw("CASE status WHEN 'pendente' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(25);

        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('Solicitações de Bolsa', 'Financeiro');

        return view('bolsa_solicitacao.index', compact('solicitacoes', 'breadcrumb'))
            ->with('titulo', 'Solicitações de Bolsa');
    }

    /**
     * Aprova (aplicando desconto na matricula ativa) ou nega o pedido.
     */
    public function update(Request $request, int $id)
    {
        $dados = $request->validate([
            'decisao' => ['required', 'in:aprovar,negar'],
            'resposta' => ['nullable', 'string', 'max:2000'],
            'percentual' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'valor' => ['nullable', 'numeric', 'min:0'],
        ]);

        $solicitacao = SolicitacaoBolsa::query()->with('aluno.matriculas')->findOrFail($id);
        abort_if($solicitacao->status !== 'pendente', 422, 'Pedido já analisado.');

        if ($dados['decisao'] === 'negar') {
            if (empty($dados['resposta'])) {
                return back()->withErrors(['resposta' => 'Informe a justificativa da negativa.'])->withInput();
            }

            $solicitacao->update([
                'status' => 'negada',
                'resposta' => $dados['resposta'],
                'respondida_por' => auth()->id(),
                'respondida_em' => now(),
            ]);

            return redirect()->route('bolsa_solicitacao.index')->with('success', 'Pedido negado com justificativa registrada.');
        }

        // aprovacao: define o desconto conforme o pedido (ou ajuste manual)
        $percentual = $dados['percentual'] ?? null;
        $valor = $dados['valor'] ?? null;
        if ($percentual === null && $valor === null) {
            if ($solicitacao->tipo === 'integral') {
                $percentual = 100.0;
            } elseif ($solicitacao->tipo === 'percentual') {
                $percentual = $solicitacao->valor_pedido;
            } else {
                $valor = $solicitacao->valor_pedido;
            }
        }

        $matricula = $solicitacao->aluno->matriculas
            ->where('status', 'ativa')
            ->sortByDesc('id')
            ->first();

        if (! $matricula) {
            return back()->withErrors(['decisao' => 'Aluno sem matrícula ativa para aplicar o desconto.']);
        }

        \DB::transaction(function () use ($matricula, $percentual, $valor, $solicitacao, $dados) {
            $matricula->update([
                'bolsa_tipo' => $percentual !== null ? 'percentual' : 'valor',
                'bolsa_percentual' => $percentual,
                'bolsa_valor' => $valor,
            ]);

            $solicitacao->update([
                'status' => 'aprovada',
                'resposta' => $dados['resposta'] ?? null,
                'percentual_aplicado' => $percentual,
                'valor_aplicado' => $valor,
                'respondida_por' => auth()->id(),
                'respondida_em' => now(),
            ]);
        });

        return redirect()->route('bolsa_solicitacao.index')
            ->with('success', 'Bolsa aprovada e aplicada na matrícula ativa — próximas mensalidades já nascem com o desconto.');
    }
}
