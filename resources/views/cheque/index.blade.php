@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Custódia, depósito e liquidação de cheques recebidos" :create-url="auth()->user()->hasPermissao('cheque.create') ? route('cheque.create') : null" :create-can="'cheque.create'" />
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

@php
    $statConfig = [
        'em_custodia' => ['variante' => 'azul', 'icone' => 'fas fa-vault'],
        'depositado' => ['variante' => 'ambar', 'icone' => 'fas fa-university'],
        'liquidado' => ['variante' => 'verde', 'icone' => 'fas fa-check-circle'],
        'devolvido' => ['variante' => 'vermelho', 'icone' => 'fas fa-undo'],
    ];
@endphp
<div class="row">
    @foreach($statusLista as $chave => $rotulo)
        <div class="col-md-3 col-6 mb-2">
            <div class="fin-stat fin-stat--{{ $statConfig[$chave]['variante'] ?? 'cinza' }}">
                <span class="fin-stat__icone"><i class="{{ $statConfig[$chave]['icone'] ?? 'fas fa-money-check' }}"></i></span>
                <div>
                    <div class="fin-stat__rotulo">{{ $rotulo }}</div>
                    <div class="fin-stat__valor">R$ {{ number_format((float) ($totais[$chave] ?? 0), 2, ',', '.') }}</div>
                    <div class="fin-stat__sub">{{ $quantidades[$chave] ?? 0 }} cheque(s)</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
        <div class="flex-grow-1">
            <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
        </div>
        @include('partials.ux-view-toggle', ['viewKey' => 'cheque_index_view'])
    </div>

    <div class="card-body p-0 ux-index-body" data-view="cards">
        <div class="ux-cards">
            @forelse($cheques as $cheque)
                @php $corUx = ['em_custodia' => 'blue', 'depositado' => 'amber', 'liquidado' => 'green', 'devolvido' => 'red'][$cheque->status] ?? 'gray'; @endphp
                <article class="ux-card">
                    <div class="ux-card__accent"></div>
                    <div class="ux-card__head">
                        <div class="ux-card__avatar"><i class="fas fa-money-check"></i></div>
                        <div class="ux-card__head-info">
                            <div class="ux-card__id">{{ $cheque->numero_cheque ? 'Nº '.$cheque->numero_cheque : '#'.$cheque->id }}</div>
                            <div class="ux-card__title">{{ $cheque->pagador }}</div>
                            <div class="ux-card__sub">{{ $cheque->banco ?? 'Banco não informado' }}</div>
                        </div>
                        <div class="ux-card__badges">
                            <span class="ux-card__badge ux-card__badge--{{ $corUx }}">{{ $cheque->status_label }}</span>
                        </div>
                    </div>
                    <div class="ux-card__meta">
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Valor</span>
                            <span class="ux-card__meta-value">{{ $cheque->valor_formatado }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Vencimento</span>
                            <span class="ux-card__meta-value">{{ $cheque->data_vencimento->format('d/m/Y') }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Emissão</span>
                            <span class="ux-card__meta-value">{{ $cheque->data_emissao?->format('d/m/Y') ?? '—' }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Conta vinculada</span>
                            <span class="ux-card__meta-value">{{ $cheque->contaReceber->descricao ?? '—' }}</span>
                        </div>
                    </div>
                    <div class="ux-card__foot">
                        @if($cheque->proximo_status)
                            @can('cheque.transicionar')
                                <form method="POST" action="{{ route('cheque.transicionar', $cheque) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="acao" value="{{ $cheque->proximo_status }}">
                                    <button class="btn btn-xs btn-success" title="Avançar para {{ $statusLista[$cheque->proximo_status] }}">
                                        <i class="fas fa-arrow-right"></i> {{ $statusLista[$cheque->proximo_status] }}
                                    </button>
                                </form>
                            @endcan
                        @endif
                        @if($cheque->status !== 'liquidado' && $cheque->status !== 'devolvido')
                            @can('cheque.transicionar')
                                <form method="POST" action="{{ route('cheque.transicionar', $cheque) }}" class="d-inline" onsubmit="return confirm('Confirmar devolução do cheque?')">
                                    @csrf
                                    <input type="hidden" name="acao" value="devolvido">
                                    <button class="btn btn-xs btn-outline-danger" title="Devolvido pelo banco"><i class="fas fa-undo"></i></button>
                                </form>
                            @endcan
                            @can('cheque.destroy')
                                <x-delete-button :action="route('cheque.destroy', $cheque)" titulo="Excluir" mensagem="Excluir o cheque de &quot;{{ $cheque->pagador }}&quot;?" />
                            @endcan
                        @endif
                    </div>
                </article>
            @empty
                <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                    <i class="fas fa-money-check fa-2x mb-2 d-block"></i>
                    Nenhum cheque encontrado.
                </div>
            @endforelse
        </div>

        <div class="ux-table table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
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
                            <td class="font-weight-bold">{{ $cheque->pagador }}</td>
                            <td>{{ $cheque->banco ?? '—' }} {{ $cheque->numero_cheque ? '/ '.$cheque->numero_cheque : '' }}</td>
                            <td class="text-right">{{ $cheque->valor_formatado }}</td>
                            <td>{{ $cheque->data_vencimento->format('d/m/Y') }}</td>
                            <td><span class="badge badge-{{ $cheque->status_cor }}">{{ $cheque->status_label }}</span></td>
                            <td class="text-right">
                                @if($cheque->proximo_status)
                                    @can('cheque.transicionar')
                                        <form method="POST" action="{{ route('cheque.transicionar', $cheque) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="acao" value="{{ $cheque->proximo_status }}">
                                            <button class="btn btn-sm btn-outline-primary" title="Avançar para {{ $statusLista[$cheque->proximo_status] }}">
                                                <i class="fas fa-arrow-right mr-1"></i> {{ $statusLista[$cheque->proximo_status] }}
                                            </button>
                                        </form>
                                    @endcan
                                @endif
                                @if($cheque->status !== 'liquidado' && $cheque->status !== 'devolvido')
                                    @can('cheque.transicionar')
                                        <form method="POST" action="{{ route('cheque.transicionar', $cheque) }}" class="d-inline" onsubmit="return confirm('Confirmar devolução do cheque?')">
                                            @csrf
                                            <input type="hidden" name="acao" value="devolvido">
                                            <button class="btn btn-sm btn-outline-danger" title="Devolvido pelo banco"><i class="fas fa-undo"></i></button>
                                        </form>
                                    @endcan
                                    @can('cheque.destroy')
                                        <x-delete-button :action="route('cheque.destroy', $cheque)" titulo="Excluir" mensagem="Excluir o cheque de &quot;{{ $cheque->pagador }}&quot;?" />
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Nenhum cheque encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($cheques->hasPages())
        <div class="card-footer">{{ $cheques->links() }}</div>
    @endif
</div>
@stop
