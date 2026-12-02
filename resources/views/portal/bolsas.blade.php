@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Peça desconto ou bolsa e acompanhe a resposta da escola" />
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fa fa-percent"></i> Novo pedido</h3></div>
                <form method="POST" action="{{ route('portal.bolsas.store') }}">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label>Aluno</label>
                            <select name="aluno_id" class="form-control" required>
                                @foreach($alunosOpcoes as $op)
                                    <option value="{{ $op['id'] }}" @selected(old('aluno_id') == $op['id'])>{{ $op['nome'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Tipo de desconto</label>
                            <select name="tipo" class="form-control" id="tipoBolsa" required>
                                @foreach($tipos as $valor => $label)
                                    <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group" id="campoValor">
                            <label>Valor pretendido</label>
                            <input type="number" step="0.01" min="0" name="valor_pedido" class="form-control" value="{{ old('valor_pedido') }}" placeholder="Percentual (ex.: 20) ou valor em R$">
                            <small class="text-muted">Para percentual, informe só o número (ex.: 20 para 20%).</small>
                        </div>
                        <div class="form-group">
                            <label>Motivo do pedido</label>
                            <textarea name="motivo" class="form-control" rows="4" required minlength="10" placeholder="Explique a situação da família — a escola analisa cada pedido individualmente.">{{ old('motivo') }}</textarea>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><i class="fa fa-paper-plane"></i> Enviar pedido</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fa fa-list"></i> Meus pedidos</h3></div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr><th>Aluno</th><th>Pedido</th><th>Data</th><th>Situação</th><th>Resposta da escola</th></tr>
                        </thead>
                        <tbody>
                            @forelse($solicitacoes as $sol)
                                <tr>
                                    <td>{{ $sol->aluno->pessoa->nome ?? '—' }}</td>
                                    <td>{{ $sol->tipo_label }} — {{ $sol->valor_pedido_label }}</td>
                                    <td>{{ $sol->created_at?->format('d/m/Y') }}</td>
                                    <td><span class="badge badge-{{ $sol->status_cor }}">{{ $sol->status_label }}</span></td>
                                    <td>
                                        @if($sol->status === 'aprovada')
                                            Desconto aplicado na matrícula.
                                            @if($sol->percentual_aplicado) ({{ number_format($sol->percentual_aplicado, 1, ',', '.') }}%) @endif
                                            @if($sol->valor_aplicado) (R$ {{ number_format($sol->valor_aplicado, 2, ',', '.') }}) @endif
                                        @endif
                                        {{ $sol->resposta ?? ($sol->status === 'pendente' ? 'Aguardando análise' : '') }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">Nenhum pedido feito ainda.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
<script>
    function alternarCampoValor() {
        document.getElementById('campoValor').style.display =
            document.getElementById('tipoBolsa').value === 'integral' ? 'none' : '';
    }
    document.getElementById('tipoBolsa').addEventListener('change', alternarCampoValor);
    alternarCampoValor();
</script>
@endpush
