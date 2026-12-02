<?php

namespace App\Http\Controllers;

use App\Models\PlanoConta;
use Illuminate\Http\Request;

/**
 * Plano de contas multinivel: arvore de receitas e despesas com
 * codigo hierarquico sugerido automaticamente. A exclusao so e
 * permitida em contas sem filhos e sem lancamentos vinculados.
 */
class PlanoContaController extends Controller
{
    public function index()
    {
        $contas = PlanoConta::query()->with('parent')->orderBy('codigo')->get();

        return view('plano_contas.index', [
            'titulo' => 'Plano de contas',
            'contas' => $contas,
            'pais' => $contas,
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

        return back()->with('success', "Conta {$codigo} criada.");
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

        return back()->with('success', 'Conta atualizada.');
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
