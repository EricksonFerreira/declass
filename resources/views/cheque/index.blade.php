@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>{{ $titulo }}</h1>
        <a href="{{ route('cheque.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> Novo cheque</a>
    </div>
@stop

@section('content')
    <div class="row mb-3">
        @foreach($statusLista as $chave => $rotulo)
            <div class="col-6 col-md-3 mb-2">
                <div class="small-box bg-{{ $chave === 'em_custodia' ? 'info' : ($chave === 'depositado' ? 'warning' : ($chave === 'liquidado' ? 'success' : 'danger')) }}">
                    <div class="inner">
                        <h5 class="mb-0">R$ {{ number_format((float) ($totais[$chave] ?? 0), 2, ',', '.') }}</h5>
                        <p class="mb-0">{{ $rotulo }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header">
            <form method="GET" class="form-inline">
                <select name="status" class="form-control form-control-sm mr-2">
                    <option value="">Todos os status</option>
                    @foreach($statusLista as $chave => $rotulo)
                        <option value="{{ $chave }}" {{ $statusFiltro === $chave ? 'selected' : '' }}>{{ $rotulo }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-outline-primary"><i class="fas fa-filter mr-1"></i> Filtrar</button>
            </form>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-striped mb-0">
                <thead>
                    <tr>
                        <th>Pagador</th>
                        <th>Banco / Nº</th>
                        <th class="text-right">Valor</th>
                        <th>Vencimento</th>
                        <th>Status</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cheques as $cheque)
                        <tr>
                            <td>{{ $cheque->pagador }}</td>
                            <td>{{ $cheque->banco ?? '—' }} {{ $cheque->numero_cheque ? '/ '.$cheque->numero_cheque : '' }}</td>
                            <td class="text-right">{{ $cheque->valor_formatado }}</td>
                            <td>{{ $cheque->data_vencimento->format('d/m/Y') }}</td>
                            <td><span class="badge badge-{{ $cheque->status_cor }}">{{ $cheque->status_label }}</span></td>
                            <td class="text-right">
                                @if($cheque->proximo_status)
                                    <form method="POST" action="{{ route('cheque.transicionar', $cheque) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="acao" value="{{ $cheque->proximo_status }}">
                                        <button class="btn btn-sm btn-outline-primary" title="Avançar para {{ $statusLista[$cheque->proximo_status] }}">
                                            <i class="fas fa-arrow-right mr-1"></i> {{ $statusLista[$cheque->proximo_status] }}
                                        </button>
                                    </form>
                                @endif
                                @if($cheque->status !== 'liquidado' && $cheque->status !== 'devolvido')
                                    <form method="POST" action="{{ route('cheque.transicionar', $cheque) }}" class="d-inline" onsubmit="return confirm('Confirmar devolução do cheque?')">
                                        @csrf
                                        <input type="hidden" name="acao" value="devolvido">
                                        <button class="btn btn-sm btn-outline-danger" title="Devolvido pelo banco"><i class="fas fa-undo"></i></button>
                                    </form>
                                    <form method="POST" action="{{ route('cheque.destroy', $cheque) }}" class="d-inline" onsubmit="return confirm('Excluir este cheque?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-secondary" title="Excluir"><i class="fas fa-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Nenhum cheque registrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($cheques->hasPages())
            <div class="card-footer">{{ $cheques->links() }}</div>
        @endif
    </div>
@stop
