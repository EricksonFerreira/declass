@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="isset($responsavel) ? 'Editar Responsável' : 'Novo Responsável'" />
@stop

@push('css')
<link rel="stylesheet" href="{{ asset('css/wizard-steps.css') }}">
<style>
    .uf-card { background: #fff; border: 1px solid #e8edf5; border-radius: 16px; box-shadow: 0 1px 3px rgba(15,23,42,.05); margin-bottom: 1rem; overflow: hidden; }
    .uf-head { display: flex; align-items: center; gap: .6rem; padding: .85rem 1.15rem; border-bottom: 1px solid #f1f5f9; background: #fbfcfe; }
    .uf-head i { width: 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: .78rem; flex-shrink: 0; }
    .uf-head .uf-t { font-size: .86rem; font-weight: 800; color: #0f172a; }
    .uf-head .uf-s { font-size: .72rem; color: #94a3b8; }
    .uf-ic--blue { background: #eff6ff; color: #3b82f6; }
    .uf-ic--green { background: #f0fdf4; color: #22c55e; }
    .uf-ic--violet { background: #f5f3ff; color: #8b5cf6; }
    .uf-body { padding: 1.1rem 1.15rem .4rem; }
    .uf-body .form-control { border-radius: 10px; border: 1.5px solid #e2e8f0; font-size: .85rem; }
    .uf-body .form-control:focus { border-color: #93c5fd; box-shadow: 0 0 0 .15rem rgba(59,130,246,.12); }
    .uf-body label { font-size: .78rem; font-weight: 700; color: #475569; }
</style>
@endpush

@section('content')
@php($p = $responsavel->pessoa ?? null)
<div data-wizard>
    <div class="uf-card" style="padding: 1.1rem 1.15rem .2rem;">
        <div class="wz-steps">
            <div class="wz-step" data-goto="0">
                <span class="wz-num">1</span>
                <span class="wz-label">Dados pessoais</span>
            </div>
            <div class="wz-step" data-goto="1">
                <span class="wz-num">2</span>
                <span class="wz-label">Contato e endereço</span>
            </div>
            <div class="wz-step" data-goto="2">
                <span class="wz-num">3</span>
                <span class="wz-label">Responsável</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ isset($responsavel) ? route('responsavel.update', $responsavel->id) : route('responsavel.store') }}" novalidate>
        @csrf
        @if(isset($responsavel))
            @method('PUT')
        @endif

        {{-- Etapa 1: dados pessoais --}}
        <div class="wz-pane" data-step="0">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-user uf-ic--blue"></i>
                    <div>
                        <div class="uf-t">Dados pessoais</div>
                        <div class="uf-s">Identificação do responsável</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-6">
                            <x-form-input name="nome" label="Nome completo" :value="old('nome', $p->nome ?? '')" required maxlength="255" />
                        </div>
                        <div class="col-md-6">
                            <x-form-input name="nome_social" label="Nome social" :value="old('nome_social', $p->nome_social ?? '')" maxlength="255" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <x-form-input name="cpf" label="CPF" :value="old('cpf', $p->cpf ?? '')" maxlength="20" placeholder="000.000.000-00" />
                        </div>
                        <div class="col-md-3">
                            <x-form-input name="rg" label="RG" :value="old('rg', $p->rg ?? '')" maxlength="20" />
                        </div>
                        <div class="col-md-3">
                            <x-form-input name="data_nascimento" type="date" label="Data de nascimento" :value="old('data_nascimento', optional($p->data_nascimento ?? null)->format('Y-m-d'))" />
                        </div>
                        <div class="col-md-3">
                            <x-form-select name="sexo" label="Sexo" :options="$sexos ?? []" :selected="old('sexo', $p->sexo ?? '')" placeholder="Selecionar" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Etapa 2: contato e endereco --}}
        <div class="wz-pane" data-step="1">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-address-book uf-ic--violet"></i>
                    <div>
                        <div class="uf-t">Contato e endereço</div>
                        <div class="uf-s">Como a escola encontra o responsável</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-4">
                            <x-form-input name="email" type="email" label="E-mail" :value="old('email', $p->email ?? '')" maxlength="255" />
                        </div>
                        <div class="col-md-4">
                            <x-form-input name="telefone" label="Telefone" :value="old('telefone', $p->telefone ?? '')" maxlength="30" placeholder="(00) 0000-0000" />
                        </div>
                        <div class="col-md-4">
                            <x-form-input name="celular" label="Celular" :value="old('celular', $p->celular ?? '')" maxlength="30" placeholder="(00) 00000-0000" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <x-form-input name="cep" label="CEP" :value="old('cep', $p->cep ?? '')" maxlength="10" placeholder="00000-000" />
                        </div>
                        <div class="col-md-5">
                            <x-form-input name="endereco" label="Endereço" :value="old('endereco', $p->endereco ?? '')" maxlength="500" />
                        </div>
                        <div class="col-md-2">
                            <x-form-input name="cidade" label="Cidade" :value="old('cidade', $p->cidade ?? '')" maxlength="120" />
                        </div>
                        <div class="col-md-2">
                            <x-form-input name="estado" label="UF" :value="old('estado', $p->estado ?? '')" maxlength="2" placeholder="SP" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Etapa 3: dados do responsavel --}}
        <div class="wz-pane" data-step="2">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-user-friends uf-ic--green"></i>
                    <div>
                        <div class="uf-t">Dados do responsável</div>
                        <div class="uf-s">Profissão, acesso ao portal e observações</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-4">
                            <x-form-input name="profissao" label="Profissão" :value="old('profissao', $responsavel->profissao ?? '')" maxlength="120" />
                        </div>
                        <div class="col-md-4">
                            <x-form-input name="local_trabalho" label="Local de trabalho" :value="old('local_trabalho', $responsavel->local_trabalho ?? '')" maxlength="160" />
                        </div>
                        <div class="col-md-4">
                            <x-form-select name="user_id" label="Conta de acesso (portal)" :options="$usuariosPortal ?? []" :selected="old('user_id', $responsavel->user_id ?? '')" placeholder="Sem acesso ao portal" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <x-form-select name="ativo" label="Status" :options="['S' => 'Ativo', 'N' => 'Inativo']" :selected="old('ativo', $responsavel->ativo ?? 'S')" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <label class="form-label">Observações</label>
                            <textarea name="observacoes" rows="3" class="form-control" maxlength="4000" placeholder="Anotações internas sobre o responsável...">{{ old('observacoes', $responsavel->observacoes ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="wz-foot">
            <a href="{{ route('responsavel.index') }}" class="btn btn-secondary">Cancelar</a>
            <div class="wz-nav">
                <button type="button" class="btn btn-outline-secondary" data-wz-prev style="display:none;">
                    <i class="fa fa-arrow-left mr-1"></i> Voltar
                </button>
                <button type="button" class="btn btn-primary" data-wz-next>
                    Próximo <i class="fa fa-arrow-right ml-1"></i>
                </button>
                <button type="submit" class="btn btn-success" data-wz-submit style="display:none;">
                    <i class="fa fa-check mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </form>
</div>
@stop

@push('js')
<script src="{{ asset('js/wizard-steps.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    function mascara(el, fn) {
        if (!el) { return; }
        el.addEventListener('input', function () {
            el.value = fn(el.value.replace(/\D/g, ''));
        });
    }
    function maskCpf(v) {
        v = v.slice(0, 11);
        if (v.length <= 3) { return v; }
        if (v.length <= 6) { return v.slice(0, 3) + '.' + v.slice(3); }
        if (v.length <= 9) { return v.slice(0, 3) + '.' + v.slice(3, 6) + '.' + v.slice(6); }
        return v.slice(0, 3) + '.' + v.slice(3, 6) + '.' + v.slice(6, 9) + '-' + v.slice(9);
    }
    function maskFone(v) {
        v = v.slice(0, 11);
        if (v.length <= 2) { return v; }
        var fim = v.length > 10 ? 7 : 6;
        return v.length <= fim
            ? '(' + v.slice(0, 2) + ') ' + v.slice(2)
            : '(' + v.slice(0, 2) + ') ' + v.slice(2, fim) + '-' + v.slice(fim);
    }
    function maskCep(v) {
        v = v.slice(0, 8);
        return v.length <= 5 ? v : v.slice(0, 5) + '-' + v.slice(5);
    }
    mascara(document.querySelector('[name="cpf"]'), maskCpf);
    mascara(document.querySelector('[name="telefone"]'), maskFone);
    mascara(document.querySelector('[name="celular"]'), maskFone);
    mascara(document.querySelector('[name="cep"]'), maskCep);
});
</script>
@endpush
