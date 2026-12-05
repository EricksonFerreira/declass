@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
@stop

@push('css')
<link href="{{ asset('css/select2.min.css') }}" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css" rel="stylesheet" />
<style>
    /* Cards de secao (padrao uf-*) */
    .uf-card { background: #fff; border: 1px solid #e8edf5; border-radius: 16px; box-shadow: 0 1px 3px rgba(15,23,42,.05); margin-bottom: 1rem; overflow: hidden; }
    .uf-head { display: flex; align-items: center; gap: .6rem; padding: .85rem 1.15rem; border-bottom: 1px solid #f1f5f9; background: #fbfcfe; }
    .uf-head i.hd-ico { width: 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: .78rem; flex-shrink: 0; }
    .uf-head .uf-t { font-size: .86rem; font-weight: 800; color: #0f172a; }
    .uf-head .uf-s { font-size: .72rem; color: #94a3b8; }
    .uf-ic--blue { background: #eff6ff; color: #3b82f6 !important; }
    .uf-ic--green { background: #f0fdf4; color: #22c55e !important; }
    .uf-ic--violet { background: #f5f3ff; color: #8b5cf6 !important; }
    .uf-ic--amber { background: #fffbeb; color: #f59e0b !important; }
    .uf-ic--red { background: #fef2f2; color: #ef4444 !important; }
    .uf-body { padding: 1.1rem 1.15rem; }

    /* Perfil */
    .sm-perfil { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; }
    .sm-avatar { width:64px; height:64px; border-radius:18px; display:flex; align-items:center; justify-content:center; font-size:1.35rem; font-weight:700; color:#fff; background:linear-gradient(135deg,#2563eb,#7c3aed); flex-shrink:0; box-shadow:0 4px 12px rgba(79,70,229,.25); }
    .sm-nome { font-size:1.15rem; font-weight:800; color:#0f172a; margin-bottom:2px; }
    .sm-meta { font-size:.78rem; color:#64748b; }
    .sm-acoes { margin-left:auto; display:flex; gap:.35rem; flex-wrap:wrap; }
    .sm-status-lg { font-size:.82rem; font-weight:800; padding:.4rem .85rem; border-radius:999px; letter-spacing:.02em; }

    /* Blocos de informacao */
    .sm-sec { font-size:.76rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:#64748b; margin:1.1rem 0 .5rem; }
    .sm-sec:first-child { margin-top:0; }
    .sm-info { display:grid; grid-template-columns:1fr; gap:.4rem; }
    .sm-item { display:flex; gap:.55rem; align-items:flex-start; padding:.5rem .7rem; border:1.5px solid #eef2f7; border-radius:10px; background:#fbfcfe; transition:border-color .13s; }
    .sm-item:hover { border-color:#dbe4f0; }
    .sm-item > i { color:#3b82f6; width:14px; margin-top:3px; text-align:center; }
    .sm-item label { display:block; font-size:.62rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:#94a3b8; margin:0; }
    .sm-item span { font-size:.82rem; color:#1e293b; font-weight:600; }

    /* Formularios de decisao */
    .uf-body .form-control { border-radius: 10px; border: 1.5px solid #e2e8f0; font-size: .85rem; }
    .uf-body .form-control:focus { border-color: #93c5fd; box-shadow: 0 0 0 .15rem rgba(59,130,246,.12); }
    .uf-body label { font-size: .78rem; font-weight: 700; color: #475569; }
    .sm-divider-or { display:flex; align-items:center; gap:.6rem; color:#94a3b8; font-size:.7rem; text-transform:uppercase; letter-spacing:.06em; margin:.9rem 0; font-weight:700; }
    .sm-divider-or::before, .sm-divider-or::after { content:''; flex:1; border-top:1px solid #eef2f7; }
    .sm-cta .btn { border-radius:999px; font-weight:700; }
    .sm-warn { display:flex; align-items:flex-start; gap:.45rem; background:#fffbeb; border:1.5px solid #fde68a; border-radius:10px; padding:.55rem .8rem; font-size:.74rem; color:#92400e; margin-top:.55rem; }
    .sm-warn i { color:#f59e0b; margin-top:.1rem; }
    .select2-container--bootstrap4 .select2-selection { border-radius:10px !important; border:1.5px solid #e2e8f0 !important; min-height:38px; }
</style>
@endpush

@section('content')
@php
    $statusCores = ['pendente' => 'warning', 'em_analise' => 'info', 'aprovada' => 'success', 'recusada' => 'danger', 'cancelada' => 'secondary'];
    $statusIcones = ['pendente' => 'fa-clock', 'em_analise' => 'fa-search', 'aprovada' => 'fa-check-circle', 'recusada' => 'fa-times-circle', 'cancelada' => 'fa-ban'];
    $statusCor = $statusCores[$solicitacao->status] ?? 'secondary';
    $iniciais = collect(explode(' ', trim($solicitacao->nome_aluno ?? '?')))->filter()->map(fn ($s) => mb_strtoupper(mb_substr($s, 0, 1)))->take(2)->implode('');
    $info = function (string $icon, string $label, $valor) {
        return '<div class="sm-item"><i class="fa '.$icon.'"></i><div><label>'.$label.'</label><span>'.$valor.'</span></div></div>';
    };
@endphp

{{-- Perfil --}}
<div class="uf-card">
    <div class="uf-body py-3 sm-perfil">
        <div class="sm-avatar">{{ $iniciais }}</div>
        <div>
            <div class="sm-nome">{{ $solicitacao->nome_aluno }}</div>
            <div class="sm-meta">
                <code class="text-dark font-weight-bold">#{{ $solicitacao->codigo }}</code>
                · {{ $solicitacao->escola->nome ?? '—' }}
                <span class="badge badge-{{ $statusCor }} sm-status-lg ml-2"><i class="fa {{ $statusIcones[$solicitacao->status] ?? 'fa-circle' }}"></i> {{ $solicitacao->status_label }}</span>
            </div>
        </div>
        <div class="sm-acoes">
            <a href="{{ route('solicitacao_matricula.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fa fa-arrow-left"></i> Voltar</a>
            @if($solicitacao->esta_pendente)
                @can('solicitacao_matricula.edit')
                    <a href="{{ route('solicitacao_matricula.edit', $solicitacao->id) }}" class="btn btn-outline-warning btn-sm"><i class="fa fa-edit"></i> Editar</a>
                @endcan
            @endif
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-7">
        <div class="uf-card">
            <div class="uf-head">
                <i class="hd-ico fa fa-file-signature uf-ic--blue"></i>
                <div>
                    <div class="uf-t">Dados da solicitação</div>
                    <div class="uf-s">Aluno, vaga pretendida e responsável</div>
                </div>
            </div>
            <div class="uf-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="sm-sec"><i class="fa fa-child mr-1"></i> Aluno pretendido</div>
                        <div class="sm-info">
                            {!! $info('fa-user', 'Nome', e($solicitacao->nome_aluno)) !!}
                            {!! $info('fa-birthday-cake', 'Nascimento', e($solicitacao->nascimento_aluno_br ?? '—')) !!}
                            {!! $info('fa-venus-mars', 'Sexo', e(ucfirst($solicitacao->sexo_aluno ?? '—'))) !!}
                        </div>
                        <div class="sm-sec"><i class="fa fa-graduation-cap mr-1"></i> Vaga pretendida</div>
                        <div class="sm-info">
                            {!! $info('fa-school', 'Escola', e($solicitacao->escola->nome ?? '—')) !!}
                            {!! $info('fa-calendar-alt', 'Ano letivo', e($solicitacao->anoLetivo->ano ?? '—')) !!}
                            {!! $info('fa-layer-group', 'Etapa', e($solicitacao->etapa->nome ?? '—')) !!}
                            {!! $info('fa-users', 'Turma de preferência', e($solicitacao->turma->nome ?? '—').($solicitacao->turma && $solicitacao->turma->finalizada ? ' <span class="badge badge-danger ml-1">inativa</span>' : '')) !!}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="sm-sec"><i class="fa fa-user-friends mr-1"></i> Responsável</div>
                        <div class="sm-info">
                            {!! $info('fa-user', 'Nome', e($solicitacao->nome_responsavel)) !!}
                            {!! $info('fa-link', 'Parentesco', e($parentescoLabel ?? '—')) !!}
                            {!! $info('fa-phone', 'Telefone', e($solicitacao->telefone_responsavel ?? '—')) !!}
                            {!! $info('fa-envelope', 'E-mail', e($solicitacao->email_responsavel ?? '—')) !!}
                        </div>
                        <div class="sm-sec"><i class="fa fa-inbox mr-1"></i> Registro</div>
                        <div class="sm-info">
                            {!! $info('fa-door-open', 'Origem', e($origemLabel)) !!}
                            {!! $info('fa-clock', 'Recebida em', e($solicitacao->recebida_em)) !!}
                        </div>
                    </div>
                </div>
                @if($solicitacao->observacoes)
                    <div class="sm-sec mt-3"><i class="fa fa-sticky-note mr-1"></i> Observações do responsável</div>
                    <div class="sm-item"><i class="fa fa-comment-dots"></i><div><span>{{ $solicitacao->observacoes }}</span></div></div>
                @endif
            </div>
        </div>

                                @if($solicitacao->matricula)
                            {!! $info('fa-id-card', 'Matrícula', e($solicitacao->matricula->turma->nome ?? '—').' <span class="badge badge-success">'.e(ucfirst($solicitacao->matricula->status)).'</span> <small class="text-muted">· chamada '.e($solicitacao->matricula->numero_chamada).'</small>') !!}
                        @endif
                        {!! $info('fa-user-friends', 'Responsável', e($solicitacao->responsavel->pessoa->nome ?? '—')) !!}
                    </div>
                </div>
            </div>
        @endif

            </div>

    <div class="col-md-5">
@if($solicitacao->status === 'aprovada')
            <div class="uf-card">
                <div class="uf-head">
                    <i class="hd-ico fa fa-check-circle uf-ic--green"></i>
                    <div>
                        <div class="uf-t">Resultado da aprovação</div>
                        <div class="uf-s">Registros gerados a partir desta solicitação</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="sm-info">
                        {!! $info('fa-user-check', 'Analisado por', e(($solicitacao->analista->name ?? '—').' em '.($solicitacao->analisada_em ?? '—'))) !!}
                        @if($solicitacao->aluno)
                            {!! $info('fa-user-graduate', 'Aluno criado', '<a href="'.route('aluno.show', $solicitacao->aluno_id).'">'.e($solicitacao->aluno->nome).'</a> <small class="text-muted">RA '.e($solicitacao->aluno->registro_academico ?? '—').'</small>') !!}
                        @endif
@if($solicitacao->status === 'recusada')
            <div class="uf-card">
                <div class="uf-head">
                    <i class="hd-ico fa fa-times-circle uf-ic--red"></i>
                    <div>
                        <div class="uf-t">Motivo da recusa</div>
                        <div class="uf-s">Por {{ $solicitacao->analista->name ?? '—' }} em {{ $solicitacao->analisada_em }}</div>
                    </div>
                </div>
                <div class="uf-body">
                    <p class="mb-0" style="font-size:.86rem;color:#334155;">{{ $solicitacao->motivo_recusa }}</p>
                </div>
            </div>
        @endif
        @if($solicitacao->esta_pendente)
            @canany(['solicitacao_matricula.aprovar', 'solicitacao_matricula.recusar', 'solicitacao_matricula.cancelar'])
                <div class="uf-card">
                    <div class="uf-head">
                        <i class="hd-ico fa fa-check-circle uf-ic--green"></i>
                        <div>
                            <div class="uf-t">Aprovar solicitação</div>
                            <div class="uf-s">Cria aluno, matrícula e acessos ao portal</div>
                        </div>
                    </div>
                    <div class="uf-body sm-cta">
                        <form method="POST" action="{{ route('solicitacao_matricula.aprovar', $solicitacao->id) }}">
                            @csrf
                            <div class="form-group">
                                <label>
                                    Turma para matrícula <span class="text-danger">*</span>
                                    <span class="badge badge-success ml-1">somente ativas</span>
                                </label>
                                <select name="turma_id" id="turmaAprovacao" class="form-control" required>
                                    <option value=""></option>
                                    @foreach($turmasPorEtapa as $etapaNome => $turmasEtapa)
                                        <optgroup label="{{ $etapaNome }}">
                                            @foreach($turmasEtapa as $t)
                                                <option value="{{ $t->id }}" {{ $solicitacao->turma_id == $t->id ? 'selected' : '' }}>
                                                    {{ $t->nome }}@if($t->anoLetivo) · {{ $t->anoLetivo->ano }} @endif
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <small class="text-muted">A lista exibe só turmas ativas de ano letivo vigente na escola da solicitação. A matrícula nasce ativa com o próximo número de chamada.</small>
                                @if($solicitacao->turma && $solicitacao->turma->finalizada)
                                    <div class="sm-warn">
                                        <i class="fa fa-exclamation-triangle"></i>
                                        <span>A turma de preferência <strong>{{ $solicitacao->turma->nome }}</strong> está inativa ou de ano letivo encerrado — escolha outra turma.</span>
                                    </div>
                                @elseif($semTurmasAtivas)
                                    <div class="sm-warn">
                                        <i class="fa fa-exclamation-triangle"></i>
                                        <span>Nenhuma turma ativa nesta escola no momento.</span>
                                    </div>
                                @endif
                            </div>
                            <button type="submit" class="btn btn-success btn-block" data-swal-confirm="O aluno e a matrícula serão criados na turma escolhida, e os usuários de acesso ao portal serão gerados." data-swal-title="Aprovar e matricular?" data-swal-confirm-text="Sim, aprovar" data-swal-color="#16a34a" data-swal-icon="question">
                                <i class="fa fa-check"></i> Aprovar e matricular
                            </button>
                        </form>
                    </div>
                </div>

                <div class="uf-card">
                    <div class="uf-head">
                        <i class="hd-ico fa fa-times-circle uf-ic--red"></i>
                        <div>
                            <div class="uf-t">Recusar ou cancelar</div>
                            <div class="uf-s">Recusar nega a vaga; cancelar anula sem decisão</div>
                        </div>
                    </div>
                    <div class="uf-body sm-cta">
                        <form method="POST" action="{{ route('solicitacao_matricula.recusar', $solicitacao->id) }}">
                            @csrf
                            <div class="form-group">
                                <label>Motivo da recusa <span class="text-danger">*</span></label>
                                <textarea name="motivo_recusa" class="form-control" rows="2" maxlength="2000" required placeholder="Ex.: Turma lotada, documentos pendentes..."></textarea>
                                <small class="text-muted">A escola nega a vaga e o responsável recebe o motivo por e-mail.</small>
                            </div>
                            <button type="submit" class="btn btn-outline-danger btn-block" data-swal-confirm="A escola nega a vaga e o responsável recebe o motivo por e-mail." data-swal-title="Recusar esta solicitação?" data-swal-confirm-text="Sim, recusar" data-swal-color="#dc2626"><i class="fa fa-times"></i> Recusar</button>
                        </form>

                        <div class="sm-divider-or">ou</div>

                        <form method="POST" action="{{ route('solicitacao_matricula.cancelar', $solicitacao->id) }}" class="text-center">
                            @csrf
                            <button type="submit" class="btn btn-warning btn-sm btn-block" title="Anula o pedido sem decisão — ex.: duplicado ou registrado por engano" data-swal-confirm="Cancelar anula o pedido sem decisão (duplicado, registro por engano). Continuar?" data-swal-title="Cancelar solicitação?" data-swal-confirm-text="Sim, cancelar" data-swal-color="#d97706"><i class="fa fa-ban"></i> Cancelar solicitação (anula sem decisão)</button>
                        </form>
                    </div>
                </div>
            @endcan
        @endif

    </div>
</div>
@stop

@push('js')
<script src="{{ asset('js/select2.min.js') }}"></script>
<script>
    $(function () {
        $('#turmaAprovacao').select2({
            theme: 'bootstrap4',
            placeholder: 'Busque a turma por nome, etapa ou ano...',
            allowClear: false,
            width: '100%',
            language: { noResults: function () { return 'Nenhuma turma ativa encontrada'; } }
        });
    });
</script>
@endpush
