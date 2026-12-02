@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Cobranças mensais das matrículas" :create-url="auth()->user()->hasPermissao('mensalidade.create') ? route('mensalidade.create') : null" :create-can="'mensalidade.create'" />
@stop

@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@php $din = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.'); @endphp
@push('css')
    @include('partials.ux-index-styles')
<style>
    @media (max-width: 575.98px) { .mens-stat-val { font-size: 1.05rem !important; } }
</style>
@endpush
<div class="row">
    <div class="col-md-3 col-6 mb-2">
        <div class="card mb-0 border"><div class="card-body py-2 px-3 text-center">
            <div class="h4 mens-stat-val mb-0 text-success">{{ $din($resumo['recebido']) }}</div>
            <small class="text-muted">Recebido</small>
        </div></div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="card mb-0 border"><div class="card-body py-2 px-3 text-center">
            <div class="h4 mens-stat-val mb-0 text-info">{{ $din($resumo['a_receber']) }}</div>
            <small class="text-muted">A receber</small>
        </div></div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="card mb-0 border"><div class="card-body py-2 px-3 text-center">
            <div class="h4 mens-stat-val mb-0 text-danger">{{ $din($resumo['vencido']) }}</div>
            <small class="text-muted">Vencido (R$)</small>
        </div></div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="card mb-0 border"><div class="card-body py-2 px-3 text-center">
            <div class="h4 mens-stat-val mb-0 text-danger">{{ $totalInadimplente }}</div>
            <small class="text-muted">Cobranças vencidas</small>
        </div></div>
    </div>
</div>

@if($alunoSel)
    <div class="alert alert-info d-flex align-items-center" style="gap:.6rem;">
        <i class="fas fa-user-graduate fa-lg"></i>
        <div class="flex-grow-1">
            <strong>Extrato: {{ $alunoSel->pessoa->nome ?? 'Aluno #'.$alunoSel->id }}</strong>
            <div class="small">Mostrando apenas as mensalidades deste aluno.</div>
        </div>
        @can('renegociacao.create')
            <a href="{{ route('renegociacao.create', ['aluno_id' => $alunoSel->id]) }}" class="btn btn-sm btn-warning" title="Agrupar dívidas em um novo parcelamento"><i class="fas fa-handshake"></i> Renegociar</a>
        @endcan
        @can('mensalidade.recibo')
            <a href="{{ route('mensalidade.declaracao_ir', ['alunoId' => $alunoSel->id]) }}" class="btn btn-sm btn-outline-secondary" title="Informe anual de pagamentos para imposto de renda"><i class="fas fa-file-invoice-dollar"></i> Informe IR</a>
        @endcan
        <a href="{{ route('mensalidade.removerFiltro', ['atributo' => 'aluno_id']) }}" class="btn btn-sm btn-outline-info">Ver todos</a>
    </div>
@endif

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
        <div class="flex-grow-1">
            <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
        </div>
        @can('mensalidade.gerar')
            <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalGerarCompetencia">
                <i class="fa fa-calendar-plus mr-1"></i> Gerar competência
            </button>
        @endcan
        <button type="button" class="btn btn-sm btn-outline-primary" id="btnExtratoAluno">
            <i class="fa fa-user-graduate mr-1"></i> Extrato do aluno
        </button>
        <x-per-page-selector :per-pages="$perPages" :selected-per-page="$perPage" />
        @include('partials.ux-view-toggle', ['viewKey' => 'mensalidade_index_view'])
    </div>

    <div class="card-body p-0 ux-index-body" data-view="cards">
                <div class="ux-cards">
            @forelse($mensalidades as $mensalidade)
                @php $situacao = $mensalidade->situacao; @endphp
                <article class="ux-card">
                    <div class="ux-card__accent"></div>
                    <div class="ux-card__head">
                        <div class="ux-card__avatar"><i class="fas fa-money-bill-wave"></i></div>
                        <div class="ux-card__head-info">
                            <div class="ux-card__id">{{ \Carbon\Carbon::createFromFormat('Y-m', $mensalidade->competencia)->format('m/Y') }}</div>
                            <div class="ux-card__title">{{ $mensalidade->matricula->aluno->pessoa->nome ?? '—' }}</div>
                            <div class="ux-card__sub">{{ $mensalidade->matricula->turma->nome ?? '—' }}</div>
                        </div>
                        <div class="ux-card__badges">
                            @php $corUx = ['pendente' => 'amber', 'vencida' => 'red', 'paga' => 'green', 'cancelada' => 'gray'][$situacao] ?? 'gray'; @endphp
                                <span class="ux-card__badge ux-card__badge--{{ $corUx }}">{{ ucfirst($situacao) }}</span>
                                @if($mensalidade->gateway_status)
                                    @php $corUxGw = ['pendente' => 'gray', 'recebida' => 'blue', 'vencida' => 'red', 'cancelada' => 'gray'][$mensalidade->gateway_status] ?? 'gray'; @endphp
                                    <span class="ux-card__badge ux-card__badge--{{ $corUxGw }}" title="Status no gateway ({{ strtoupper($mensalidade->gateway) }}){{ $mensalidade->gateway_synced_at ? ' — '. $mensalidade->gateway_synced_at->format('d/m H:i') : '' }}">
                                        <i class="fas fa-plug"></i> {{ ucfirst($mensalidade->gateway_status) }}
                                    </span>
                                @endif
                        </div>
                    </div>
                    <div class="ux-card__meta">
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Plano</span>
                            <span class="ux-card__meta-value">{{ $mensalidade->planoMensalidade->nome ?? '—' }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Valor</span>
                            <span class="ux-card__meta-value">R$ {{ number_format($mensalidade->valor, 2, ',', '.') }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Vencimento</span>
                            <span class="ux-card__meta-value">{{ $mensalidade->vencimento->format('d/m/Y') }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Pagamento</span>
                            <span class="ux-card__meta-value">@if($mensalidade->status === 'paga')
                                    <small>{{ $mensalidade->data_pagamento?->format('d/m/Y') }} · {{ \App\Models\Mensalidade::FORMAS_PAGAMENTO[$mensalidade->forma_pagamento] ?? $mensalidade->forma_pagamento }}</small>
                                @else
                                    —
                                @endif</span>
                        </div>
                    </div>
                    <div class="ux-card__foot">
                        @if($mensalidade->status === 'pendente')
                                    @can('mensalidade.edit')
                                        <form method="POST" action="{{ route('mensalidade.baixar', $mensalidade->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="forma_pagamento" value="pix">
                                            <button type="submit" class="btn btn-xs btn-success" title="Baixar (receber) — registra Pix"><i class="fa fa-check"></i></button>
                                        </form>
                                        @if(! $mensalidade->gateway_payment_id)
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-xs btn-outline-primary dropdown-toggle" data-toggle="dropdown" title="Gerar cobrança no gateway"><i class="fa fa-barcode"></i></button>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    <form method="POST" action="{{ route('mensalidade.cobranca', $mensalidade->id) }}">
                                                        @csrf
                                                        @foreach($metodosCobranca as $valorMetodo => $rotuloMetodo)
                                                            <button type="submit" name="metodo" value="{{ $valorMetodo }}" class="dropdown-item">{{ $rotuloMetodo }}</button>
                                                        @endforeach
                                                    </form>
                                                </div>
                                            </div>
                                        @else
                                            <form method="POST" action="{{ route('mensalidade.sincronizar', $mensalidade->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-secondary" title="Consultar status no gateway"><i class="fa fa-sync"></i></button>
                                            </form>
                                        @endif
                                    @endcan
                                @endif
                                @if($mensalidade->status === 'paga')
                                    @can('mensalidade.recibo')
                                        <a href="{{ route('mensalidade.recibo', $mensalidade->id) }}" class="btn btn-xs btn-outline-primary" title="Recibo de pagamento"><i class="fa fa-file-invoice"></i></a>
                                    @endcan
                                @endif
                                @if($mensalidade->boleto_url)
                                    <a href="{{ $mensalidade->boleto_url }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="Abrir boleto do gateway"><i class="fa fa-external-link-alt"></i></a>
                                @endif
                                @if($mensalidade->boleto_path)
                                    @can('mensalidade.edit')
                                        <a href="{{ route('mensalidade.boleto', $mensalidade->id) }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="Ver boleto anexado"><i class="fa fa-barcode"></i></a>
                                    @endcan
                                @endif
                                @can('mensalidade.edit')
                                    <a href="{{ route('mensalidade.edit', $mensalidade->id) }}" class="btn btn-xs btn-warning" title="Editar"><i class="fa fa-edit"></i></a>
                                @endcan
                                @can('mensalidade.destroy')
                                    <x-delete-button :action="route('mensalidade.destroy', $mensalidade->id)" titulo="Excluir" mensagem="Excluir a mensalidade de &quot;{{ $mensalidade->matricula->aluno->pessoa->nome ?? 'aluno' }}&quot;?" />
                                @endcan
                    </div>
                </article>
            @empty
                <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                    <i class="fas fa-money-bill-wave fa-2x mb-2 d-block"></i>
                    Nenhuma mensalidade encontrada.
                </div>
            @endforelse
        </div>
        <div class="ux-table table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Aluno</th>
                        <th>Turma</th>
                        <th>Competência</th>
                        <th>Plano</th>
                        <th class="text-right">Valor</th>
                        <th>Vencimento</th>
                        <th>Status</th>
                        <th>Pagamento</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mensalidades as $mensalidade)
                        @php $situacao = $mensalidade->situacao; @endphp
                        <tr>
                            <td class="font-weight-bold">{{ $mensalidade->matricula->aluno->pessoa->nome ?? '—' }}</td>
                            <td>{{ $mensalidade->matricula->turma->nome ?? '—' }}</td>
                            <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $mensalidade->competencia)->format('m/Y') }}</td>
                            <td>{{ $mensalidade->planoMensalidade->nome ?? '—' }}</td>
                            <td class="text-right">R$ {{ number_format($mensalidade->valor, 2, ',', '.') }}</td>
                            <td>{{ $mensalidade->vencimento->format('d/m/Y') }}</td>
                            <td>
                                @php $cor = ['pendente' => 'warning', 'vencida' => 'danger', 'paga' => 'success', 'cancelada' => 'secondary'][$situacao] ?? 'secondary'; @endphp
                                <span class="badge badge-{{ $cor }}">{{ ucfirst($situacao) }}</span>
                                @if($mensalidade->gateway_status)
                                    @php $corGw = ['pendente' => 'secondary', 'recebida' => 'info', 'vencida' => 'danger', 'cancelada' => 'dark'][$mensalidade->gateway_status] ?? 'secondary'; @endphp
                                    <span class="badge badge-{{ $corGw }}" title="Status no gateway ({{ strtoupper($mensalidade->gateway) }}){{ $mensalidade->gateway_synced_at ? ' — '. $mensalidade->gateway_synced_at->format('d/m H:i') : '' }}">
                                        <i class="fas fa-plug"></i> {{ ucfirst($mensalidade->gateway_status) }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($mensalidade->status === 'paga')
                                    <small>{{ $mensalidade->data_pagamento?->format('d/m/Y') }} · {{ \App\Models\Mensalidade::FORMAS_PAGAMENTO[$mensalidade->forma_pagamento] ?? $mensalidade->forma_pagamento }}</small>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-right">
                                @if($mensalidade->status === 'pendente')
                                    @can('mensalidade.edit')
                                        <form method="POST" action="{{ route('mensalidade.baixar', $mensalidade->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="forma_pagamento" value="pix">
                                            <button type="submit" class="btn btn-xs btn-success" title="Baixar (receber) — registra Pix"><i class="fa fa-check"></i></button>
                                        </form>
                                        @if(! $mensalidade->gateway_payment_id)
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-xs btn-outline-primary dropdown-toggle" data-toggle="dropdown" title="Gerar cobrança no gateway"><i class="fa fa-barcode"></i></button>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    <form method="POST" action="{{ route('mensalidade.cobranca', $mensalidade->id) }}">
                                                        @csrf
                                                        @foreach($metodosCobranca as $valorMetodo => $rotuloMetodo)
                                                            <button type="submit" name="metodo" value="{{ $valorMetodo }}" class="dropdown-item">{{ $rotuloMetodo }}</button>
                                                        @endforeach
                                                    </form>
                                                </div>
                                            </div>
                                        @else
                                            <form method="POST" action="{{ route('mensalidade.sincronizar', $mensalidade->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-secondary" title="Consultar status no gateway"><i class="fa fa-sync"></i></button>
                                            </form>
                                        @endif
                                    @endcan
                                @endif
                                @if($mensalidade->status === 'paga')
                                    @can('mensalidade.recibo')
                                        <a href="{{ route('mensalidade.recibo', $mensalidade->id) }}" class="btn btn-xs btn-outline-primary" title="Recibo de pagamento"><i class="fa fa-file-invoice"></i></a>
                                    @endcan
                                @endif
                                @if($mensalidade->boleto_url)
                                    <a href="{{ $mensalidade->boleto_url }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="Abrir boleto do gateway"><i class="fa fa-external-link-alt"></i></a>
                                @endif
                                @if($mensalidade->boleto_path)
                                    @can('mensalidade.edit')
                                        <a href="{{ route('mensalidade.boleto', $mensalidade->id) }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="Ver boleto anexado"><i class="fa fa-barcode"></i></a>
                                    @endcan
                                @endif
                                @can('mensalidade.edit')
                                    <a href="{{ route('mensalidade.edit', $mensalidade->id) }}" class="btn btn-xs btn-warning" title="Editar"><i class="fa fa-edit"></i></a>
                                @endcan
                                @can('mensalidade.destroy')
                                    <x-delete-button :action="route('mensalidade.destroy', $mensalidade->id)" titulo="Excluir" mensagem="Excluir a mensalidade de &quot;{{ $mensalidade->matricula->aluno->pessoa->nome ?? 'aluno' }}&quot;?" />
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="fas fa-hand-holding-usd fa-2x mb-2 d-block"></i>
                                Nenhuma mensalidade encontrada.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($mensalidades->hasPages())
        <div class="card-footer">
            {{ $mensalidades->links() }}
        </div>
    @endif
</div>

@can('mensalidade.gerar')
<div class="modal fade" id="modalGerarCompetencia" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('mensalidade.gerar') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-calendar-plus mr-1"></i> Gerar mensalidades da competência</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Competência</label>
                            <input type="month" name="competencia" class="form-control" value="{{ now()->format('Y-m') }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Vencimento</label>
                            <input type="date" name="vencimento" class="form-control" required>
                        </div>
                    </div>
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-info-circle mr-1"></i>
                        Gera cobranças para matrículas ativas com plano de mensalidade. Competências já existentes são ignoradas.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-check mr-1"></i> Gerar mensalidades</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@include('partials.entity-picker')
@stop

@push('js')
<script>
$(function () {
    if (!window.EntityPicker) return;
    EntityPicker.registrar('aluno', {
        titulo: 'Extrato do aluno',
        dados: @json($alunosPicker ?? []),
        filtros: [],
        onSelect: function (d) {
            // aplica o filtro aluno_id na sessao e recarrega o extrato
            window.location.href = "{{ route('mensalidade.filtro') }}?aluno_id=" + d.id;
        },
    });
    document.getElementById('btnExtratoAluno').addEventListener('click', function () {
        EntityPicker.abrir('aluno');
    });
});
</script>
@endpush
