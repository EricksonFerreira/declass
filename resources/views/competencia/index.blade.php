@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card card-outline card-primary collapsed-card">
        <div class="card-header">
            <h3 class="card-title font-weight-bold"><i class="fas fa-plus mr-1"></i> Nova competência</h3>
            <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('competencia.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-2 form-group">
                        <label>Código (ex.: BNCC)</label>
                        <input type="text" name="codigo" class="form-control" maxlength="20" placeholder="EF01MA01">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Descrição *</label>
                        <input type="text" name="descricao" class="form-control" required maxlength="400" placeholder="Habilidade ou competência a desenvolver">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Disciplina</label>
                        <select name="disciplina_id" class="form-control">
                            <option value="">Todas</option>
                            @foreach($disciplinas as $disciplina)
                                <option value="{{ $disciplina->id }}">{{ $disciplina->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Etapa</label>
                        <select name="etapa_id" class="form-control">
                            <option value="">Todas</option>
                            @foreach($etapas as $etapa)
                                <option value="{{ $etapa->id }}">{{ $etapa->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Cadastrar</button>
                <small class="text-muted ml-2">Competências sem etapa valem para todos os alunos; com etapa, só para alunos dela.</small>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-striped mb-0">
                <thead><tr><th>Código</th><th>Descrição</th><th>Disciplina</th><th>Etapa</th><th class="text-right">Ações</th></tr></thead>
                <tbody>
                    @forelse($competencias as $competencia)
                        <tr>
                            <td><code>{{ $competencia->codigo ?? '—' }}</code></td>
                            <td>{{ $competencia->descricao }}</td>
                            <td>{{ $competencia->disciplina->nome ?? 'Todas' }}</td>
                            <td>{{ $competencia->etapa->nome ?? 'Todas' }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('competencia.destroy', $competencia) }}" class="d-inline" onsubmit="return confirm('Remover esta competência?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Nenhuma competência cadastrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($competencias->hasPages())
            <div class="card-footer">{{ $competencias->links() }}</div>
        @endif
    </div>

    <div class="alert alert-info">
        <i class="fas fa-info-circle mr-1"></i> A avaliação dos alunos é feita na tela do aluno — acesse o boletim do aluno e clique em <strong>Competências</strong>. Níveis: {{ implode(', ', $niveis) }}.
    </div>
@stop
