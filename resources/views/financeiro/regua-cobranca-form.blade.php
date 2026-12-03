@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="isset($regra) ? 'Editar regra da régua' : 'Nova regra da régua'" />
@stop

@section('content')
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ isset($regra) ? route('regua_cobranca.update', $regra->id) : route('regua_cobranca.store') }}">
                    @csrf
                    @if(isset($regra))
                        @method('PUT')
                    @endif

                    <div class="frm-sec"><i class="fa fa-clock"></i>Momento do disparo</div>
                    <div class="row">
                        <div class="col-md-5">
                            <x-form-input name="dias" type="number" label="Dias em relação ao vencimento" :value="old('dias', $regra->dias ?? -3)" min="-60" max="60" required />
                        </div>
                        <div class="col-md-7 d-flex align-items-end pb-3">
                            <small class="text-muted">
                                Negativo = antes (ex.: <strong>-3</strong> = três dias antes); <strong>0</strong> = no dia; positivo = após (ex.: <strong>7</strong> = uma semana de atraso).
                                Não pode repetir o momento de outra regra.
                            </small>
                        </div>
                    </div>

                    <div class="frm-sec"><i class="fa fa-paper-plane"></i>Canais de envio</div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="canal_app" name="canal_app" value="1" {{ old('canal_app', $regra->canal_app ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="canal_app">Portal <small class="text-muted">(notificação no sino do responsável)</small></label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="canal_email" name="canal_email" value="1" {{ old('canal_email', $regra->canal_email ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="canal_email">E-mail <small class="text-muted">(dos responsáveis cadastrados no aluno)</small></label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="canal_whatsapp" name="canal_whatsapp" value="1" {{ old('canal_whatsapp', $regra->canal_whatsapp ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label" for="canal_whatsapp">WhatsApp <small class="text-muted">(fila de envio)</small></label>
                            </div>
                            <small class="text-muted d-block mt-1">Escolha ao menos um canal.</small>
                        </div>
                    </div>

                    @if(isset($regra))
                        <div class="frm-sec"><i class="fa fa-toggle-on"></i>Situação</div>
                        <div class="form-check">
                            <input type="hidden" name="ativo" value="0">
                            <input type="checkbox" class="form-check-input" id="ativo" name="ativo" value="1" {{ old('ativo', $regra->ativo) ? 'checked' : '' }}>
                            <label class="form-check-label" for="ativo">Regra ativa <small class="text-muted">(regras inativas não disparam lembretes)</small></label>
                        </div>
                    @else
                        <input type="hidden" name="ativo" value="1">
                    @endif

                    <div class="mt-3">
                        <a href="{{ route('regua_cobranca.index') }}" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar regra</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-lightbulb mr-1"></i> Exemplo de régua completa</h3></div>
            <div class="card-body small text-muted">
                <ul class="pl-3 mb-0">
                    <li class="mb-2"><strong>-3 dias</strong> — aviso amigável antes do vencimento</li>
                    <li class="mb-2"><strong>0 (no dia)</strong> — lembrete de que vence hoje</li>
                    <li class="mb-2"><strong>+7 dias</strong> — cobrança de atraso com orientação de contato</li>
                </ul>
                <hr>
                <p class="mb-0">Cada regra dispara <strong>uma única vez por mensalidade</strong> — a família nunca recebe o mesmo lembrete repetido.</p>
            </div>
        </div>
    </div>
</div>
@stop
