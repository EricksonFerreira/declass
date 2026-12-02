@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    <div class="card card-outline card-primary">
        <form method="POST" action="{{ route('cheque.store') }}">
            @csrf
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Pagador *</label>
                        <input type="text" name="pagador" class="form-control" required maxlength="150" value="{{ old('pagador') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Conta a receber vinculada (opcional)</label>
                        <select name="conta_receber_id" class="form-control">
                            <option value="">Nenhuma</option>
                            @foreach($contasPendentes as $conta)
                                <option value="{{ $conta->id }}" {{ (string) old('conta_receber_id') === (string) $conta->id ? 'selected' : '' }}>
                                    #{{ $conta->id }} — {{ $conta->descricao }} (vence {{ $conta->data_vencimento->format('d/m/Y') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Banco</label>
                        <input type="text" name="banco" class="form-control" maxlength="60" value="{{ old('banco') }}" placeholder="Ex.: 001 — Banco do Brasil">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Agência</label>
                        <input type="text" name="agencia" class="form-control" maxlength="20" value="{{ old('agencia') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Conta</label>
                        <input type="text" name="conta" class="form-control" maxlength="30" value="{{ old('conta') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Nº do cheque</label>
                        <input type="text" name="numero_cheque" class="form-control" maxlength="30" value="{{ old('numero_cheque') }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Valor *</label>
                        <input type="number" step="0.01" min="0.01" name="valor" class="form-control" required value="{{ old('valor') }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Data de emissão</label>
                        <input type="date" name="data_emissao" class="form-control" value="{{ old('data_emissao') }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Bom para (vencimento) *</label>
                        <input type="date" name="data_vencimento" class="form-control" required value="{{ old('data_vencimento') }}">
                    </div>
                </div>
                <div class="form-group">
                    <label>Observações</label>
                    <textarea name="observacoes" class="form-control" rows="2" maxlength="2000">{{ old('observacoes') }}</textarea>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Registrar cheque</button>
                <a href="{{ route('cheque.index') }}" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
@stop
