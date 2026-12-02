@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Gere o contrato da matrícula — o responsável assina eletronicamente no portal" />
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-file-signature"></i> Gerar contrato</h3></div>
                <form method="POST" action="{{ route('contrato.store') }}">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label>Matrícula ativa</label>
                            <select name="matricula_id" class="form-control" required size="12" style="font-size:.85rem;">
                                @foreach($matriculas as $matricula)
                                    <option value="{{ $matricula->id }}">
                                        {{ $matricula->aluno->pessoa->nome ?? 'Aluno' }} — {{ $matricula->turma->nome ?? 'sem turma' }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">O contrato usa os dados da matrícula, do plano de mensalidade e do responsável legal cadastrado.</small>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Gerar contrato</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-list"></i> Contratos</h3></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr><th>#</th><th>Aluno</th><th>Turma</th><th>Gerado</th><th>Situação</th><th>Assinatura</th><th style="width:150px;">Ações</th></tr>
                            </thead>
                            <tbody>
                                @forelse($contratos as $contrato)
                                    <tr>
                                        <td>{{ $contrato->id }}</td>
                                        <td>{{ $contrato->aluno->pessoa->nome ?? '—' }}</td>
                                        <td>{{ $contrato->matricula->turma->nome ?? '—' }}</td>
                                        <td>{{ $contrato->created_at?->format('d/m/Y') }}</td>
                                        <td><span class="badge badge-{{ $contrato->status_cor }}">{{ $contrato->status_label }}</span></td>
                                        <td>
                                            @if($contrato->status === 'assinado')
                                                <small>
                                                    {{ $contrato->assinante_nome }}<br>
                                                    <span class="text-muted">{{ $contrato->assinado_em?->format('d/m/Y H:i') }}</span>
                                                </small>
                                            @else
                                                <small class="text-muted">—</small>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('contrato.pdf', $contrato->id) }}" target="_blank" class="btn btn-xs btn-danger" title="Baixar PDF"><i class="fas fa-file-pdf"></i></a>
                                            @if($contrato->status === 'pendente')
                                                <form method="POST" action="{{ route('contrato.cancelar', $contrato->id) }}" class="d-inline" onsubmit="return confirm('Cancelar este contrato?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-xs btn-outline-secondary" title="Cancelar"><i class="fas fa-times"></i></button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">Nenhum contrato gerado ainda.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($contratos->hasPages())
                    <div class="card-footer">{{ $contratos->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@stop
