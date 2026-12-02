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

    @if($caixaAberto)
        <div class="card card-outline card-success">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-cash-register mr-1"></i> Caixa aberto — {{ $caixaAberto->data_abertura->format('d/m/Y H:i') }}
                </h3>
                <div>
                    <span class="badge badge-success" style="font-size: 1rem">Saldo: {{ $caixaAberto->saldo_calculado_formatado }}</span>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-7">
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
                                        <td><span class="badge badge-{{ $mov->tipo === 'entrada' ? 'success' : 'danger' }}">{{ $mov->tipo_label }}</span></td>
                                        <td class="text-right">{{ $mov->valor_formatado }}</td>
                                        <td class="text-right">
                                            <form method="POST" action="{{ route('caixa.movimentacao.destroy', $mov) }}" onsubmit="return confirm('Remover esta movimentação?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="col-lg-5">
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
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-cash-register mr-1"></i> Abrir caixa</h3></div>
            <form method="POST" action="{{ route('caixa.abrir') }}">
                @csrf
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Saldo inicial (R$)</label>
                            <input type="number" step="0.01" min="0" name="saldo_inicial" class="form-control" required value="0">
                        </div>
                        <div class="col-md-8 form-group">
                            <label>Observações</label>
                            <input type="text" name="observacoes" class="form-control" maxlength="2000">
                        </div>
                    </div>
                </div>
                <div class="card-footer"><button class="btn btn-primary"><i class="fas fa-lock-open mr-1"></i> Abrir caixa</button></div>
            </form>
        </div>
    @endif

    <div class="card">
        <div class="card-header"><h3 class="card-title font-weight-bold">Caixas fechados</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table table-sm table-striped mb-0">
                <thead><tr><th>Abertura</th><th>Fechamento</th><th>Operador</th><th class="text-right">Saldo calculado</th><th class="text-right">Informado</th><th class="text-right">Diferença</th></tr></thead>
                <tbody>
                    @forelse($fechados as $fechado)
                        <tr>
                            <td>{{ $fechado->data_abertura->format('d/m/Y H:i') }}</td>
                            <td>{{ $fechado->data_fechamento?->format('d/m/Y H:i') }}</td>
                            <td>{{ $fechado->usuarioAbertura->name ?? '—' }}</td>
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
                        <tr><td colspan="6" class="text-center text-muted py-3">Nenhum caixa fechado ainda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($fechados->hasPages())
            <div class="card-footer">{{ $fechados->links() }}</div>
        @endif
    </div>
@stop
