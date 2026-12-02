@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="{{ $conta ? 'Conta '.$conta->codigo.' — codigo e hierarquia nao podem ser alterados' : 'O código é gerado automaticamente a partir da conta pai' }}" />
@stop

@section('content')
<div class="card">
    <form method="POST" action="{{ $conta ? route('plano_contas.update', $conta) : route('plano_contas.store') }}">
        @csrf
        @if($conta)
            @method('PUT')
        @endif
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    @foreach($errors->all() as $erro)
                        <div>{{ $erro }}</div>
                    @endforeach
                </div>
            @endif

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="nome">Nome da conta *</label>
                        <input type="text" name="nome" id="nome" class="form-control" required maxlength="120"
                               value="{{ old('nome', $conta->nome ?? '') }}" placeholder="Ex.: Mensalidades">
                    </div>
                </div>

                @if(! $conta)
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="parent_id">Conta pai</label>
                            <select name="parent_id" id="parent_id" class="form-control">
                                <option value="">Conta raiz</option>
                                @foreach($pais as $pai)
                                    <option value="{{ $pai->id }}" {{ (string) old('parent_id') === (string) $pai->id ? 'selected' : '' }}>{{ $pai->rotulo_completo }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="tipo">Tipo *</label>
                            <select name="tipo" id="tipo" class="form-control">
                                <option value="receita" {{ old('tipo') === 'receita' ? 'selected' : '' }}>Receita</option>
                                <option value="despesa" {{ old('tipo') === 'despesa' ? 'selected' : '' }}>Despesa</option>
                            </select>
                            <small class="text-muted">Conta filha herda o tipo do pai automaticamente.</small>
                        </div>
                    </div>
                @else
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="d-block">Situação</label>
                            <div class="form-check">
                                <input type="checkbox" name="ativo" id="ativo" value="1" class="form-check-input" {{ old('ativo', $conta->ativo) ? 'checked' : '' }}>
                                <label for="ativo" class="form-check-label">Conta ativa</label>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Salvar</button>
            <a href="{{ route('plano_contas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
@stop
