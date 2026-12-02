<?php

namespace App\Services;

use App\Models\Empresa;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cliente de IA OpenAI-compatible da empresa (chat completions):
 * funciona com OpenAI, OpenRouter, Azure proxy, Ollama e qualquer
 * endpoint que siga o contrato POST /chat/completions. Sem chave
 * configurada os recursos de IA ficam inativos silenciosamente.
 */
class IaService
{
    /**
     * Empresa do contexto com IA ativa e configurada, ou null.
     */
    public function empresaComIa(): ?Empresa
    {
        $empresa = Empresa::withoutGlobalScopes()->find(
            app(\App\Support\EmpresaContext::class)->empresaId()
        );

        if (! $empresa || ! $empresa->ia_ativa || ! $empresa->ia_api_key || ! $empresa->ia_modelo) {
            return null;
        }

        return $empresa;
    }

    /**
     * Envia mensagens ao endpoint e devolve o texto da primeira
     * escolha, ou null em caso de indisponibilidade/erro — a UI
     * deve degradar graciosamente (IA nunca quebra o fluxo).
     *
     * @param  array<int, array{role: string, content: string}>  $mensagens
     */
    public function completar(array $mensagens, ?Empresa $empresa = null, int $maxTokens = 800): ?string
    {
        $empresa = $empresa ?? $this->empresaComIa();
        if (! $empresa) {
            return null;
        }

        $base = rtrim($empresa->ia_endpoint ?: 'https://api.openai.com/v1', '/');

        try {
            $resposta = Http::timeout(30)
                ->withToken($empresa->ia_api_key)
                ->post($base.'/chat/completions', [
                    'model' => $empresa->ia_modelo,
                    'messages' => $mensagens,
                    'max_tokens' => $maxTokens,
                    'temperature' => 0.7,
                ]);

            if (! $resposta->successful()) {
                Log::warning('IA: resposta sem sucesso', ['status' => $resposta->status()]);

                return null;
            }

            return trim((string) data_get($resposta->json(), 'choices.0.message.content')) ?: null;
        } catch (\Throwable $e) {
            Log::warning('IA: falha na chamada', ['erro' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Teste rapido de conexao para a tela de configuracao.
     */
    public function testarConexao(Empresa $empresa): bool
    {
        if (! $empresa->ia_api_key || ! $empresa->ia_modelo) {
            return false;
        }

        return $this->completar([
            ['role' => 'user', 'content' => 'Responda apenas: ok'],
        ], $empresa, 10) !== null;
    }
}
