@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Informe o saldo inicial em dinheiro para começar o dia" />
@stop

@section('content')
<div class="card">
    <form method="POST" action="{{ route('caixa.abrir') }}">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    @foreach($errors->all() as $erro)
                        <div>{{ $erro }}</div>
                    @endforeach
                </div>
            @endif
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="saldo_inicial">Saldo inicial (R$) *</label>
                        <input type="number" step="0.01" min="0" name="saldo_inicial" id="saldo_inicial" class="form-control" required value="{{ old('saldo_inicial', '0') }}">
                        <small class="text-muted">Troco em dinheiro disponível na gaveta no início do dia.</small>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="form-group">
                        <label for="observacoes">Observações</label>
                        <input type="text" name="observacoes" id="observacoes" class="form-control" maxlength="2000" value="{{ old('observacoes') }}">
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="fas fa-lock-open mr-1"></i> Abrir caixa</button>
            <a href="{{ route('caixa.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
@stop
