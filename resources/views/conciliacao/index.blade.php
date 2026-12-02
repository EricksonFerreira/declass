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

    <div class="row">
        <div class="col-lg-4">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-file-import mr-1"></i> Importar extrato</h3></div>
                <form method="POST" action="{{ route('conciliacao.importar') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <input type="file" name="extrato" class="form-control-file" required accept=".ofx,.csv,.txt">
                            <small class="text-muted">OFX do Internet Banking ou CSV com <code>data;descrição;valor</code> (valor negativo = débito). Lançamentos repetidos são ignorados.</small>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-primary"><i class="fas fa-upload mr-1"></i> Importar</button>
                    </div>
                </form>
            </div>

            @if($importacoes->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h3 class="card-title font-weight-bold">Últimas importações</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            @foreach($importacoes as $imp)
                                <tr>
                                    <td>{{ $imp->arquivo_nome }}<br><small class="text-muted">{{ strtoupper($imp->formato) }} — {{ $imp->created_at->format('d/m/Y H:i') }}</small></td>
                                    <td class="text-right align-middle"><span class="badge badge-info">{{ $imp->total_lancamentos }} novo(s)</span></td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">Lançamentos do extrato</h3>
                    @if($totalPendentes > 0)
                        <span class="badge badge-warning ml-2">{{ $totalPendentes }} pendente(s)</span>
                    @endif
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr><th>Data</th><th>Descrição</th><th class="text-right">Valor</th><th>Sugestão / conta</th><th>Status</th><th class="text-right">Ações</th></tr>
                        </thead>
                        <tbody>
                            @forelse($lancamentos as $lanc)
                                <tr>
                                    <td>{{ $lanc->data->format('d/m/Y') }}</td>
                                    <td><small>{{ $lanc->descricao ?? '—' }}</small></td>
                                    <td class="text-right text-{{ $lanc->tipo === 'credito' ? 'success' : 'danger' }}">
                                        {{ $lanc->tipo === 'credito' ? '+' : '-' }} {{ $lanc->valor_formatado }}
                                    </td>
                                    <td>
                                        @if($lanc->contaSugerida)
                                            <small>#{{ $lanc->contaSugerida->id }} — {{ $lanc->contaSugerida->descricao }}</small>
                                        @elseif($lanc->tipo === 'debito')
                                            <small class="text-muted">débito — sem casamento automático</small>
                                        @else
                                            <small class="text-muted">sem conta compatível</small>
                                        @endif
                                    </td>
                                    <td><span class="badge badge-{{ $lanc->status_cor }}">{{ $lanc->status_label }}</span></td>
                                    <td class="text-right text-nowrap">
                                        @if($lanc->status === 'pendente')
                                            @if($lanc->conta_sugerida_id)
                                                <form method="POST" action="{{ route('conciliacao.conciliar', $lanc) }}" class="d-inline">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-success" title="Baixar a conta sugerida como recebida"><i class="fas fa-link mr-1"></i> Conciliar</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('conciliacao.ignorar', $lanc) }}" class="d-inline" onsubmit="return confirm('Ignorar este lançamento?')">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-secondary" title="Ignorar"><i class="fas fa-eye-slash"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Nenhum lançamento importado ainda.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($lancamentos->hasPages())
                    <div class="card-footer">{{ $lancamentos->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@stop
