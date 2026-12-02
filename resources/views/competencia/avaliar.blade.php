@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-header">
            <form method="GET" class="form-inline">
                <label class="mr-2">Período:</label>
                <select name="periodo_letivo_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                    @foreach($periodos as $periodo)
                        <option value="{{ $periodo->id }}" {{ $periodoId === (int) $periodo->id ? 'selected' : '' }}>{{ $periodo->nome }}</option>
                    @endforeach
                </select>
                <a href="{{ route('competencia.relatorio', ['aluno' => $aluno, 'periodo_letivo_id' => $periodoId]) }}" class="btn btn-sm btn-outline-danger ml-auto" target="_blank">
                    <i class="fas fa-file-alt mr-1"></i> Relatório descritivo
                </a>
            </form>
        </div>
        <form method="POST" action="{{ route('competencia.avaliar.salvar', $aluno) }}">
            @csrf
            <input type="hidden" name="periodo_letivo_id" value="{{ $periodoId }}">
            <div class="card-body table-responsive p-0">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Competência</th><th style="width: 220px">Nível</th><th>Observação</th></tr></thead>
                    <tbody>
                        @forelse($competencias as $competencia)
                            @php
                                $avaliacao = $avaliacoes->get($competencia->id);
                            @endphp
                            <tr>
                                <td>
                                    <code>{{ $competencia->codigo ?? '—' }}</code> {{ $competencia->descricao }}
                                    @if($competencia->disciplina)
                                        <br><small class="text-muted">{{ $competencia->disciplina->nome }}</small>
                                    @endif
                                </td>
                                <td>
                                    <select name="niveis[{{ $competencia->id }}]" class="form-control form-control-sm">
                                        <option value="">— sem marcação —</option>
                                        @foreach($niveis as $chave => $rotulo)
                                            <option value="{{ $chave }}" {{ ($avaliacao->nivel ?? '') === $chave ? 'selected' : '' }}>{{ $rotulo }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="observacoes[{{ $competencia->id }}]" class="form-control form-control-sm" maxlength="2000"
                                           value="{{ $avaliacao->observacao ?? '' }}" placeholder="Opcional">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-4">Nenhuma competência ativa para a etapa deste aluno — cadastre no menu Competências.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($competencias->isNotEmpty())
                <div class="card-footer">
                    <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Gravar avaliações</button>
                </div>
            @endif
        </form>
    </div>
@stop
