@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Leia o contrato completo antes de assinar" />
@stop

@section('content')
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-file-contract"></i> Contrato de matrícula — {{ $contrato->aluno->pessoa->nome ?? 'Aluno' }}</h3>
        </div>
        <div class="card-body">
            <div style="white-space:pre-line;background:#f8fafc;border:1px solid #e8edf5;border-radius:10px;padding:1rem;font-size:.88rem;max-height:420px;overflow-y:auto;">{{ $contrato->conteudo }}</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-pen-fancy"></i> Assinatura eletrônica</h3></div>
        <form method="POST" action="{{ route('portal.contratos.confirmar', $contrato->id) }}">
            @csrf
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    Ao assinar, registramos seu <strong>nome, CPF, data/hora, endereço IP e dispositivo</strong> como evidências,
                    conforme a MP nº 2.200-2/2001. O CPF precisa ser o mesmo do seu cadastro de responsável.
                </div>
                <div class="form-row">
                    <div class="form-group col-md-7">
                        <label>Nome completo do responsável *</label>
                        <input type="text" name="assinante_nome" class="form-control" required minlength="8" value="{{ old('assinante_nome', $nomeUsuario) }}" placeholder="Exatamente como no documento">
                    </div>
                    <div class="form-group col-md-5">
                        <label>CPF do responsável *</label>
                        <input type="text" name="assinante_cpf" class="form-control" required maxlength="14" value="{{ old('assinante_cpf') }}" placeholder="000.000.000-00" pattern="\d{3}\.\d{3}\.\d{3}-\d{2}">
                    </div>
                </div>
                <div class="form-group form-check">
                    <input type="checkbox" class="form-check-input" id="ciencia" name="ciencia" value="1" required>
                    <label class="form-check-label" for="ciencia">
                        Declaro que <strong>li e concordo</strong> com todas as cláusulas do contrato acima.
                    </label>
                </div>
            </div>
            <div class="card-footer d-flex" style="gap:.5rem;">
                <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Assinar contrato</button>
                <a href="{{ route('portal.contratos') }}" class="btn btn-secondary">Voltar</a>
            </div>
        </form>
    </div>
@stop
