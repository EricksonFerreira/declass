@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-file-csv mr-1"></i> Arquivo CSV</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('importacao.preview') }}" enctype="multipart/form-data" class="form-inline flex-wrap" style="gap:.75rem">
                @csrf
                <input type="file" name="arquivo" class="form-control-file" required accept=".csv,.txt">
                <button class="btn btn-primary"><i class="fas fa-search mr-1"></i> Analisar arquivo</button>
            </form>
            <small class="text-muted d-block mt-2">
                Colunas na ordem: <code>{{ implode(', ', $colunas) }}</code> — separador <code>;</code> ou <code>,</code>, primeira linha de cabeçalho é ignorada.
                O responsável é deduplicado pelo CPF: irmãos no arquivo compartilham o mesmo responsável, e CPF já cadastrado é reutilizado.
                Aluno com mesmo nome e data de nascimento já cadastrado é pulado.
            </small>
        </div>
    </div>

    @if($linhas !== null)
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title font-weight-bold">
                    Preview — {{ count($linhas) }} linha(s)
                    @if($totalErros > 0)
                        <span class="badge badge-danger ml-2">{{ $totalErros }} com erro</span>
                    @endif
                </h3>
                @if(count($linhas) - $totalErros > 0)
                    <form method="POST" action="{{ route('importacao.confirmar') }}" onsubmit="return confirm('Confirmar a importação das linhas válidas?')">
                        @csrf
                        <button class="btn btn-success"><i class="fas fa-check mr-1"></i> Confirmar importação de {{ count($linhas) - $totalErros }} linha(s) válida(s)</button>
                    </form>
                @endif
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr><th>#</th><th>Aluno</th><th>Nascimento</th><th>Responsável</th><th>CPF</th><th>Contato</th><th>Situação</th></tr>
                    </thead>
                    <tbody>
                        @foreach($linhas as $item)
                            <tr class="{{ $item['erros'] !== [] ? 'table-danger' : '' }}">
                                <td>{{ $item['linha'] }}</td>
                                <td>{{ $item['dados']['nome_aluno'] }}</td>
                                <td>{{ $item['dados']['data_nascimento'] }}</td>
                                <td>{{ $item['dados']['nome_responsavel'] }}</td>
                                <td>{{ $item['dados']['cpf_responsavel'] }}</td>
                                <td><small>{{ $item['dados']['telefone_responsavel'] }} {{ $item['dados']['email_responsavel'] }}</small></td>
                                <td>
                                    @if($item['erros'] === [])
                                        <span class="badge badge-success">válida</span>
                                    @else
                                        <small class="text-danger">{{ implode('; ', $item['erros']) }}</small>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@stop
