<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Configura as integracoes da empresa: gateway de cobranca, NFS-e,
 * WhatsApp, IA e preferencias (bloqueio por inadimplencia, taxa de
 * matricula). Cada aba da tela salva sua propria secao, sem mexer
 * nas demais. A tela pode editar o tenant do contexto (menu da
 * escola) ou uma empresa especifica (lista de empresas da rede).
 */
class EmpresaIntegracaoController extends Controller
{
    /** Integracoes do tenant em contexto (link do menu da escola). */
    public function edit()
    {
        $empresaId = app(\App\Support\EmpresaContext::class)->empresaId();
        if (! $empresaId) {
            return redirect()->route('empresa.index')
                ->with('info', 'Selecione a empresa na lista para configurar as integrações.');
        }

        $empresa = Empresa::withoutGlobalScopes()->findOrFail($empresaId);

        return $this->renderizar($empresa, route('empresa.integracoes.atualizar'));
    }

    public function update(Request $request)
    {
        return $this->salvarSecao($request, $this->empresaDoContexto(), 'empresa.integracoes');
    }

    /** Integracoes de uma empresa especifica (botao na lista de empresas). */
    public function editEmpresa(Empresa $empresa)
    {
        return $this->renderizar($empresa, route('empresa.integracoes.update', $empresa->id));
    }

    public function updateEmpresa(Request $request, Empresa $empresa)
    {
        return $this->salvarSecao($request, $empresa, 'empresa.integracoes.edit', $empresa);
    }

    private function empresaDoContexto(): Empresa
    {
        return Empresa::withoutGlobalScopes()->findOrFail(app(\App\Support\EmpresaContext::class)->empresaId());
    }

    private function renderizar(Empresa $empresa, string $rotaUpdate)
    {
        $webhookUrl = route('webhook.asaas').($empresa->gateway_webhook_token ? '?token='.$empresa->gateway_webhook_token : '');
        $servicosBloqueaveis = \App\Services\BloqueioInadimplenciaService::SERVICOS;

        // Status de cada secao para o navegador em passos — a view
        // recebe pronto (regra de exibicao fora do blade).
        $cobrancaOk = ! empty($empresa->gateway_pagamento) && ! empty($empresa->gateway_api_key);
        $nfseOk = ! empty($empresa->nfse_api_url) && ! empty($empresa->nfse_api_token);
        $whatsappAuto = ($empresa->whatsapp_provedor ?? 'manual') === 'evolution';
        $whatsappOk = ! $whatsappAuto
            || (! empty($empresa->evolution_api_url) && ! empty($empresa->evolution_api_key) && ! empty($empresa->evolution_instancia));
        $iaOk = ! empty($empresa->ia_ativa) && ! empty($empresa->ia_api_key);

        $bloqueios = count((array) ($empresa->bloqueio_inadimplencia ?? []));

        $statusSecoes = [
            'cobranca' => [
                'configurado' => $cobrancaOk,
                'resumo' => $cobrancaOk
                    ? 'Asaas · '.($empresa->gateway_ambiente === 'producao' ? 'produção' : 'sandbox')
                    : 'Nenhum provedor ativo',
            ],
            'nfse' => [
                'configurado' => $nfseOk,
                'resumo' => $nfseOk
                    ? ($empresa->nfse_emitir_automatico ? 'Emissão automática na baixa' : 'Emissão manual')
                    : 'Agregador não configurado',
            ],
            'whatsapp' => [
                'configurado' => $whatsappOk,
                'resumo' => $whatsappAuto
                    ? ($whatsappOk ? 'Evolution API automática' : 'Evolution incompleta')
                    : 'Envio assistido (fila wa.me)',
            ],
            'ia' => [
                'configurado' => $iaOk,
                'resumo' => $iaOk ? 'Ativa · '.($empresa->ia_modelo ?: 'modelo padrão') : 'Desativada',
            ],
            'preferencias' => [
                'configurado' => true,
                'resumo' => $bloqueios.' área(s) bloqueadas · tolerância de '.(int) ($empresa->bloqueio_tolerancia_dias ?? 0).' dia(s)',
            ],
        ];

        return view('empresa.integracoes', compact('empresa', 'webhookUrl', 'servicosBloqueaveis', 'rotaUpdate', 'statusSecoes'));
    }

    /**
     * Salva apenas a secao submetida pela aba — cada formulario carrega
     * o hidden `_secao`. Checkbox ausente na secao vale como desmarcado;
     * campos de segredo vazios mantem o valor atual.
     */
    private function salvarSecao(Request $request, Empresa $empresa, string $rotaRetorno, ?Empresa $empresaRota = null)
    {
        $secao = (string) $request->input('_secao', 'cobranca');

        switch ($secao) {
            case 'cobranca':
                $dados = $request->validate([
                    'gateway_pagamento' => 'nullable|in:asaas',
                    'gateway_api_key' => 'nullable|string|max:2000',
                    'gateway_ambiente' => 'required|in:sandbox,producao',
                    'regerar_webhook' => 'nullable|boolean',
                    'cobranca_multa_percentual' => 'nullable|numeric|min:0|max:2',
                    'cobranca_juros_mes_percentual' => 'nullable|numeric|min:0|max:1',
                ], [
                    'cobranca_multa_percentual.max' => 'A multa não pode passar de 2% (limite legal).',
                    'cobranca_juros_mes_percentual.max' => 'Os juros não podem passar de 1% ao mês (limite legal).',
                ]);

                $empresa->update([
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
                ]);
                $mensagem = 'Gateway de cobrança salvo. Cadastre a URL do webhook no painel Asaas.';
                break;

            case 'nfse':
                $dados = $request->validate([
                    'nfse_provedor' => 'nullable|in:nenhum,manual,agregador',
                    'nfse_api_url' => 'nullable|url|max:200',
                    'nfse_api_token' => 'nullable|string|max:200',
                    'nfse_inscricao_municipal' => 'nullable|string|max:30',
                    'nfse_codigo_servico' => 'nullable|string|max:20',
                ]);

                $empresa->update([
                    'nfse_provedor' => $dados['nfse_provedor'] ?? 'nenhum',
                    'nfse_api_url' => $dados['nfse_api_url'] ?? null,
                    'nfse_inscricao_municipal' => $dados['nfse_inscricao_municipal'] ?? null,
                    'nfse_codigo_servico' => $dados['nfse_codigo_servico'] ?? null,
                    'nfse_emitir_automatico' => $request->boolean('nfse_emitir_automatico'),
                    'nfse_api_token' => ($dados['nfse_api_token'] ?? null) !== null
                        ? $dados['nfse_api_token']
                        : $empresa->nfse_api_token,
                ]);
                $mensagem = 'Configuração de NFS-e salva.';
                break;

            case 'whatsapp':
                $dados = $request->validate([
                    'whatsapp_provedor' => 'nullable|in:manual,evolution',
                    'evolution_api_url' => 'nullable|url|max:200',
                    'evolution_api_key' => 'nullable|string|max:200',
                    'evolution_instancia' => 'nullable|string|max:100',
                ]);

                $empresa->update([
                    'whatsapp_provedor' => $dados['whatsapp_provedor'] ?? 'manual',
                    'evolution_api_url' => $dados['evolution_api_url'] ?? null,
                    'evolution_instancia' => $dados['evolution_instancia'] ?? null,
                    'evolution_api_key' => ($dados['evolution_api_key'] ?? null) !== null
                        ? $dados['evolution_api_key']
                        : $empresa->evolution_api_key,
                ]);
                $mensagem = 'Configuração de WhatsApp salva.';
                break;

            case 'ia':
                $dados = $request->validate([
                    'ia_endpoint' => 'nullable|url|max:200',
                    'ia_api_key' => 'nullable|string|max:200',
                    'ia_modelo' => 'nullable|string|max:100',
                ]);

                $empresa->update([
                    'ia_endpoint' => $dados['ia_endpoint'] ?? null,
                    'ia_modelo' => $dados['ia_modelo'] ?? null,
                    'ia_ativa' => $request->boolean('ia_ativa'),
                    'ia_api_key' => ($dados['ia_api_key'] ?? null) !== null
                        ? $dados['ia_api_key']
                        : $empresa->ia_api_key,
                ]);
                $mensagem = 'Configuração de IA salva.';
                break;

            case 'preferencias':
                $dados = $request->validate([
                    'taxa_matricula_valor' => 'nullable|numeric|min:0|max:99999',
                    'bloqueio_tolerancia_dias' => 'nullable|integer|min:0|max:90',
                ]);

                $empresa->update([
                    'bloqueio_inadimplencia' => array_values(array_intersect(
                        (array) $request->input('bloqueio_inadimplencia', []),
                        array_keys(\App\Services\BloqueioInadimplenciaService::SERVICOS)
                    )),
                    'bloqueio_tolerancia_dias' => max(0, min(90, (int) $request->input('bloqueio_tolerancia_dias', 0))),
                    'taxa_matricula_valor' => ($dados['taxa_matricula_valor'] ?? null) !== null ? (float) $dados['taxa_matricula_valor'] : null,
                ]);
                $mensagem = 'Preferências salvas.';
                break;

            default:
                abort(422, 'Seção de integração desconhecida.');
        }

        $rota = $empresaRota ? route($rotaRetorno, $empresaRota->id) : route($rotaRetorno);

        return redirect()->to($rota.'#secao-'.$secao)->with('success', $mensagem);
    }
}
