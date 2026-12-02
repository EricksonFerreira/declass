@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Acordo de {{ $aluno->pessoa->nome ?? 'aluno' }} — agrupe dívidas em um novo parcelamento" />
@stop

@section('content')
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('renegociacao.store') }}">
    @csrf
    <input type="hidden" name="aluno_id" value="{{ $aluno->id }}">

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold mb-0">Mensalidades em aberto</h3>
                    <small class="text-muted">Vencidas já vêm marcadas</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                        <table class="table table-sm table-striped mb-0">
                            <thead class="thead-light" style="position: sticky; top: 0;">
                                <tr>
                                    <th style="width: 40px;">
                                        <div class="form-check mb-0">
                                            <input type="checkbox" class="form-check-input" id="marcar-todas" title="Marcar/desmarcar todas">
                                        </div>
                                    </th>
                                    <th>Competência</th>
                                    <th>Vencimento</th>
                                    <th class="text-right">Valor</th>
                                    <th>Situação</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($abertas as $m)
                                    <tr>
                                        <td>
                                            <div class="form-check mb-0">
                                                <input type="checkbox" class="form-check-input chk-origem" name="mensalidade_ids[]"
                                                       value="{{ $m->id }}" id="chk-{{ $m->id }}"
                                                       data-valor="{{ $m->valor }}"
                                                       {{ $m->situacao === 'vencida' ? 'checked' : '' }}>
                                            </div>
                                        </td>
                                        <td><label class="mb-0 font-weight-normal" for="chk-{{ $m->id }}">{{ \Carbon\Carbon::createFromFormat('Y-m', $m->competencia)->format('m/Y') }}</label></td>
                                        <td>{{ $m->vencimento->format('d/m/Y') }}</td>
                                        <td class="text-right">R$ {{ number_format($m->valor, 2, ',', '.') }}</td>
                                        <td>
                                            @if($m->situacao === 'vencida')
                                                <span class="badge badge-danger">Vencida</span>
                                            @else
                                                <span class="badge badge-warning">Pendente</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title font-weight-bold">Condições do acordo</h3></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Desconto (R$)</label>
                                <input type="number" step="0.01" min="0" name="desconto" id="desconto" class="form-control" value="{{ old('desconto', '0.00') }}">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Acréscimo (R$)</label>
                                <input type="number" step="0.01" min="0" name="acrescimo" id="acrescimo" class="form-control" value="{{ old('acrescimo', '0.00') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Parcelas</label>
                                <input type="number" min="1" max="36" name="parcelas" id="parcelas" class="form-control" value="{{ old('parcelas', 1) }}" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>1º vencimento</label>
                                <input type="date" name="primeiro_vencimento" class="form-control" value="{{ old('primeiro_vencimento', now()->addMonth()->format('Y-m-d')) }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Observação <small class="text-muted">(interna)</small></label>
                        <textarea name="observacao" class="form-control" rows="2" maxlength="2000">{{ old('observacao') }}</textarea>
                    </div>

                    <div class="border rounded p-3 bg-light">
                        <div class="d-flex justify-content-between small"><span>Total selecionado:</span><strong id="resumo-original">R$ 0,00</strong></div>
                        <div class="d-flex justify-content-between small"><span>Com desconto/acréscimo:</span><strong id="resumo-total">R$ 0,00</strong></div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between"><span>Valor da parcela:</span><strong class="text-primary" id="resumo-parcela">R$ 0,00</strong></div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-handshake mr-1"></i> Confirmar acordo</button>
                    <small class="text-muted d-block mt-2">As mensalidades originais serão canceladas (inclusive no gateway de cobrança) e substituídas pelas novas parcelas.</small>
                </div>
            </div>
        </div>
    </div>
</form>

@push('js')
<script>
(function () {
    function brl(v) {
        return 'R$ ' + v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function recalcular() {
        var total = 0;
        document.querySelectorAll('.chk-origem:checked').forEach(function (chk) {
            total += parseFloat(chk.getAttribute('data-valor')) || 0;
        });

        var desconto = parseFloat(document.getElementById('desconto').value) || 0;
        var acrescimo = parseFloat(document.getElementById('acrescimo').value) || 0;
        var parcelas = Math.max(1, parseInt(document.getElementById('parcelas').value) || 1);

        var totalAcordo = Math.max(0, total - desconto + acrescimo);

        document.getElementById('resumo-original').textContent = brl(total);
        document.getElementById('resumo-total').textContent = brl(totalAcordo);
        document.getElementById('resumo-parcela').textContent = brl(totalAcordo / parcelas) + ' × ' + parcelas;
    }

    document.getElementById('marcar-todas').addEventListener('change', function () {
        var marcar = this.checked;
        document.querySelectorAll('.chk-origem').forEach(function (chk) { chk.checked = marcar; });
        recalcular();
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('chk-origem')) recalcular();
    });
    document.addEventListener('input', function (e) {
        if (['desconto', 'acrescimo', 'parcelas'].indexOf(e.target.id) !== -1) recalcular();
    });

    recalcular();
})();
</script>
@endpush
@stop
