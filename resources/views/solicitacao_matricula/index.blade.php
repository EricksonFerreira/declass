@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Fila de análise de pedidos de matrícula" :create-url="auth()->user()->hasPermissao('solicitacao_matricula.create') ? route('solicitacao_matricula.create') : null" :create-can="'solicitacao_matricula.create'" />
@stop

@push('css')
    @include('partials.ux-index-styles')
    <style>
        .sol-cards.ux-cards { grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); }
        .sol-cards .ux-card__codigo { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 800; letter-spacing: .08em; }
    </style>
@endpush

@section('content')
@php
    $statusCores = ['pendente' => 'warning', 'em_analise' => 'info', 'aprovada' => 'success', 'recusada' => 'danger', 'cancelada' => 'secondary'];
    $statusBadge = ['pendente' => 'ux-card__badge--amber', 'em_analise' => 'ux-card__badge--blue', 'aprovada' => 'ux-card__badge--green', 'recusada' => 'ux-card__badge--red', 'cancelada' => 'ux-card__badge--gray'];
    $iniciais = function (string $nome): string {
        $partes = preg_split('/\s+/', trim($nome)) ?: [];
        return collect($partes)->filter()->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
    };
@endphp
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
        <div class="flex-grow-1">
            <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
        </div>
        <x-per-page-selector :per-pages="$perPages" :selected-per-page="$perPage" />
        @include('partials.ux-view-toggle', ['viewKey' => 'solicitacao_matricula_index_view'])
    </div>

    <div class="card-body p-0 ux-index-body" data-view="cards">
        <div class="ux-cards sol-cards">
            @forelse($solicitacoes as $s)
                <article class="ux-card">
                    <div class="ux-card__accent"></div>
                    <div class="ux-card__head">
                        <div class="ux-card__avatar">{{ $iniciais($s->nome_aluno) }}</div>
                        <div class="ux-card__head-info">
                            <div class="ux-card__id ux-card__codigo">#{{ $s->codigo }}</div>
                            <div class="ux-card__title">{{ $s->nome_aluno }}</div>
                            <div class="ux-card__sub">
                                {{ $s->escola->nome ?? '—' }}
                                @if($s->turma) · {{ $s->turma->nome }}
                                @elseif($s->etapa) · {{ $s->etapa->nome }}@endif
                            </div>
                        </div>
                        <div class="ux-card__badges">
                            <span class="ux-card__badge {{ $statusBadge[$s->status] ?? 'ux-card__badge--gray' }}">{{ $s->status_label }}</span>
                        </div>
                    </div>
                    <div class="ux-card__meta">
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Responsável</span>
                            <span class="ux-card__meta-value">{{ $s->nome_responsavel }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Origem</span>
                            <span class="ux-card__meta-value">{{ $s->origem_label }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Recebida em</span>
                            <span class="ux-card__meta-value">{{ $s->recebida_em }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Nascimento</span>
                            <span class="ux-card__meta-value">{{ $s->nascimento_aluno_br ?? '—' }}</span>
                        </div>
                    </div>
                    <div class="ux-card__foot">
                        <a href="{{ route('solicitacao_matricula.show', $s->id) }}" class="btn btn-xs btn-info" title="Detalhes"><i class="fa fa-eye"></i></a>
                        @if($s->esta_pendente)
                            @can('solicitacao_matricula.aprovar')
                                <button type="button" class="btn btn-xs btn-success sol-btn-aprovar" title="Aprovar e matricular"
                                    data-id="{{ $s->id }}" data-aluno="{{ $s->nome_aluno }}" data-escola="{{ $s->escola_id }}">
                                    <i class="fa fa-check"></i>
                                </button>
                            @endcan
                            @can('solicitacao_matricula.recusar')
                                <button type="button" class="btn btn-xs btn-danger sol-btn-recusar" title="Recusar"
                                    data-id="{{ $s->id }}" data-aluno="{{ $s->nome_aluno }}">
                                    <i class="fa fa-times"></i>
                                </button>
                            @endcan
                            @can('solicitacao_matricula.edit')
                                <a href="{{ route('solicitacao_matricula.edit', $s->id) }}" class="btn btn-xs btn-warning" title="Editar"><i class="fa fa-edit"></i></a>
                            @endcan
                            @can('solicitacao_matricula.destroy')
                                <x-delete-button :action="route('solicitacao_matricula.destroy', $s->id)" titulo="Excluir" mensagem="Excluir a solicitação de &quot;{{ $s->nome_aluno }}&quot;?" />
                            @endcan
                        @endif
                    </div>
                </article>
            @empty
                <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                    <i class="fas fa-user-plus fa-2x mb-2 d-block"></i>
                    Nenhuma solicitação encontrada.
                </div>
            @endforelse
        </div>

        <div class="ux-table table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Código</th>
                        <th>Aluno</th>
                        <th>Escola / Turma</th>
                        <th>Responsável</th>
                        <th>Origem</th>
                        <th>Status</th>
                        <th>Recebida em</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($solicitacoes as $s)
                        <tr>
                            <td class="text-nowrap"><code class="text-dark font-weight-bold">#{{ $s->codigo }}</code></td>
                            <td>
                                <strong>{{ $s->nome_aluno }}</strong>
                                @if($s->data_nascimento_aluno)
                                    <br><small class="text-muted">nasc. {{ $s->nascimento_aluno_br }}</small>
                                @endif
                            </td>
                            <td>
                                {{ $s->escola->nome ?? '—' }}
                                @if($s->turma)
                                    <br><small class="text-muted">{{ $s->turma->nome }}</small>
                                @elseif($s->etapa)
                                    <br><small class="text-muted">{{ $s->etapa->nome }}</small>
                                @endif
                            </td>
                            <td>
                                {{ $s->nome_responsavel }}
                                @if($s->parentesco)
                                    <br><small class="text-muted">{{ $s->parentesco_label }}</small>
                                @endif
                            </td>
                            <td><small>{{ $s->origem_label }}</small></td>
                            <td><span class="badge badge-{{ $statusCores[$s->status] ?? 'secondary' }}">{{ $s->status_label }}</span></td>
                            <td class="text-nowrap"><small>{{ $s->recebida_em }}</small></td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('solicitacao_matricula.show', $s->id) }}" class="btn btn-xs btn-info" title="Detalhes"><i class="fa fa-eye"></i></a>
                                @if($s->esta_pendente)
                                    @can('solicitacao_matricula.aprovar')
                                        <button type="button" class="btn btn-xs btn-success sol-btn-aprovar" title="Aprovar e matricular"
                                            data-id="{{ $s->id }}" data-aluno="{{ $s->nome_aluno }}" data-escola="{{ $s->escola_id }}">
                                            <i class="fa fa-check"></i>
                                        </button>
                                    @endcan
                                    @can('solicitacao_matricula.recusar')
                                        <button type="button" class="btn btn-xs btn-danger sol-btn-recusar" title="Recusar"
                                            data-id="{{ $s->id }}" data-aluno="{{ $s->nome_aluno }}">
                                            <i class="fa fa-times"></i>
                                        </button>
                                    @endcan
                                    @can('solicitacao_matricula.edit')
                                        <a href="{{ route('solicitacao_matricula.edit', $s->id) }}" class="btn btn-xs btn-warning" title="Editar"><i class="fa fa-edit"></i></a>
                                    @endcan
                                    @can('solicitacao_matricula.destroy')
                                        <x-delete-button :action="route('solicitacao_matricula.destroy', $s->id)" titulo="Excluir" mensagem="Excluir a solicitação de &quot;{{ $s->nome_aluno }}&quot;?" />
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-user-plus fa-2x mb-2 d-block"></i>
                                Nenhuma solicitação encontrada.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($solicitacoes->hasPages())
        <div class="card-footer">
            {{ $solicitacoes->links() }}
        </div>
    @endif
</div>

@can('solicitacao_matricula.aprovar')
<div class="modal fade" id="solModalAprovar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius:14px;overflow:hidden;">
            <form method="POST" id="solFormAprovar">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title font-weight-bold"><i class="fa fa-check-circle mr-1"></i> Aprovar e matricular</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Fechar"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-2">
                        A matrícula nasce ativa na turma escolhida, o responsável é vinculado
                        e os usuários de acesso ao portal são gerados.
                    </p>
                    <div class="form-group mb-2">
                        <label class="font-weight-bold small text-uppercase text-secondary">Aluno</label>
                        <div id="solAprovarAluno" class="font-weight-bold"></div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="solAprovarTurma" class="font-weight-bold small text-uppercase text-secondary">Turma <span class="text-danger">*</span></label>
                        <select name="turma_id" id="solAprovarTurma" class="form-control" required></select>
                        <small class="text-muted" id="solAprovarTurmaHint"></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Voltar</button>
                    <button type="submit" class="btn btn-success"><i class="fa fa-check mr-1"></i> Aprovar e matricular</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('solicitacao_matricula.recusar')
<div class="modal fade" id="solModalRecusar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius:14px;overflow:hidden;">
            <form method="POST" id="solFormRecusar">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold"><i class="fa fa-times-circle mr-1"></i> Recusar pré-matrícula</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Fechar"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-2">
                        <label class="font-weight-bold small text-uppercase text-secondary">Aluno</label>
                        <div id="solRecusarAluno" class="font-weight-bold"></div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="solRecusarMotivo" class="font-weight-bold small text-uppercase text-secondary">Motivo da recusa <span class="text-danger">*</span></label>
                        <textarea name="motivo_recusa" id="solRecusarMotivo" class="form-control" rows="3" maxlength="2000" required placeholder="Ex.: Turma lotada, documentos pendentes..."></textarea>
                        <small class="text-muted">O responsável recebe o motivo por e-mail.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Voltar</button>
                    <button type="submit" class="btn btn-danger"><i class="fa fa-times mr-1"></i> Recusar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@stop

@push('js')
<script>
$(function () {
    var TURMAS = @json($turmasJson);
    var urlAprovar = @json(route('solicitacao_matricula.aprovar', '__ID__'));
    var urlRecusar = @json(route('solicitacao_matricula.recusar', '__ID__'));

    $(document).on('click', '.sol-btn-aprovar', function () {
        var id = $(this).data('id');
        var escolaId = String($(this).data('escola'));
        $('#solAprovarAluno').text($(this).data('aluno'));

        var $sel = $('#solAprovarTurma').empty();
        var daEscola = TURMAS.filter(function (t) { return String(t.escola_id) === escolaId; });
        if (daEscola.length === 0) {
            $sel.append($('<option>', { value: '', text: 'Nenhuma turma ativa nesta escola' }));
            $('#solAprovarTurmaHint').text('Cadastre ou ative uma turma para conseguir aprovar.');
        } else {
            $sel.append($('<option>', { value: '', text: 'Selecione...' }));
            daEscola.forEach(function (t) {
                var rotulo = t.nome + (t.ano ? ' · ' + t.ano : '') + (t.etapa ? ' (' + t.etapa + ')' : '');
                $sel.append($('<option>', { value: t.id, text: rotulo }));
            });
            $('#solAprovarTurmaHint').text('Somente turmas ativas da escola da solicitação.');
        }

        $('#solFormAprovar').attr('action', urlAprovar.replace('__ID__', id));
        $('#solModalAprovar').modal('show');
    });

    $(document).on('click', '.sol-btn-recusar', function () {
        var id = $(this).data('id');
        $('#solRecusarAluno').text($(this).data('aluno'));
        $('#solRecusarMotivo').val('');
        $('#solFormRecusar').attr('action', urlRecusar.replace('__ID__', id));
        $('#solModalRecusar').modal('show');
    });
});
</script>
@endpush
