@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Importe o extrato do banco e case os lançamentos com as contas a receber">
        @can('conciliacao.importar')
            <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#modalImportarExtrato">
                <i class="fas fa-file-import" style="font-size:10px"></i> Importar extrato
            </button>
        @endcan
    </x-page-title>
@stop

@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@push('css')
    @include('partials.ux-index-styles')
@endpush

<div class="row">
    <div class="col-md-3 col-6 mb-2">
        <div class="fin-stat fin-stat--ambar">
            <span class="fin-stat__icone"><i class="fas fa-hourglass-half"></i></span>
            <div>
                <div class="fin-stat__rotulo">Pendentes</div>
                <div class="fin-stat__valor">{{ $totais['pendente'] ?? 0 }}</div>
                <div class="fin-stat__sub">lançamentos na fila</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="fin-stat fin-stat--azul">
            <span class="fin-stat__icone"><i class="fas fa-arrow-down"></i></span>
            <div>
                <div class="fin-stat__rotulo">Créditos a casar</div>
                <div class="fin-stat__valor">R$ {{ number_format((float) $creditoPendente, 2, ',', '.') }}</div>
                <div class="fin-stat__sub">entradas sem destino</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="fin-stat fin-stat--verde">
            <span class="fin-stat__icone"><i class="fas fa-link"></i></span>
            <div>
                <div class="fin-stat__rotulo">Conciliados</div>
                <div class="fin-stat__valor">{{ $totais['conciliado'] ?? 0 }}</div>
                <div class="fin-stat__sub">lançamentos casados</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="fin-stat fin-stat--cinza">
            <span class="fin-stat__icone"><i class="fas fa-eye-slash"></i></span>
            <div>
                <div class="fin-stat__rotulo">Ignorados</div>
                <div class="fin-stat__valor">{{ $totais['ignorado'] ?? 0 }}</div>
                <div class="fin-stat__sub">fora do caixa da escola</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
        <div class="flex-grow-1">
            <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
        </div>
        @include('partials.ux-view-toggle', ['viewKey' => 'conciliacao_index_view'])
    </div>

    <div class="card-body p-0 ux-index-body" data-view="cards">
        <div class="ux-cards">
            @forelse($lancamentos as $lanc)
                @php
                    $corUx = ['pendente' => 'amber', 'conciliado' => 'green', 'ignorado' => 'gray'][$lanc->status] ?? 'gray';
                    $corTipoUx = $lanc->tipo === 'credito' ? 'green' : 'red';
                @endphp
                <article class="ux-card">
                    <div class="ux-card__accent"></div>
                    <div class="ux-card__head">
                        <div class="ux-card__avatar text-{{ $lanc->tipo === 'credito' ? 'success' : 'danger' }}">
                            <i class="fas fa-arrow-{{ $lanc->tipo === 'credito' ? 'up' : 'down' }}"></i>
                        </div>
                        <div class="ux-card__head-info">
                            <div class="ux-card__id">{{ $lanc->data->format('d/m/Y') }}</div>
                            <div class="ux-card__title">{{ $lanc->descricao ?? 'Sem descrição' }}</div>
                            <div class="ux-card__sub">{{ $lanc->importacao->arquivo_nome ?? 'Importação #'.$lanc->importacao_id }}</div>
                        </div>
                        <div class="ux-card__badges">
                            <span class="ux-card__badge ux-card__badge--{{ $corTipoUx }}">{{ $lanc->tipo_label }}</span>
                            <span class="ux-card__badge ux-card__badge--{{ $corUx }}">{{ $lanc->status_label }}</span>
                        </div>
                    </div>
                    <div class="ux-card__meta">
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Valor</span>
                            <span class="ux-card__meta-value text-{{ $lanc->tipo === 'credito' ? 'success' : 'danger' }}">
                                {{ $lanc->tipo === 'credito' ? '+' : '-' }} {{ $lanc->valor_formatado }}
                            </span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Conta a receber</span>
                            <span class="ux-card__meta-value">
                                @if($lanc->contaSugerida)
                                    #{{ $lanc->contaSugerida->id }} — {{ \Illuminate\Support\Str::limit($lanc->contaSugerida->descricao, 28) }}
                                @elseif($lanc->tipo === 'debito')
                                    <small class="text-muted">débito — sem casamento</small>
                                @else
                                    <small class="text-muted">sem conta compatível</small>
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="ux-card__foot">
                        @if($lanc->status === 'pendente')
                            @if($lanc->conta_sugerida_id)
                                @can('conciliacao.conciliar')
                                    <form method="POST" action="{{ route('conciliacao.conciliar', $lanc) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-xs btn-success" title="Baixar a conta sugerida como recebida"><i class="fas fa-link"></i> Conciliar</button>
                                    </form>
                                @endcan
                            @endif
                            @can('conciliacao.ignorar')
                                <form method="POST" action="{{ route('conciliacao.ignorar', $lanc) }}" class="d-inline" onsubmit="return confirm('Ignorar este lançamento?')">
                                    @csrf
                                    <button class="btn btn-xs btn-outline-secondary" title="Ignorar"><i class="fas fa-eye-slash"></i></button>
                                </form>
                            @endcan
                        @endif
                    </div>
                </article>
            @empty
                <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                    <i class="fas fa-university fa-2x mb-2 d-block"></i>
                    Nenhum lançamento encontrado. Importe o extrato do banco para começar.
                </div>
            @endforelse
        </div>

        <div class="ux-table table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Data</th>
                        <th>Descrição</th>
                        <th class="text-right">Valor</th>
                        <th>Sugestão / conta</th>
                        <th>Status</th>
                        <th class="text-right">Ações</th>
                    </tr>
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
                                        @can('conciliacao.conciliar')
                                            <form method="POST" action="{{ route('conciliacao.conciliar', $lanc) }}" class="d-inline">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-success" title="Baixar a conta sugerida como recebida"><i class="fas fa-link mr-1"></i> Conciliar</button>
                                            </form>
                                        @endcan
                                    @endif
                                    @can('conciliacao.ignorar')
                                        <form method="POST" action="{{ route('conciliacao.ignorar', $lanc) }}" class="d-inline" onsubmit="return confirm('Ignorar este lançamento?')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-secondary" title="Ignorar"><i class="fas fa-eye-slash"></i></button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Nenhum lançamento encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($lancamentos->hasPages())
        <div class="card-footer">{{ $lancamentos->links() }}</div>
    @endif
</div>

@can('conciliacao.importar')
    <div class="modal fade" id="modalImportarExtrato" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('conciliacao.importar') }}" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-import mr-1"></i> Importar extrato bancário</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Arquivo do extrato *</label>
                        <input type="file" name="extrato" class="form-control-file" required accept=".ofx,.csv,.txt">
                        <small class="text-muted d-block mt-1">
                            OFX do Internet Banking ou CSV com <code>data;descrição;valor</code> (valor negativo = débito).
                            Lançamentos repetidos são ignorados automaticamente.
                        </small>
                    </div>
                    @if($importacoes->isNotEmpty())
                        <hr>
                        <h6 class="font-weight-bold text-muted" style="font-size:.8rem; text-transform:uppercase; letter-spacing:.04em;">Últimas importações</h6>
                        <table class="table table-sm mb-0">
                            @foreach($importacoes as $imp)
                                <tr>
                                    <td class="border-0 pl-0">
                                        {{ $imp->arquivo_nome }}<br>
                                        <small class="text-muted">{{ strtoupper($imp->formato) }} — {{ $imp->created_at->format('d/m/Y H:i') }}</small>
                                    </td>
                                    <td class="border-0 text-right align-middle">
                                        <span class="badge badge-info">{{ $imp->total_lancamentos }} novo(s)</span>
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-upload mr-1"></i> Importar</button>
                </div>
            </form>
        </div>
    </div>
@endcan
@stop
