@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Leia e assine eletronicamente os contratos de matrícula" />
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @forelse($contratos as $contrato)
        <div class="card card-outline card-{{ $contrato->status === 'assinado' ? 'success' : 'warning' }}">
            <div class="card-header py-2 d-flex flex-wrap align-items-center" style="gap:.75rem;">
                <div class="flex-grow-1" style="min-width:220px;">
                    <i class="fas fa-file-signature"></i>
                    <strong>Contrato de matrícula — {{ $contrato->aluno->pessoa->nome ?? 'Aluno' }}</strong>
                    <div>
                        <span class="badge badge-{{ $contrato->status_cor }}">{{ $contrato->status_label }}</span>
                        <span class="badge badge-light border">{{ $contrato->matricula->turma->nome ?? '' }}</span>
                        <span class="badge badge-light border">#{{ $contrato->id }}</span>
                    </div>
                </div>
                <div class="text-nowrap">
                    @if($contrato->status === 'pendente')
                        <a href="{{ route('portal.contratos.assinar', $contrato->id) }}" class="btn btn-sm btn-primary">
                            <i class="fas fa-pen-fancy"></i> Ler e assinar
                        </a>
                    @endif
                    @if($contrato->status === 'assinado')
                        <small class="text-muted d-block">Assinado por {{ $contrato->assinante_nome }} em {{ $contrato->assinado_em?->format('d/m/Y H:i') }}</small>
                    @endif
                    <a href="{{ route('portal.contratos.pdf', $contrato->id) }}" target="_blank" class="btn btn-sm btn-outline-danger mt-1">
                        <i class="fas fa-file-pdf"></i> PDF
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="fas fa-file-signature fa-2x mb-2 d-block"></i>
                Nenhum contrato disponível para assinatura no momento.
            </div>
        </div>
    @endforelse
@stop
