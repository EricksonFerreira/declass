@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title title="Novo curso EAD" />
@stop

@section('content')
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('curso.store') }}">
            @csrf

            <div class="row">
                <div class="col-md-8">
                    <x-form-input name="nome" label="Nome do curso" :value="old('nome')" required maxlength="150" placeholder="Ex.: Reforço de Matemática — 6º ao 9º ano" />
                </div>
            </div>
            <div class="row">
                <div class="col-md-8">
                    <label class="form-label">Descrição</label>
                    <textarea name="descricao" rows="3" class="form-control" maxlength="2000" placeholder="O que o aluno vai aprender nesta trilha">{{ old('descricao') }}</textarea>
                </div>
            </div>

            <div class="mt-3">
                <a href="{{ route('curso.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Criar curso</button>
                <small class="text-muted ml-2">Após criar, você adiciona as aulas da trilha e vincula as turmas.</small>
            </div>
        </form>
    </div>
</div>
@stop
