<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Services\BreadcrumbService;
use Illuminate\Http\Request;

/**
 * Gestao dos tokens da API publica do tenant: criar (o token em
 * claro aparece uma unica vez), revogar e acompanhar o uso.
 */
class ApiTokenController extends BaseController
{
    public function __construct(
        private BreadcrumbService $breadcrumbService,
    ) {
        $this->middleware('can:api_token.index')->only('index');
        $this->middleware('can:api_token.store')->only('store');
        $this->middleware('can:api_token.destroy')->only('revogar');
    }

    /** Lista os tokens com prefixo, uso e situacao. */
    public function index()
    {
        $tokens = ApiToken::query()
            ->with('user:id,name')
            ->orderByDesc('id')
            ->get();

        $novoToken = session('novo_token');
        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('API — Tokens de Acesso', 'Configurações');

        return view('empresa.api-tokens', compact('tokens', 'novoToken', 'breadcrumb'))
            ->with('titulo', 'API — Tokens de Acesso');
    }

    /** Cria um token: o valor em claro e exibido uma unica vez. */
    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:80'],
        ]);

        [$token, $hash] = ApiToken::gerar();

        ApiToken::create([
            'user_id' => auth()->id(),
            'nome' => $dados['nome'],
            'token_hash' => $hash,
            'prefixo' => substr($token, 0, 10),
            'ativo' => true,
        ]);

        return redirect()->route('api_token.index')
            ->with('novo_token', $token)
            ->with('success', 'Token criado — copie agora, ele não será exibido de novo.');
    }

    /** Revoga (desativa) um token. */
    public function revogar(int $id)
    {
        $token = ApiToken::query()->findOrFail($id);
        $token->update(['ativo' => false]);

        return redirect()->route('api_token.index')->with('success', 'Token revogado.');
    }
}
