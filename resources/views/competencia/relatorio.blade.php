@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1>{{ $titulo }}</h1>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm no-print"><i class="fas fa-print mr-1"></i> Imprimir</button>
    </div>
@stop

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" class="form-inline no-print">
                <label class="mr-2">Período:</label>
                <select name="periodo_letivo_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                    <option value="">Todos os períodos</option>
                    @foreach($periodos as $periodo)
                        <option value="{{ $periodo->id }}" {{ $periodoId === (int) $periodo->id ? 'selected' : '' }}>{{ $periodo->nome }}</option>
                    @endforeach
                </select>
            </form>
            <div>
                <strong>{{ $aluno->pessoa->nome }}</strong> — {{ $matricula->turma->nome ?? '' }}
                ({{ $matricula->turma->etapa->nome ?? '' }} · {{ $matricula->turma->anoLetivo->ano ?? '' }})
                <span class="text-muted">· {{ $periodoNome }}</span>
            </div>
        </div>
        <div class="card-body">
            @forelse($avaliacoesPorDisciplina as $disciplina => $avaliacoes)
                <h5 class="font-weight-bold border-bottom pb-1 mt-3">{{ $disciplina ?: 'Competências gerais' }}</h5>
                @foreach($avaliacoes as $avaliacao)
                    <div class="d-flex justify-content-between align-items-start py-2 border-bottom">
                        <div>
                            <code>{{ $avaliacao->competencia->codigo ?? '' }}</code>
                            {{ $avaliacao->competencia->descricao }}
                            @if($avaliacao->observacao)
                                <br><small class="text-muted font-italic">"{{ $avaliacao->observacao }}"</small>
                            @endif
                        </div>
                        <span class="badge badge-{{ $avaliacao->nivel_cor }} ml-3 text-nowrap">{{ $avaliacao->nivel_label }}</span>
                    </div>
                @endforeach
            @empty
                <p class="text-muted py-3 mb-0">Nenhuma competência avaliada neste período — a avaliação é feita na tela de competências do aluno.</p>
            @endforelse
        </div>
        <div class="card-footer text-muted">
            <small>Relatório descritivo individual gerado em {{ now()->format('d/m/Y') }} — níveis conforme desenvolvimento das competências.</small>
        </div>
    </div>
@stop
