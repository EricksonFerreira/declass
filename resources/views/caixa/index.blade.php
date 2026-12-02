@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Abertura, movimentações e fechamento com conferência" :create-url="! $caixaAberto && auth()->user()->hasPermissao('caixa.abrir') ? route('caixa.create') : null" :create-can="'caixa.abrir'" />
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

@if($caixaAberto)
    <div class="card card-outline card-success">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title font-weight-bold">
                <i class="fas fa-cash-register mr-1"></i> Caixa aberto — {{ $caixaAberto->data_abertura->format('d/m/Y H:i') }}
            </h3>
            <div>
                <span class="ux-card__badge ux-card__badge--green" style="font-size:.95rem;">Saldo: {{ $caixaAberto->saldo_calculado_formatado }}</span>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-lg-7">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped">
                            <thead><tr><th>Descrição</th><th>Tipo</th><th class="text-right">Valor</th><th></th></tr></thead>
                            <tbody>
                                <tr class="table-info">
                                    <td>Saldo inicial</td><td>—</td>
                                    <td class="text-right">R$ {{ number_format((float) $caixaAberto->saldo_inicial, 2, ',', '.') }}</td>
                                    <td></td>
                                </tr>
                                @foreach($caixaAberto->movimentacoes as $mov)
                                    <tr>
                                        <td>{{ $mov->descricao }}</td>
                                        <td><span class="ux-card__badge ux-card__badge--{{ $mov->tipo === 'entrada' ? 'green' : 'red' }}">{{ $mov->tipo_label }}</span></td>
                                        <td class="text-right">{{ $mov->valor_formatado }}</td>
                                        <td class="text-right">
                                            @can('caixa.movimentar')
                                                <form method="POST" action="{{ route('caixa.movimentacao.destroy', $mov) }}" onsubmit="return confirm('Remover esta movimentação?')">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-xs btn-outline-secondary"><i class="fas fa-trash"></i></button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-lg-5">
                    @can('caixa.movimentar')
                        <div class="border rounded p-3 mb-3">
                            <h6 class="font-weight-bold">Nova movimentação</h6>
                            <form method="POST" action="{{ route('caixa.movimentar', $caixaAberto) }}">
                                @csrf
                                <div class="form-group">
                                    <input type="text" name="descricao" class="form-control" required maxlength="200" placeholder="Descrição (ex.: pagamento em dinheiro, sangria)">
                                </div>
                                <div class="d-flex" style="gap:.5rem">
                                    <select name="tipo" class="form-control">
                                        <option value="entrada">Entrada</option>
                                        <option value="saida">Saída</option>
                                    </select>
                                    <input type="number" step="0.01" min="0.01" name="valor" class="form-control" required placeholder="Valor">
                                    <button class="btn btn-primary text-nowrap"><i class="fas fa-plus"></i></button>
                                </div>
                            </form>
                        </div>
                    @endcan
                    @can('caixa.fechar')
                        <div class="border rounded p-3">
                            <h6 class="font-weight-bold">Fechar caixa</h6>
                            <form method="POST" action="{{ route('caixa.fechar', $caixaAberto) }}" onsubmit="return confirm('Confirmar o fechamento do caixa?')">
                                @csrf
                                <div class="form-group">
                                    <label>Saldo físico contado (R$)</label>
                                    <input type="number" step="0.01" min="0" name="saldo_final_informado" class="form-control" required>
                                    <small class="text-muted">Saldo calculado pelo sistema: <strong>{{ $caixaAberto->saldo_calculado_formatado }}</strong>. Diferenças são sinalizadas na conferência.</small>
                                </div>
                                <button class="btn btn-danger"><i class="fas fa-lock mr-1"></i> Fechar caixa</button>
                            </form>
                        </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@else
    <div class="alert alert-info d-flex align-items-center" style="gap:.6rem;">
        <i class="fas fa-cash-register fa-lg"></i>
        <div class="flex-grow-1">
            <strong>Nenhum caixa aberto.</strong>
            <div class="small">Abra o caixa para registrar entradas e saídas em dinheiro ao longo do dia.</div>
        </div>
        @can('caixa.abrir')
            <a href="{{ route('caixa.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-lock-open mr-1"></i> Abrir caixa</a>
        @endcan
    </div>
@endif

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
        <div class="flex-grow-1">
            <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
        </div>
        @include('partials.ux-view-toggle', ['viewKey' => 'caixa_index_view'])
    </div>

    <div class="card-body p-0 ux-index-body" data-view="cards">
        <div class="ux-cards">
            @forelse($fechados as $fechado)
                @php $semDiferenca = $fechado->diferenca === null || abs($fechado->diferenca) < 0.01; @endphp
                <article class="ux-card">
                    <div class="ux-card__accent"></div>
                    <div class="ux-card__head">
                        <div class="ux-card__avatar"><i class="fas fa-cash-register"></i></div>
                        <div class="ux-card__head-info">
                            <div class="ux-card__id">{{ $fechado->data_abertura->format('d/m/Y') }}</div>
                            <div class="ux-card__title">{{ $fechado->usuarioAbertura->name ?? '—' }}</div>
                            <div class="ux-card__sub">Fechado {{ $fechado->data_fechamento?->format('d/m/Y H:i') }}</div>
                        </div>
                        <div class="ux-card__badges">
                            @if($semDiferenca)
                                <span class="ux-card__badge ux-card__badge--green">Confere</span>
                            @else
                                <span class="ux-card__badge ux-card__badge--red">Divergente</span>
                            @endif
                        </div>
                    </div>
                    <div class="ux-card__meta">
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Saldo calculado</span>
                            <span class="ux-card__meta-value">{{ $fechado->saldo_calculado_formatado }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Saldo informado</span>
                            <span class="ux-card__meta-value">R$ {{ number_format((float) $fechado->saldo_final_informado, 2, ',', '.') }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Diferença</span>
                            <span class="ux-card__meta-value text-{{ $semDiferenca ? 'success' : 'danger' }}">
                                {{ $semDiferenca ? '—' : 'R$ '.number_format((float) $fechado->diferenca, 2, ',', '.') }}
                            </span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Observações</span>
                            <span class="ux-card__meta-value">{{ $fechado->observacoes ?? '—' }}</span>
                        </div>
                    </div>
                    <div class="ux-card__foot">
                        <span class="text-muted" style="font-size:.75rem;"><i class="fas fa-lock mr-1"></i> Caixa fechado</span>
                    </div>
                </article>
            @empty
                <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                    <i class="fas fa-cash-register fa-2x mb-2 d-block"></i>
                    Nenhum caixa fechado encontrado.
                </div>
            @endforelse
        </div>

        <div class="ux-table table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Abertura</th>
                        <th>Fechamento</th>
                        <th>Operador</th>
                        <th class="text-right">Saldo calculado</th>
                        <th class="text-right">Informado</th>
                        <th class="text-right">Diferença</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($fechados as $fechado)
                        <tr>
                            <td>{{ $fechado->data_abertura->format('d/m/Y H:i') }}</td>
                            <td>{{ $fechado->data_fechamento?->format('d/m/Y H:i') }}</td>
                            <td class="font-weight-bold">{{ $fechado->usuarioAbertura->name ?? '—' }}</td>
                            <td class="text-right">{{ $fechado->saldo_calculado_formatado }}</td>
                            <td class="text-right">R$ {{ number_format((float) $fechado->saldo_final_informado, 2, ',', '.') }}</td>
                            <td class="text-right">
                                @if($fechado->diferenca !== null && abs($fechado->diferenca) >= 0.01)
                                    <span class="badge badge-danger">R$ {{ number_format($fechado->diferenca, 2, ',', '.') }}</span>
                                @else
                                    <span class="badge badge-success">confere</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">Nenhum caixa fechado encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($fechados->hasPages())
        <div class="card-footer">{{ $fechados->links() }}</div>
    @endif
</div>
@stop
