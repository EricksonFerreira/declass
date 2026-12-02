@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Mensalidades dos alunos vinculados à sua conta" />
@stop

@section('content')
<x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />

@foreach($alunos as $aluno)
    @php $cobrancas = $mensalidades->get($aluno->id, collect()); @endphp
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold mb-0">{{ $aluno->pessoa->nome ?? $aluno->nome }}</h3>
            @php
                $emAberto = $cobrancas->where('status', 'pendente')->sum('valor');
                $vencidas = $cobrancas->filter(fn ($m) => $m->situacao === 'vencida')->count();
            @endphp
            <div class="d-flex align-items-center" style="gap: .4rem;">
                @if($vencidas > 0)
                    <span class="badge badge-danger">{{ $vencidas }} vencida(s)</span>
                @endif
                <span class="badge badge-warning">R$ {{ number_format($emAberto, 2, ',', '.') }} em aberto</span>
                <div class="btn-group">
                    <button type="button" class="btn btn-xs btn-outline-secondary dropdown-toggle" data-toggle="dropdown" title="Informe de pagamentos para imposto de renda">
                        <i class="fa fa-file-invoice-dollar"></i> Informe IR
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">
                        @foreach($anosIr[$aluno->id] ?? [(int) now()->year - 1] as $anoIr)
                            <a class="dropdown-item" href="{{ route('portal.declaracao_ir', ['alunoId' => $aluno->id, 'ano' => $anoIr]) }}">Ano {{ $anoIr }}</a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive"><table class="table table-sm table-striped mb-0">
                <thead>
                    <tr>
                        <th>Competência</th>
                        <th>Turma</th>
                        <th>Plano</th>
                        <th class="text-right">Valor</th>
                        <th>Vencimento</th>
                        <th>Status</th>
                        <th class="text-right"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cobrancas as $c)
                        @php $situacao = $c->situacao; @endphp
                        <tr>
                            <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $c->competencia)->format('m/Y') }}</td>
                            <td>{{ $c->matricula->turma->nome ?? '—' }}</td>
                            <td>{{ $c->planoMensalidade->nome ?? '—' }}</td>
                            <td class="text-right">R$ {{ number_format($c->valor, 2, ',', '.') }}</td>
                            <td>{{ $c->vencimento->format('d/m/Y') }}</td>
                            <td>
                                @php $cor = ['pendente' => 'warning', 'vencida' => 'danger', 'paga' => 'success', 'cancelada' => 'secondary'][$situacao] ?? 'secondary'; @endphp
                                <span class="badge badge-{{ $cor }}">{{ ucfirst($situacao) }}</span>
                            </td>
                            <td class="text-right">
                                @if($c->status === 'pendente')
                                    @if($c->boleto_url || $c->pix_copia_cola)
                                        <button type="button" class="btn btn-xs btn-success" data-toggle="modal" data-target="#modal-pagar-{{ $c->id }}" title="Pagar agora — boleto, Pix ou cartão">
                                            <i class="fa fa-credit-card"></i> Pagar
                                        </button>
                                    @elseif($c->boleto_path)
                                        <a href="{{ route('portal.mensalidade.boleto', $c->id) }}" class="btn btn-xs btn-primary" title="Baixar boleto para pagamento"><i class="fa fa-barcode"></i> Boleto</a>
                                    @endif
                                @endif
                                @if($c->status === 'paga')
                                    <a href="{{ route('portal.mensalidade.recibo', $c->id) }}" class="btn btn-xs btn-outline-primary" title="Recibo de pagamento"><i class="fa fa-file-invoice"></i></a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">Nenhuma mensalidade registrada.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    @foreach($cobrancas as $c)
        @if($c->status === 'pendente' && ($c->boleto_url || $c->pix_copia_cola))
            <div class="modal fade" id="modal-pagar-{{ $c->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fa fa-credit-card mr-1"></i> Mensalidade {{ \Carbon\Carbon::createFromFormat('Y-m', $c->competencia)->format('m/Y') }} — R$ {{ number_format($c->valor, 2, ',', '.') }}</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
                        </div>
                        <div class="modal-body">
                            @if($c->boleto_url)
                                <a href="{{ $c->boleto_url }}" target="_blank" rel="noopener" class="btn btn-primary btn-block">
                                    <i class="fa fa-external-link-alt mr-1"></i> Abrir página de pagamento
                                </a>
                                <p class="small text-muted text-center mt-2 mb-3">Na página da fatura você escolhe como pagar: <strong>boleto, Pix ou cartão de crédito</strong>.</p>
                            @endif

                            @if($c->pix_qr_base64 || $c->pix_copia_cola)
                                <div class="border rounded p-3 mb-3">
                                    <p class="small font-weight-bold mb-2"><i class="fa fa-qrcode mr-1"></i> Pix</p>
                                    @if($c->pix_qr_base64)
                                        <div class="text-center mb-2">
                                            <img src="data:image/png;base64,{{ $c->pix_qr_base64 }}" alt="QR Code Pix" style="max-width: 180px;" class="img-fluid">
                                        </div>
                                    @endif
                                    @if($c->pix_copia_cola)
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control" readonly id="pix-{{ $c->id }}" value="{{ $c->pix_copia_cola }}">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-secondary btn-copiar" data-alvo="pix-{{ $c->id }}" title="Copiar código Pix"><i class="fa fa-copy"></i> Copiar</button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if($c->linha_digitavel)
                                <div class="border rounded p-3 mb-2">
                                    <p class="small font-weight-bold mb-2"><i class="fa fa-barcode mr-1"></i> Boleto — linha digitável</p>
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control" readonly id="linha-{{ $c->id }}" value="{{ $c->linha_digitavel }}">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary btn-copiar" data-alvo="linha-{{ $c->id }}" title="Copiar linha digitável"><i class="fa fa-copy"></i> Copiar</button>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if($c->boleto_path)
                                <a href="{{ route('portal.mensalidade.boleto', $c->id) }}" class="btn btn-outline-secondary btn-sm btn-block">
                                    <i class="fa fa-barcode mr-1"></i> Baixar boleto em PDF
                                </a>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <span class="small text-muted mr-auto"><i class="fa fa-check-circle mr-1"></i>A baixa é automática após o pagamento.</span>
                            <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Fechar</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach
@endforeach

@push('js')
<script>
(function () {
    function copiar(inputId, botao) {
        var input = document.getElementById(inputId);
        if (! input) return;
        input.select();
        input.setSelectionRange(0, 99999);
        var rotuloOriginal = botao.innerHTML;
        function feedback() {
            botao.innerHTML = '<i class="fa fa-check"></i> Copiado';
            setTimeout(function () { botao.innerHTML = rotuloOriginal; }, 1800);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(input.value).then(feedback, feedback);
        } else {
            document.execCommand('copy');
            feedback();
        }
    }
    document.addEventListener('click', function (e) {
        var botao = e.target.closest('.btn-copiar');
        if (botao) copiar(botao.getAttribute('data-alvo'), botao);
    });
})();
</script>
@endpush
@stop
