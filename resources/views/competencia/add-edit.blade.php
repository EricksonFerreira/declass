@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title title="Nova competência" />
@stop

@section('content')
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('competencia.store') }}">
            @csrf

            <div class="row">
                <div class="col-md-2">
                    <x-form-input name="codigo" label="Código (ex.: BNCC)" :value="old('codigo')" maxlength="20" placeholder="EF01MA01" />
                </div>
                <div class="col-md-10">
                    <x-form-input name="descricao" label="Descrição" :value="old('descricao')" required maxlength="400" placeholder="Habilidade ou competência a desenvolver" />
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <x-form-select name="disciplina_id" label="Disciplina" :options="['' => 'Todas'] + $disciplinas->pluck('nome', 'id')->all()" :selected="old('disciplina_id', '')" />
                </div>
                <div class="col-md-6">
                    <x-form-select name="etapa_id" label="Etapa" :options="['' => 'Todas'] + $etapas->pluck('nome', 'id')->all()" :selected="old('etapa_id', '')" />
                </div>
            </div>

            <div class="mt-3">
                <a href="{{ route('competencia.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Cadastrar</button>
                <small class="text-muted ml-2">Competências sem etapa valem para todos os alunos; com etapa, só para alunos dela.</small>
            </div>
        </form>
    </div>
</div>
@stop
