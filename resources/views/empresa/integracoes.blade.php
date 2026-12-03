@extends('adminlte::page')
@section('title', 'Integrações — '.$empresa->nome)
@section('content_header')
    <x-page-title title="Integrações — {{ $empresa->nome }}" subtitle="Cobrança, NFS-e, WhatsApp, IA e preferências da empresa" />
@stop

@section('content')
    @if(session('success'))<div class="alert alert-success"><i class="fas fa-check-circle mr-1"></i>{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><i class="fas fa-exclamation-triangle mr-1"></i>{{ $errors->first() }}</div>@endif

    <div class="row">
        <div class="col-lg-8">
            <div class="integ">
                {{-- Navegacao em passos — cada integracao com status de configuracao --}}
                <aside class="integ__nav">
                    <button type="button" class="integ-step" data-alvo="secao-cobranca">
                        <span class="integ-step__icone integ-step__icone--cobranca"><i class="fas fa-plug"></i></span>
                        <span class="integ-step__texto">
                            <span class="integ-step__titulo">Cobrança</span>
                            <span class="integ-step__resumo">{{ $statusSecoes['cobranca']['resumo'] }}</span>
                        </span>
                        <span class="integ-step__dot {{ $statusSecoes['cobranca']['configurado'] ? 'integ-step__dot--ok' : '' }}" title="{{ $statusSecoes['cobranca']['configurado'] ? 'Configurado' : 'Não configurado' }}"></span>
                    </button>
                    <button type="button" class="integ-step" data-alvo="secao-nfse">
                        <span class="integ-step__icone integ-step__icone--nfse"><i class="fas fa-file-invoice"></i></span>
                        <span class="integ-step__texto">
                            <span class="integ-step__titulo">NFS-e</span>
                            <span class="integ-step__resumo">{{ $statusSecoes['nfse']['resumo'] }}</span>
                        </span>
                        <span class="integ-step__dot {{ $statusSecoes['nfse']['configurado'] ? 'integ-step__dot--ok' : '' }}" title="{{ $statusSecoes['nfse']['configurado'] ? 'Configurado' : 'Não configurado' }}"></span>
                    </button>
                    <button type="button" class="integ-step" data-alvo="secao-whatsapp">
                        <span class="integ-step__icone integ-step__icone--whatsapp"><i class="fab fa-whatsapp"></i></span>
                        <span class="integ-step__texto">
                            <span class="integ-step__titulo">WhatsApp</span>
                            <span class="integ-step__resumo">{{ $statusSecoes['whatsapp']['resumo'] }}</span>
                        </span>
                        <span class="integ-step__dot {{ $statusSecoes['whatsapp']['configurado'] ? 'integ-step__dot--ok' : '' }}" title="{{ $statusSecoes['whatsapp']['configurado'] ? 'Configurado' : 'Não configurado' }}"></span>
                    </button>
                    <button type="button" class="integ-step" data-alvo="secao-ia">
                        <span class="integ-step__icone integ-step__icone--ia"><i class="fas fa-robot"></i></span>
                        <span class="integ-step__texto">
                            <span class="integ-step__titulo">IA</span>
                            <span class="integ-step__resumo">{{ $statusSecoes['ia']['resumo'] }}</span>
                        </span>
                        <span class="integ-step__dot {{ $statusSecoes['ia']['configurado'] ? 'integ-step__dot--ok' : '' }}" title="{{ $statusSecoes['ia']['configurado'] ? 'Configurado' : 'Não configurado' }}"></span>
                    </button>
                    <button type="button" class="integ-step" data-alvo="secao-preferencias">
                        <span class="integ-step__icone integ-step__icone--preferencias"><i class="fas fa-sliders-h"></i></span>
                        <span class="integ-step__texto">
                            <span class="integ-step__titulo">Preferências</span>
                            <span class="integ-step__resumo">{{ $statusSecoes['preferencias']['resumo'] }}</span>
                        </span>
                        <span class="integ-step__dot integ-step__dot--ok"></span>
                    </button>
                </aside>

                {{-- Paineis das secoes --}}
                <div class="integ__panels">

                    {{-- ================= COBRANCA ================= --}}
                    <section class="integ-panel" id="secao-cobranca">
                        <form method="POST" action="{{ $rotaUpdate }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="_secao" value="cobranca">
                            <div class="integ-panel__body">
                                <div class="frm-sec"><i class="fa fa-plug"></i>Gateway de pagamento</div>
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label>Provedor</label>
                                        <select name="gateway_pagamento" class="form-control">
                                            <option value="">Nenhum (desativado)</option>
                                            <option value="asaas" {{ $empresa->gateway_pagamento === 'asaas' ? 'selected' : '' }}>Asaas — boleto, Pix e cartão</option>
                                        </select>
                                        <small class="text-muted">Em breve: outros provedores poderão ser plugados aqui.</small>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>API Key <small class="text-muted">(vazio mantém a atual)</small></label>
                                        <input type="password" name="gateway_api_key" class="form-control" autocomplete="new-password"
                                               placeholder="{{ $empresa->gateway_api_key ? '•••••••••••• (configurada)' : 'Cole a API key do Asaas' }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Ambiente</label>
                                        <select name="gateway_ambiente" class="form-control">
                                            <option value="sandbox" {{ $empresa->gateway_ambiente !== 'producao' ? 'selected' : '' }}>Sandbox (testes)</option>
                                            <option value="producao" {{ $empresa->gateway_ambiente === 'producao' ? 'selected' : '' }}>Produção (valores reais)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="regerar_webhook" name="regerar_webhook" value="1">
                                    <label class="custom-control-label" for="regerar_webhook">Gerar novo token do webhook</label>
                                </div>

                                <div class="frm-sec"><i class="fa fa-percentage"></i>Encargos por atraso <small class="text-muted font-weight-normal ml-1">(aplicados pelo gateway após o vencimento)</small></div>
                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label>Multa (%)</label>
                                            <input type="number" step="0.01" min="0" max="2" name="cobranca_multa_percentual" class="form-control"
                                                   value="{{ old('cobranca_multa_percentual', $empresa->cobranca_multa_percentual) }}" placeholder="Ex.: 2">
                                            <small class="text-muted">Percentual único sobre o valor, máx. 2%.</small>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label>Juros (% ao mês)</label>
                                            <input type="number" step="0.01" min="0" max="1" name="cobranca_juros_mes_percentual" class="form-control"
                                                   value="{{ old('cobranca_juros_mes_percentual', $empresa->cobranca_juros_mes_percentual) }}" placeholder="Ex.: 1">
                                            <small class="text-muted">Proporcional aos dias de atraso, máx. 1% a.m.</small>
                                        </div>
                                    </div>
                                </div>
                                <small class="text-muted d-block">Valem para as cobranças geradas daqui em diante — cobranças já emitidas mantêm as condições originais. Em branco = sem encargos.</small>
                            </div>
                            <div class="integ-panel__footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar cobrança</button></div>
                        </form>
                    </section>

                    {{-- ================= NFSE ================= --}}
                    <section class="integ-panel" id="secao-nfse">
                        <form method="POST" action="{{ $rotaUpdate }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="_secao" value="nfse">
                            <div class="integ-panel__body">
                                <div class="frm-sec"><i class="fa fa-file-invoice"></i>Emissão de nota fiscal de serviço</div>
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>Provedor de emissão</label>
                                        <select name="nfse_provedor" class="form-control">
                                            @foreach(['nenhum' => 'Não emitir', 'manual' => 'Manual — secretaria emite na prefeitura e registra aqui', 'agregador' => 'Agregador — envio automático via API (Focus NFe, eNotas…)'] as $val => $lab)
                                                <option value="{{ $val }}" {{ ($empresa->nfse_provedor ?? 'nenhum') === $val ? 'selected' : '' }}>{{ $lab }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label>Inscrição municipal</label>
                                        <input type="text" name="nfse_inscricao_municipal" class="form-control" maxlength="30" value="{{ $empresa->nfse_inscricao_municipal }}">
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label>Código de serviço (LC 116)</label>
                                        <input type="text" name="nfse_codigo_servico" class="form-control" maxlength="20" value="{{ $empresa->nfse_codigo_servico }}" placeholder="Ex.: 8.02 / 0802">
                                    </div>
                                    <div class="col-md-5 form-group">
                                        <label>URL da API do agregador</label>
                                        <input type="url" name="nfse_api_url" class="form-control" maxlength="200" value="{{ $empresa->nfse_api_url }}" placeholder="https://api.exemplo.com/v2">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Token do agregador</label>
                                        <input type="password" name="nfse_api_token" class="form-control" maxlength="200" placeholder="{{ $empresa->nfse_api_token ? '•••••• (preencha para trocar)' : '' }}">
                                    </div>
                                    <div class="col-md-3 form-group d-flex align-items-end">
                                        <div class="form-check">
                                            <input type="checkbox" name="nfse_emitir_automatico" value="1" class="form-check-input" id="nfseAuto" {{ $empresa->nfse_emitir_automatico ? 'checked' : '' }}>
                                            <label class="form-check-label" for="nfseAuto">Emitir automaticamente na baixa</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="integ-panel__footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar NFS-e</button></div>
                        </form>
                    </section>

                    {{-- ================= WHATSAPP ================= --}}
                    <section class="integ-panel" id="secao-whatsapp">
                        <form method="POST" action="{{ $rotaUpdate }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="_secao" value="whatsapp">
                            <div class="integ-panel__body">
                                <div class="frm-sec"><i class="fab fa-whatsapp"></i>Envio de mensagens</div>
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label>Modo de envio</label>
                                        <select name="whatsapp_provedor" class="form-control">
                                            <option value="manual" {{ ($empresa->whatsapp_provedor ?? 'manual') === 'manual' ? 'selected' : '' }}>Assistido — fila com links wa.me</option>
                                            <option value="evolution" {{ ($empresa->whatsapp_provedor ?? '') === 'evolution' ? 'selected' : '' }}>Automático — Evolution API</option>
                                        </select>
                                        <small class="text-muted">No automático, as mensagens saem sozinhas a cada 15 minutos.</small>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>URL da Evolution API</label>
                                        <input type="url" name="evolution_api_url" class="form-control" maxlength="200" placeholder="https://evo.seudominio.com"
                                               value="{{ old('evolution_api_url', $empresa->evolution_api_url) }}">
                                    </div>
                                    <div class="col-md-2 form-group">
                                        <label>Instância</label>
                                        <input type="text" name="evolution_instancia" class="form-control" maxlength="100"
                                               value="{{ old('evolution_instancia', $empresa->evolution_instancia) }}">
                                    </div>
                                    <div class="col-md-2 form-group">
                                        <label>Chave da API</label>
                                        <input type="password" name="evolution_api_key" class="form-control" maxlength="200" placeholder="{{ $empresa->evolution_api_key ? '••••••••' : '' }}">
                                        <small class="text-muted">Vazio mantém.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="integ-panel__footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar WhatsApp</button></div>
                        </form>
                    </section>

                    {{-- ================= IA ================= --}}
                    <section class="integ-panel" id="secao-ia">
                        <form method="POST" action="{{ $rotaUpdate }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="_secao" value="ia">
                            <div class="integ-panel__body">
                                <div class="frm-sec"><i class="fa fa-robot"></i>Inteligência artificial</div>
                                <div class="row">
                                    <div class="col-md-5 form-group">
                                        <label>Endpoint OpenAI-compatible</label>
                                        <input type="url" name="ia_endpoint" class="form-control" placeholder="https://api.openai.com/v1"
                                               value="{{ old('ia_endpoint', $empresa->ia_endpoint) }}">
                                        <small class="text-muted">OpenAI, OpenRouter, Ollama ou qualquer API com <code>/chat/completions</code>. Vazio usa OpenAI.</small>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Chave da API</label>
                                        <input type="password" name="ia_api_key" class="form-control" placeholder="{{ $empresa->ia_api_key ? '••••••••••••' : 'sk-...' }}">
                                        <small class="text-muted">Vazio mantém a chave atual.</small>
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label>Modelo</label>
                                        <input type="text" name="ia_modelo" class="form-control" placeholder="gpt-4o-mini"
                                               value="{{ old('ia_modelo', $empresa->ia_modelo) }}">
                                    </div>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" name="ia_ativa" value="1" class="form-check-input" id="iaAtiva"
                                        {{ old('ia_ativa', $empresa->ia_ativa) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="iaAtiva">Ativar recursos de IA (parecer descritivo do aluno no boletim)</label>
                                </div>
                            </div>
                            <div class="integ-panel__footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar IA</button></div>
                        </form>
                    </section>

                    {{-- ================= PREFERENCIAS ================= --}}
                    <section class="integ-panel" id="secao-preferencias">
                        <form method="POST" action="{{ $rotaUpdate }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="_secao" value="preferencias">
                            <div class="integ-panel__body">
                                <div class="frm-sec"><i class="fa fa-lock"></i>Bloqueio por inadimplência no portal da família</div>
                                <div class="row">
                                    <div class="col-md-8 form-group">
                                        <label>Áreas suspensas quando há mensalidade em atraso</label>
                                        <div class="d-flex flex-wrap" style="gap: .5rem 1.5rem">
                                            @foreach($servicosBloqueaveis as $chave => $rotulo)
                                                <div class="form-check">
                                                    <input type="checkbox" name="bloqueio_inadimplencia[]" value="{{ $chave }}" class="form-check-input" id="bloq_{{ $chave }}"
                                                        {{ in_array($chave, old('bloqueio_inadimplencia', $empresa->bloqueio_inadimplencia ?? []), true) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="bloq_{{ $chave }}">{{ $rotulo }}</label>
                                                </div>
                                            @endforeach
                                        </div>
                                        <small class="text-muted">O financeiro nunca é bloqueado — a família precisa conseguir ver e pagar a pendência.</small>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Tolerância após o vencimento (dias)</label>
                                        <input type="number" min="0" max="90" name="bloqueio_tolerancia_dias" class="form-control"
                                               value="{{ old('bloqueio_tolerancia_dias', $empresa->bloqueio_tolerancia_dias ?? 0) }}">
                                        <small class="text-muted">0 = bloqueia no dia seguinte ao vencimento.</small>
                                    </div>
                                </div>

                                <div class="frm-sec"><i class="fa fa-shopping-cart"></i>Checkout da matrícula — taxa paga na hora</div>
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label>Valor da taxa de matrícula (R$)</label>
                                        <input type="number" step="0.01" min="0" name="taxa_matricula_valor" class="form-control"
                                               value="{{ old('taxa_matricula_valor', $empresa->taxa_matricula_valor) }}" placeholder="Vazio = sem cobrança">
                                        <small class="text-muted">Toda matrícula nova gera a cobrança automaticamente — a família paga no portal com PIX, boleto ou cartão.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="integ-panel__footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar preferências</button></div>
                        </form>
                    </section>

                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-outline card-secondary">
                <div class="card-body py-3">
                    <i class="fas fa-code mr-1"></i> <strong>API pública:</strong> exponha alunos, turmas, matrículas, boletins e mensalidades para sistemas externos.
                    <a href="{{ route('api_token.index') }}" class="btn btn-sm btn-outline-primary ml-2"><i class="fas fa-key mr-1"></i> Gerenciar tokens</a>
                </div>
            </div>

            <div class="card card-outline card-info">
                <div class="card-header font-weight-bold"><i class="fas fa-bell mr-1"></i> Webhook (baixa automática)</div>
                <div class="card-body">
                    <p class="small text-muted">Cadastre esta URL no painel Asaas (Integrações → Webhooks) para a mensalidade baixar sozinha quando o boleto/Pix for pago:</p>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" readonly value="{{ $webhookUrl }}" onclick="this.select()">
                    </div>
                    <hr>
                    <p class="small mb-1"><strong>Como funciona:</strong></p>
                    <ol class="small text-muted pl-3">
                        <li>Secretaria gera a cobrança na mensalidade (botão <i class="fas fa-barcode"></i>).</li>
                        <li>Família paga o boleto ou o Pix copia-e-cola.</li>
                        <li>O webhook baixa a mensalidade automaticamente — ou a sincronização horária confere.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
<script>
$(function () {
    var $steps = $('.integ-step');
    var $panels = $('.integ-panel');

    function abrir(alvo, gravarHash) {
        $steps.removeClass('integ-step--ativo');
        $panels.removeClass('integ-panel--ativo');
        $steps.filter('[data-alvo="' + alvo + '"]').addClass('integ-step--ativo');
        $('#' + alvo).addClass('integ-panel--ativo');
        if (gravarHash !== false) {
            history.replaceState(null, '', '#' + alvo);
        }
    }

    $steps.on('click', function () {
        abrir($(this).data('alvo'));
    });

    var hash = window.location.hash.replace('#', '');
    if (hash && $('#' + hash).length) {
        abrir(hash, false);
    } else {
        abrir('secao-cobranca', false);
    }
});
</script>
@endpush

@push('css')
<style>
    /* Layout de configuracoes em passos — navegacao vertical com
       status de cada integracao e painel de formulario ao lado. */
    .integ {
        display: flex; align-items: stretch; background: #fff;
        border: 1px solid #e5e9f0; border-radius: 12px; overflow: hidden;
        min-height: 480px;
    }
    .integ__nav {
        flex: 0 0 240px; background: #f8fafc; border-right: 1px solid #e5e9f0;
        padding: .75rem .6rem; display: flex; flex-direction: column; gap: .25rem;
    }
    .integ-step {
        display: flex; align-items: center; gap: .65rem; width: 100%;
        background: transparent; border: 1px solid transparent; border-radius: 10px;
        padding: .6rem .65rem; text-align: left; cursor: pointer;
        transition: background .15s, border-color .15s;
    }
    .integ-step:hover { background: #eef2f7; }
    .integ-step--ativo {
        background: #fff; border-color: #dbe3ee;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .07);
    }
    .integ-step__icone {
        width: 34px; height: 34px; border-radius: 9px; flex: none;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: .95rem; color: #fff;
    }
    .integ-step__icone--cobranca { background: #2563eb; }
    .integ-step__icone--nfse { background: #7c3aed; }
    .integ-step__icone--whatsapp { background: #16a34a; }
    .integ-step__icone--ia { background: #db2777; }
    .integ-step__icone--preferencias { background: #475569; }
    .integ-step__texto { flex: 1; min-width: 0; }
    .integ-step__titulo {
        display: block; font-weight: 700; font-size: .85rem; color: #1f2937; line-height: 1.2;
    }
    .integ-step__resumo {
        display: block; font-size: .68rem; color: #64748b; line-height: 1.25;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .integ-step__dot {
        width: 9px; height: 9px; border-radius: 50%; flex: none;
        background: #cbd5e1;
    }
    .integ-step__dot--ok { background: #22c55e; box-shadow: 0 0 0 3px #dcfce7; }

    .integ__panels { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .integ-panel { display: none; flex: 1; }
    .integ-panel--ativo { display: flex; flex-direction: column; }
    .integ-panel form { display: flex; flex-direction: column; flex: 1; }
    .integ-panel__body { padding: 1.1rem 1.25rem .5rem; flex: 1; }
    .integ-panel__footer {
        padding: .8rem 1.25rem; border-top: 1px solid #eef1f6; background: #fbfcfe;
        border-radius: 0 0 12px 0;
    }

    /* No celular os passos viram trilho horizontal rolavel em cima. */
    @media (max-width: 991.98px) {
        .integ { flex-direction: column; min-height: 0; }
        .integ__nav {
            flex: none; flex-direction: row; overflow-x: auto;
            border-right: 0; border-bottom: 1px solid #e5e9f0;
            padding: .6rem; gap: .5rem;
        }
        .integ-step { flex: none; width: auto; padding: .5rem .6rem; }
        .integ-step__resumo { display: none; }
    }
</style>
@endpush
