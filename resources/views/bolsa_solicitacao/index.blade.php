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
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr><th>Aluno</th><th>Responsável</th><th>Pedido</th><th>Motivo</th><th>Data</th><th>Situação</th><th style="width:200px;">Análise</th></tr>
                    </thead>
                    <tbody>
                        @forelse($solicitacoes as $sol)
                            <tr>
                                <td>{{ $sol->aluno->pessoa->nome ?? '—' }}</td>
                                <td>{{ $sol->responsavel->pessoa->nome ?? '—' }}</td>
                                <td>{{ $sol->tipo_label }}<br><strong>{{ $sol->valor_pedido_label }}</strong></td>
                                <td><small>{{ \Illuminate\Support\Str::limit($sol->motivo, 120) }}</small></td>
                                <td>{{ $sol->created_at?->format('d/m/Y') }}</td>
                                <td><span class="badge badge-{{ $sol->status_cor }}">{{ $sol->status_label }}</span></td>
                                <td>
                                    @if($sol->status === 'pendente')
                                        <button type="button" class="btn btn-xs btn-success" data-toggle="modal" data-target="#modalAnalise{{ $sol->id }}"><i class="fa fa-gavel"></i> Analisar</button>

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
                            <tr><td colspan="7" class="text-center text-muted py-4">Nenhum pedido de bolsa registrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($solicitacoes->hasPages())
            <div class="card-footer">{{ $solicitacoes->links() }}</div>
        @endif
    </div>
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
