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
            <div class="card card-outline card-primary">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs" id="integ-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link" id="tab-cobranca" data-toggle="pill" href="#secao-cobranca" role="tab"><i class="fas fa-plug mr-1"></i> Cobrança</a></li>
                        <li class="nav-item"><a class="nav-link" id="tab-nfse" data-toggle="pill" href="#secao-nfse" role="tab"><i class="fas fa-file-invoice mr-1"></i> NFS-e</a></li>
                        <li class="nav-item"><a class="nav-link" id="tab-whatsapp" data-toggle="pill" href="#secao-whatsapp" role="tab"><i class="fab fa-whatsapp mr-1"></i> WhatsApp</a></li>
                        <li class="nav-item"><a class="nav-link" id="tab-ia" data-toggle="pill" href="#secao-ia" role="tab"><i class="fas fa-robot mr-1"></i> IA</a></li>
                        <li class="nav-item"><a class="nav-link" id="tab-preferencias" data-toggle="pill" href="#secao-preferencias" role="tab"><i class="fas fa-sliders-h mr-1"></i> Preferências</a></li>
                    </ul>
                </div>
                <div class="tab-content">

                    {{-- ================= COBRANCA ================= --}}
                    <div class="tab-pane fade" id="secao-cobranca" role="tabpanel">
                        <form method="POST" action="{{ $rotaUpdate }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="_secao" value="cobranca">
                            <div class="card-body">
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
                                <hr>
                                <p class="small font-weight-bold mb-2"><i class="fas fa-percentage mr-1"></i> Encargos por atraso <small class="text-muted font-weight-normal">(aplicados pelo gateway após o vencimento)</small></p>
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
                            <div class="card-footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar cobrança</button></div>
                        </form>
                    </div>

                    {{-- ================= NFSE ================= --}}
                    <div class="tab-pane fade" id="secao-nfse" role="tabpanel">
                        <form method="POST" action="{{ $rotaUpdate }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="_secao" value="nfse">
                            <div class="card-body">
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
                            <div class="card-footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar NFS-e</button></div>
                        </form>
                    </div>

                    {{-- ================= WHATSAPP ================= --}}
                    <div class="tab-pane fade" id="secao-whatsapp" role="tabpanel">
                        <form method="POST" action="{{ $rotaUpdate }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="_secao" value="whatsapp">
                            <div class="card-body">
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
                            <div class="card-footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar WhatsApp</button></div>
                        </form>
                    </div>

                    {{-- ================= IA ================= --}}
                    <div class="tab-pane fade" id="secao-ia" role="tabpanel">
                        <form method="POST" action="{{ $rotaUpdate }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="_secao" value="ia">
                            <div class="card-body">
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
                            <div class="card-footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar IA</button></div>
                        </form>
                    </div>

                    {{-- ================= PREFERENCIAS ================= --}}
                    <div class="tab-pane fade" id="secao-preferencias" role="tabpanel">
                        <form method="POST" action="{{ $rotaUpdate }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="_secao" value="preferencias">
                            <div class="card-body">
                                <h6 class="font-weight-bold"><i class="fas fa-lock mr-1"></i> Bloqueio por inadimplência no portal da família</h6>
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
                                <hr>
                                <h6 class="font-weight-bold"><i class="fas fa-shopping-cart mr-1"></i> Checkout da matrícula — taxa paga na hora</h6>
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label>Valor da taxa de matrícula (R$)</label>
                                        <input type="number" step="0.01" min="0" name="taxa_matricula_valor" class="form-control"
                                               value="{{ old('taxa_matricula_valor', $empresa->taxa_matricula_valor) }}" placeholder="Vazio = sem cobrança">
                                        <small class="text-muted">Toda matrícula nova gera a cobrança automaticamente — a família paga no portal com PIX, boleto ou cartão.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar preferências</button></div>
                        </form>
                    </div>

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
    // abre a aba indicada no hash (#secao-x) e mantem o hash ao trocar
    var hash = window.location.hash;
    if (hash && $('#integ-tabs a[href="' + hash + '"]').length) {
        $('#integ-tabs a[href="' + hash + '"]').tab('show');
    } else {
        $('#integ-tabs a:first').tab('show');
    }
    $('#integ-tabs a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
        history.replaceState(null, '', e.target.getAttribute('href'));
    });
});
</script>
@endpush
