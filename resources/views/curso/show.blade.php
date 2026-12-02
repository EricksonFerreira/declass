@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1>{{ $titulo }}</h1>
        <a href="{{ route('curso.index') }}" class="btn btn-secondary btn-sm">Voltar</a>
    </div>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-list-ol mr-1"></i> Trilha de aulas</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped mb-0">
                        <thead><tr><th style="width:60px">#</th><th>Aula</th><th>Vídeo</th><th class="text-right">Ações</th></tr></thead>
                        <tbody>
                            @forelse($curso->aulas as $aula)
                                <tr>
                                    <td>{{ $aula->ordem }}</td>
                                    <td>{{ $aula->titulo }}@if($aula->duracao_min) <small class="text-muted">({{ $aula->duracao_min }} min)</small>@endif</td>
                                    <td>
                                        @if($aula->embed_url)
                                            <a href="{{ $aula->embed_url }}" target="_blank" class="btn btn-xs btn-outline-danger"><i class="fas fa-play"></i></a>
                                        @else
                                            <small class="text-muted">sem vídeo</small>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <form method="POST" action="{{ route('curso.aulas.destroy', $aula) }}" class="d-inline" onsubmit="return confirm('Remover esta aula?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Nenhuma aula ainda — adicione a primeira abaixo.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('curso.aulas.store', $curso) }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-4 form-group mb-2">
                                <input type="text" name="titulo" class="form-control" required maxlength="150" placeholder="Título da aula *">
                            </div>
                            <div class="col-md-4 form-group mb-2">
                                <input type="url" name="video_url" class="form-control" maxlength="300" placeholder="Link do vídeo (YouTube/Vimeo)">
                            </div>
                            <div class="col-md-2 form-group mb-2">
                                <input type="number" name="duracao_min" class="form-control" min="1" max="600" placeholder="Min">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-primary btn-block"><i class="fas fa-plus mr-1"></i> Aula</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card card-outline card-info">
                <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-users mr-1"></i> Turmas com acesso</h3></div>
                <form method="POST" action="{{ route('curso.turmas.sync', $curso) }}">
                    @csrf
                    <div class="card-body" style="max-height: 320px; overflow-y: auto">
                        @forelse($turmasDisponiveis as $turma)
                            <div class="form-check">
                                <input type="checkbox" name="turmas[]" value="{{ $turma->id }}" class="form-check-input" id="turma{{ $turma->id }}"
                                    {{ $curso->turmas->contains('id', $turma->id) ? 'checked' : '' }}>
                                <label class="form-check-label" for="turma{{ $turma->id }}">
                                    {{ $turma->nome }} <small class="text-muted">({{ $turma->anoLetivo->ano ?? '' }})</small>
                                </label>
                            </div>
                        @empty
                            <p class="text-muted">Nenhuma turma em ano letivo vigente.</p>
                        @endforelse
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-info btn-block"><i class="fas fa-save mr-1"></i> Salvar turmas</button>
                        <small class="text-muted d-block mt-1">Alunos das turmas marcadas veem o curso no portal e o progresso é registrado por aluno.</small>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop
