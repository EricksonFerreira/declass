<?php

namespace App\Http\Controllers;

use App\Models\ReguaCobranca;
use Illuminate\Http\Request;

/**
 * Regua de cobranca da empresa: tela unica com as regras de
 * lembrete (dias antes/depois do vencimento x canais portal/e-mail).
 * Regras ativas sao disparadas diariamente pelo comando
 * financeiro:lembrar-vencimentos.
 */
class ReguaCobrancaController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:regua_cobranca.index')->only('index');
        $this->middleware('can:regua_cobranca.store')->only('store');
        $this->middleware('can:regua_cobranca.update')->only('update');
        $this->middleware('can:regua_cobranca.destroy')->only('destroy');
    }

    public function index()
    {
        $regras = ReguaCobranca::query()
            ->withCount('envios')
            ->orderBy('dias')
            ->get();

        return view('financeiro.regua-cobranca', [
            'titulo' => 'Régua de Cobrança',
            'breadcrumb' => app(\App\Services\BreadcrumbService::class)->prepararBreadcrumbIndex('Régua de Cobrança', 'Financeiro'),
            'regras' => $regras,
        ]);
    }

    public function store(Request $request)
    {
        $dados = $this->validar($request);

        if (! $dados['canal_app'] && ! $dados['canal_email'] && ! $dados['canal_whatsapp']) {
            return back()->withInput()->with('error', 'Escolha ao menos um canal: portal, e-mail ou WhatsApp.');
        }

        $existe = ReguaCobranca::query()->where('dias', $dados['dias'])->exists();
        if ($existe) {
            return back()->withInput()->with('error', 'Já existe uma regra para esse mesmo momento (dias).');
        }

        ReguaCobranca::create($dados);

        return back()->with('success', 'Regra adicionada à régua de cobrança.');
    }

    public function update(Request $request, int $id)
    {
        $regra = ReguaCobranca::findOrFail($id);
        $dados = $this->validar($request);

        if (! $dados['canal_app'] && ! $dados['canal_email'] && ! $dados['canal_whatsapp']) {
            return back()->with('error', 'Escolha ao menos um canal: portal, e-mail ou WhatsApp.');
        }

        $existe = ReguaCobranca::query()->where('dias', $dados['dias'])->where('id', '!=', $regra->id)->exists();
        if ($existe) {
            return back()->with('error', 'Já existe outra regra para esse mesmo momento (dias).');
        }

        $regra->update($dados);

        return back()->with('success', 'Regra atualizada.');
    }

    public function destroy(int $id)
    {
        ReguaCobranca::findOrFail($id)->delete();

        return back()->with('success', 'Regra removida — os envios já feitos permanecem registrados.');
    }

    private function validar(Request $request): array
    {
        $dados = $request->validate([
            'dias' => 'required|integer|min:-60|max:60',
            'ativo' => 'nullable|boolean',
        ], [
            'dias.required' => 'Informe os dias (negativo = antes do vencimento, positivo = após).',
        ]);

        return [
            'dias' => (int) $dados['dias'],
            'canal_app' => $request->boolean('canal_app'),
            'canal_email' => $request->boolean('canal_email'),
            'canal_whatsapp' => $request->boolean('canal_whatsapp'),
            'ativo' => $request->boolean('ativo', true),
        ];
    }
}
