<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Configura o gateway de pagamento da empresa (Asaas hoje,
 * extensivel a outros provedores via GatewayPagamento).
 */
class EmpresaIntegracaoController extends Controller
{
    public function edit()
    {
        $empresa = Empresa::withoutGlobalScopes()->findOrFail(app(\App\Support\EmpresaContext::class)->empresaId());
        $webhookUrl = route('webhook.asaas').($empresa->gateway_webhook_token ? '?token='.$empresa->gateway_webhook_token : '');
        $servicosBloqueaveis = \App\Services\BloqueioInadimplenciaService::SERVICOS;

        return view('empresa.integracoes', compact('empresa', 'webhookUrl', 'servicosBloqueaveis'));
    }

    public function update(Request $request)
    {
        $dados = $request->validate([
            'gateway_pagamento' => 'nullable|in:asaas',
            'gateway_api_key' => 'nullable|string|max:2000',
            'gateway_ambiente' => 'required|in:sandbox,producao',
            'nfse_provedor' => 'nullable|in:nenhum,manual,agregador',
            'nfse_api_url' => 'nullable|url|max:200',
            'nfse_api_token' => 'nullable|string|max:200',
            'nfse_inscricao_municipal' => 'nullable|string|max:30',
            'nfse_codigo_servico' => 'nullable|string|max:20',
            'nfse_emitir_automatico' => 'nullable|boolean',
            'regerar_webhook' => 'nullable|boolean',
            'cobranca_multa_percentual' => 'nullable|numeric|min:0|max:2',
            'cobranca_juros_mes_percentual' => 'nullable|numeric|min:0|max:1',
            'ia_endpoint' => 'nullable|url|max:200',
            'ia_api_key' => 'nullable|string|max:200',
            'ia_modelo' => 'nullable|string|max:100',
            'ia_ativa' => 'nullable|boolean',
            'taxa_matricula_valor' => 'nullable|numeric|min:0|max:99999',
            'whatsapp_provedor' => 'nullable|in:manual,evolution',
            'evolution_api_url' => 'nullable|url|max:200',
            'evolution_api_key' => 'nullable|string|max:200',
            'evolution_instancia' => 'nullable|string|max:100',
        ], [
            'cobranca_multa_percentual.max' => 'A multa não pode passar de 2% (limite legal).',
            'cobranca_juros_mes_percentual.max' => 'Os juros não podem passar de 1% ao mês (limite legal).',
        ]);

        $empresa = Empresa::withoutGlobalScopes()->findOrFail(app(\App\Support\EmpresaContext::class)->empresaId());
        $empresa->update([
            'nfse_provedor' => $dados['nfse_provedor'] ?? 'nenhum',
            'nfse_api_url' => $dados['nfse_api_url'] ?? null,
            'nfse_inscricao_municipal' => $dados['nfse_inscricao_municipal'] ?? null,
            'nfse_codigo_servico' => $dados['nfse_codigo_servico'] ?? null,
            'nfse_emitir_automatico' => $request->boolean('nfse_emitir_automatico'),
            'nfse_api_token' => ($dados['nfse_api_token'] ?? null) !== null
                ? $dados['nfse_api_token']
                : $empresa->nfse_api_token,
            'gateway_pagamento' => $dados['gateway_pagamento'] ?? null,
            'gateway_ambiente' => $dados['gateway_ambiente'] ?? 'sandbox',
            'gateway_api_key' => ($dados['gateway_api_key'] ?? null) !== null
                ? $dados['gateway_api_key']
                : $empresa->gateway_api_key,
            'gateway_webhook_token' => ($dados['regerar_webhook'] ?? false) || ! $empresa->gateway_webhook_token
                ? Str::random(48)
                : $empresa->gateway_webhook_token,
            'cobranca_multa_percentual' => ($dados['cobranca_multa_percentual'] ?? null) !== null ? (float) $dados['cobranca_multa_percentual'] : null,
            'cobranca_juros_mes_percentual' => ($dados['cobranca_juros_mes_percentual'] ?? null) !== null ? (float) $dados['cobranca_juros_mes_percentual'] : null,
            'bloqueio_inadimplencia' => array_values(array_intersect(
                (array) $request->input('bloqueio_inadimplencia', []),
                array_keys(\App\Services\BloqueioInadimplenciaService::SERVICOS)
            )),
            'bloqueio_tolerancia_dias' => max(0, min(90, (int) $request->input('bloqueio_tolerancia_dias', 0))),
            'whatsapp_provedor' => $dados['whatsapp_provedor'] ?? 'manual',
            'evolution_api_url' => $dados['evolution_api_url'] ?? null,
            'evolution_instancia' => $dados['evolution_instancia'] ?? null,
            'evolution_api_key' => ($dados['evolution_api_key'] ?? null) !== null
                ? $dados['evolution_api_key']
                : $empresa->evolution_api_key,
            'ia_endpoint' => $dados['ia_endpoint'] ?? null,
            'ia_modelo' => $dados['ia_modelo'] ?? null,
            'ia_ativa' => $request->boolean('ia_ativa'),
            'taxa_matricula_valor' => ($dados['taxa_matricula_valor'] ?? null) !== null ? (float) $dados['taxa_matricula_valor'] : null,
            'ia_api_key' => ($dados['ia_api_key'] ?? null) !== null
                ? $dados['ia_api_key']
                : $empresa->ia_api_key,
        ]);

        return back()->with('success', 'Integração de pagamento salva. Cadastre a URL do webhook no painel Asaas.');
    }
}
