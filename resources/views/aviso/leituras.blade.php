@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Confirmações de leitura feitas pelas famílias no portal" />
@stop

@section('content')
    <div class="card">
        <div class="card-header d-flex align-items-center" style="gap:.6rem;">
            <h3 class="card-title mb-0"><i class="fas fa-bullhorn"></i> {{ $aviso->titulo }}</h3>
            <span class="badge badge-secondary">{{ $aviso->escola->nome ?? '' }}</span>
            <span class="badge badge-light border">{{ $aviso->turma ? 'Turma '.$aviso->turma->nome : 'Todos os alunos' }}</span>
            <div class="ml-auto">
                <a href="{{ route('aviso.index') }}" class="btn btn-sm btn-secondary">Voltar</a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr><th style="width:60px;">#</th><th>Usuário</th><th>E-mail</th><th>Leitura confirmada em</th></tr>
                    </thead>
                    <tbody>
                        @forelse($leituras as $leitura)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $leitura->user->name ?? '—' }}</td>
                                <td>{{ $leitura->user->email ?? '—' }}</td>
                                <td><span class="badge badge-success"><i class="fas fa-check-double"></i> {{ $leitura->lido_em?->format('d/m/Y H:i') }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Nenhuma confirmação de leitura até agora.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer text-muted">
            <small><i class="fas fa-info-circle"></i> {{ $leituras->count() }} confirmação(ões). A família confirma a leitura no botão do comunicado, no portal.</small>
        </div>
    </div>
@stop
