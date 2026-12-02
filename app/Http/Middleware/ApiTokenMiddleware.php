<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Support\EmpresaContext;
use Closure;
use Illuminate\Http\Request;

/**
 * Autentica chamadas da API publica por Bearer token: resolve o
 * tenant pelo token e o fixa no EmpresaContext, fazendo o escopo
 * global de tenant valer para todas as queries do request.
 */
class ApiTokenMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $header = (string) $request->header('Authorization', '');

        if (! str_starts_with($header, 'Bearer ')) {
            return response()->json(['message' => 'Token ausente — use Authorization: Bearer {token}.'], 401);
        }

        $token = trim(substr($header, 7));
        $registro = ApiToken::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('ativo', true)
            ->first();

        if (! $registro) {
            return response()->json(['message' => 'Token invalido ou revogado.'], 401);
        }

        $registro->timestamps = false;
        $registro->update(['ultimo_uso_em' => now()]);

        app(EmpresaContext::class)->setEmpresaId((int) $registro->empresa_id);

        return $next($request);
    }
}
