@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-file-export mr-1"></i> Gerar arquivo do Censo Escolar</h3></div>
                <div class="card-body">
                    <form method="GET" action="{{ route('educacenso.index') }}" class="row">
                        <div class="col-md-6 form-group">
                            <label>Escola</label>
                            <select name="escola_id" class="form-control" required>
                                <option value="">Selecione…</option>
                                @foreach($escolas as $escola)
                                    <option value="{{ $escola->id }}" {{ $escolaSelecionada && $escolaSelecionada->id === $escola->id ? 'selected' : '' }}>
                                        {{ $escola->nome }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Ano letivo</label>
                            <select name="ano_letivo_id" class="form-control" required>
                                <option value="">Selecione…</option>
                                @foreach($anosLetivos as $ano)
                                    <option value="{{ $ano->id }}" {{ $anoSelecionado === $ano->id ? 'selected' : '' }}>{{ $ano->ano }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 form-group d-flex align-items-end">
                            <button class="btn btn-primary btn-block"><i class="fas fa-search mr-1"></i> Checar</button>
                        </div>
                    </form>

                    @if($escolaSelecionada)
                        <form method="POST" action="{{ route('educacenso.exportar') }}">
                            @csrf
                            <input type="hidden" name="escola_id" value="{{ $escolaSelecionada->id }}">
                            <input type="hidden" name="ano_letivo_id" value="{{ $anoSelecionado }}">
                            <button class="btn btn-success">
                                <i class="fas fa-download mr-1"></i> Baixar arquivo TXT (registros 00/20/60)
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if($faltas !== null)
                <div class="card card-outline {{ count($faltas) ? 'card-warning' : 'card-success' }}">
                    <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-clipboard-check mr-1"></i> Completude dos dados</h3></div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto">
                        @if(count($faltas))
                            <p class="text-muted">Campos obrigatórios do censo ainda não preenchidos — o arquivo sai mesmo assim, mas essas lacunas precisam ser completadas antes do envio ao INEP:</p>
                            <ul class="mb-0">
                                @foreach($faltas as $falta)
                                    <li class="small">{{ $falta }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-success mb-0"><i class="fas fa-check mr-1"></i> Todos os campos obrigatórios estão preenchidos.</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="card card-outline card-info">
                <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-info-circle mr-1"></i> Dados do censo</h3></div>
                <div class="card-body">
                    <p class="small text-muted">Para um arquivo completo, mantenha atualizados:</p>
                    <ul class="small">
                        <li><strong>Escola</strong>: código INEP, dependência administrativa e categoria (cadastro da escola);</li>
                        <li><strong>Alunos</strong>: CPF ou código INEP, nascimento, sexo, raça/cor e nome da mãe (ficha do aluno);</li>
                        <li><strong>Turmas</strong>: turno e capacidade.</li>
                    </ul>
                    <p class="small text-muted mb-0">O TXT gerado usa o layout pipe-delimitado com os registros <strong>00</strong> (escola), <strong>20</strong> (turmas) e <strong>60</strong> (matrículas). Conferir no validador oficial do INEP antes do envio.</p>
                </div>
            </div>
        </div>
    </div>
@stop
