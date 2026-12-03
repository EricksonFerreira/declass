@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Pedidos de desconto/bolsa feitos pelos responsáveis no portal" />
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
            <div class="flex-grow-1">
                <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
            </div>
            @include('partials.ux-view-toggle', ['viewKey' => 'bolsa_solicitacao_index_view'])
        </div>

        <div class="card-body p-0 ux-index-body" data-view="cards">
            <div class="ux-cards">
                @forelse($solicitacoes as $sol)
                    <article class="ux-card">
                        <div class="ux-card__accent"></div>
                        <div class="ux-card__head">
                            <div class="ux-card__avatar"><i class="fas fa-percentage"></i></div>
                            <div class="ux-card__head-info">
                                <div class="ux-card__id">{{ $sol->created_at?->format('d/m/Y') }}</div>
                                <div class="ux-card__title">{{ $sol->aluno->pessoa->nome ?? '—' }}</div>
                                <div class="ux-card__sub">Responsável: {{ $sol->responsavel->pessoa->nome ?? '—' }}</div>
                            </div>
                            <div class="ux-card__badges">
                                <span class="ux-card__badge ux-card__badge--{{ ['pendente' => 'amber', 'aprovada' => 'green', 'negada' => 'red'][$sol->status] ?? 'gray' }}">{{ $sol->status_label }}</span>
                            </div>
                        </div>
                        <div class="ux-card__meta">
                            <div class="ux-card__meta-row">
                                <span class="ux-card__meta-label">Pedido</span>
                                <span class="ux-card__meta-value">{{ $sol->tipo_label }} — <strong>{{ $sol->valor_pedido_label }}</strong></span>
                            </div>
                            <div class="ux-card__meta-row">
                                <span class="ux-card__meta-label">Motivo</span>
                                <span class="ux-card__meta-value">{{ \Illuminate\Support\Str::limit($sol->motivo, 90) }}</span>
                            </div>
                            @if($sol->status !== 'pendente')
                                <div class="ux-card__meta-row">
                                    <span class="ux-card__meta-label">Análise</span>
                                    <span class="ux-card__meta-value">
                                        {{ $sol->status_label }} em {{ $sol->respondida_em?->format('d/m/Y') }}
                                        @if($sol->percentual_aplicado) — {{ number_format($sol->percentual_aplicado, 1, ',', '.') }}%@endif
                                        @if($sol->valor_aplicado) — R$ {{ number_format($sol->valor_aplicado, 2, ',', '.') }}@endif
                                    </span>
                                </div>
                            @endif
                        </div>
                        @if($sol->status === 'pendente')
                            <div class="ux-card__foot">
                                @can('bolsa_solicitacao.update')
                                    <button type="button" class="btn btn-xs btn-success" data-toggle="modal" data-target="#modalAnalise{{ $sol->id }}"><i class="fa fa-gavel mr-1"></i> Analisar</button>
                                @endcan
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                        <i class="fas fa-percentage fa-2x mb-2 d-block"></i>
                        Nenhum pedido de bolsa encontrado.
                    </div>
                @endforelse
            </div>

            <div class="ux-table table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr><th>Aluno</th><th>Responsável</th><th>Pedido</th><th>Motivo</th><th>Data</th><th>Situação</th><th class="text-right">Análise</th></tr>
                    </thead>
                    <tbody>
                        @forelse($solicitacoes as $sol)
                            <tr>
                                <td class="font-weight-bold">{{ $sol->aluno->pessoa->nome ?? '—' }}</td>
                                <td>{{ $sol->responsavel->pessoa->nome ?? '—' }}</td>
                                <td>{{ $sol->tipo_label }}<br><strong>{{ $sol->valor_pedido_label }}</strong></td>
                                <td><small>{{ \Illuminate\Support\Str::limit($sol->motivo, 120) }}</small></td>
                                <td>{{ $sol->created_at?->format('d/m/Y') }}</td>
                                <td><span class="badge badge-{{ $sol->status_cor }}">{{ $sol->status_label }}</span></td>
                                <td class="text-right">
                                    @if($sol->status === 'pendente')
                                        @can('bolsa_solicitacao.update')
                                            <button type="button" class="btn btn-xs btn-success" data-toggle="modal" data-target="#modalAnalise{{ $sol->id }}"><i class="fa fa-gavel"></i> Analisar</button>
                                        @endcan
                                    @else
                                        <small class="text-muted">
                                            {{ $sol->status_label }} em {{ $sol->respondida_em?->format('d/m/Y') }}
                                            @if($sol->percentual_aplicado) — {{ number_format($sol->percentual_aplicado, 1, ',', '.') }}% @endif
                                            @if($sol->valor_aplicado) — R$ {{ number_format($sol->valor_aplicado, 2, ',', '.') }} @endif
                                        </small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Nenhum pedido de bolsa encontrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($solicitacoes->hasPages())
            <div class="card-footer">{{ $solicitacoes->links() }}</div>
        @endif
    </div>

    {{-- Modais de analise (um por pedido pendente) --}}
    @foreach($solicitacoes as $sol)
        @if($sol->status === 'pendente')
            <div class="modal fade" id="modalAnalise{{ $sol->id }}" tabindex="-1">
                <div class="modal-dialog">
                    <form method="POST" action="{{ route('bolsa_solicitacao.update', $sol->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Analisar pedido — {{ $sol->aluno->pessoa->nome ?? '' }}</h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>
                            <div class="modal-body">
                                <p><strong>Pedido:</strong> {{ $sol->tipo_label }} — {{ $sol->valor_pedido_label }}</p>
                                <p><strong>Motivo:</strong><br>{{ $sol->motivo }}</p>
                                <div class="form-group">
                                    <label>Decisão</label>
                                    <select name="decisao" class="form-control decisao" data-alvo="{{ $sol->id }}" required>
                                        <option value="aprovar">Aprovar</option>
                                        <option value="negar">Negar</option>
                                    </select>
                                </div>
                                <div class="form-row" id="campos-aprovacao-{{ $sol->id }}">
                                    <div class="form-group col-6">
                                        <label>Percentual (%)</label>
                                        <input type="number" step="0.01" min="0" max="100" name="percentual" class="form-control" placeholder="Padrão: o do pedido">
                                    </div>
                                    <div class="form-group col-6">
                                        <label>ou Valor (R$)</label>
                                        <input type="number" step="0.01" min="0" name="valor" class="form-control" placeholder="Padrão: o do pedido">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Resposta para a família <small class="text-muted">(obrigatória ao negar)</small></label>
                                    <textarea name="resposta" class="form-control" rows="3"></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" class="btn btn-primary">Confirmar análise</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
@stop

@push('js')
<script>
    document.querySelectorAll('select.decisao').forEach(function (sel) {
        sel.addEventListener('change', function () {
            var campos = document.getElementById('campos-aprovacao-' + this.getAttribute('data-alvo'));
            if (campos) {
                campos.style.display = this.value === 'negar' ? 'none' : '';
            }
        });
    });
</script>
@endpush

@push('css')
    @include('partials.ux-index-styles')
@endpush
