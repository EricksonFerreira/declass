@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
@stop

@push('css')
<style>
    .as-perfil { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; }
    .as-avatar { width:64px; height:64px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.35rem; font-weight:700; color:#fff; background:linear-gradient(135deg,#2563eb,#7c3aed); flex-shrink:0; }
    .as-nome { font-size:1.15rem; font-weight:700; margin-bottom:2px; }
    .as-meta { font-size:.78rem; color:#6b7280; }
    .as-acoes { margin-left:auto; display:flex; gap:.35rem; flex-wrap:wrap; }
    .as-tabs { border-bottom:2px solid #e5e7eb; }
    .as-tabs .nav-link { border:0; font-size:.82rem; font-weight:700; color:#6b7280; padding:.55rem .9rem; }
    .as-tabs .nav-link.active { color:#2563eb; border-bottom:2px solid #2563eb; margin-bottom:-2px; }
    .as-sec { font-size:.76rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#6b7280; margin:1rem 0 .5rem; }
    .as-sec:first-child { margin-top:0; }
    .as-info { display:grid; grid-template-columns:1fr; gap:.35rem; }
    .as-item { display:flex; gap:.55rem; align-items:flex-start; padding:.42rem .6rem; border:1px solid #eef1f6; border-radius:8px; background:#fff; }
    .as-item i { color:#2563eb; width:14px; margin-top:3px; text-align:center; }
    .as-item label { display:block; font-size:.62rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#9ca3af; margin:0; }
    .as-item span { font-size:.82rem; color:#1f2937; font-weight:600; }
    .as-resp, .as-doc { border:1px solid #eef1f6; border-radius:10px; padding:.65rem .8rem; margin-bottom:.55rem; }
    .as-resp:hover, .as-doc:hover { background:#f8fafc; }

    /* Drawer de edicao do vinculo */
    .resp-drawer-overlay { position:fixed; inset:0; background:rgba(15,23,42,.45); backdrop-filter:blur(2px); z-index:1040; opacity:0; visibility:hidden; transition:opacity .25s, visibility .25s; }
    .resp-drawer-overlay.open { opacity:1; visibility:visible; }
    .resp-drawer { position:fixed; top:0; right:-440px; width:420px; max-width:92vw; height:100vh; height:100dvh; background:#fff; z-index:1050; box-shadow:-8px 0 32px rgba(15,23,42,.14); transition:right .3s cubic-bezier(.32,.72,0,1); display:flex; flex-direction:column; }
    .resp-drawer .rd-head, .resp-drawer .rd-foot { flex-shrink:0; }
    .resp-drawer.open { right:0; }
    .resp-drawer > form { display:flex; flex-direction:column; flex:1 1 auto; min-height:0; }
    .resp-drawer .rd-head { display:flex; align-items:center; gap:.6rem; padding:1rem 1.15rem; border-bottom:1px solid #f1f5f9; background:#fbfcfe; }
    .resp-drawer .rd-ico { width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:.85rem; background:#eff6ff; color:#3b82f6; flex-shrink:0; }
    .resp-drawer .rd-t { font-size:.92rem; font-weight:800; color:#0f172a; }
    .resp-drawer .rd-s { font-size:.72rem; color:#94a3b8; }
    .resp-drawer .rd-close { margin-left:auto; width:30px; height:30px; border-radius:8px; border:1.5px solid #e2e8f0; background:#fff; color:#64748b; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:all .15s; }
    .resp-drawer .rd-close:hover { background:#f1f5f9; color:#0f172a; }
    .resp-drawer .rd-body { flex:1 1 auto; min-height:0; overflow-y:auto; padding:1.1rem 1.15rem; }
    .resp-drawer .rd-foot { padding:.9rem 1.15rem; border-top:1px solid #f1f5f9; background:#fbfcfe; display:flex; gap:.5rem; justify-content:flex-end; }
    .resp-drawer .rd-foot .btn { border-radius:999px; font-weight:700; }

    .rd-perfil { display:flex; align-items:center; gap:.75rem; padding:.75rem .85rem; border:1.5px solid #eef2f7; border-radius:12px; background:#fbfcfe; margin-bottom:1rem; }
    .rd-avatar { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:.95rem; color:#fff; background:linear-gradient(135deg,#0ea5e9,#6366f1); flex-shrink:0; }
    .rd-perfil-nome { font-size:.9rem; font-weight:800; color:#0f172a; line-height:1.2; }
    .rd-perfil-meta { font-size:.72rem; color:#64748b; margin-top:2px; }

    .rd-sec { font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:#64748b; margin:1rem 0 .5rem; }
    .rd-sec:first-child { margin-top:0; }
    .rd-switch { display:flex; align-items:center; justify-content:space-between; gap:.7rem; padding:.6rem .75rem; border:1.5px solid #eef2f7; border-radius:10px; background:#fff; margin-bottom:.45rem; cursor:pointer; transition:border-color .15s; }
    .rd-switch:hover { border-color:#dbe4f0; }
    .rd-switch .rs-label { font-size:.82rem; font-weight:700; color:#334155; }
    .rd-switch .rs-desc { font-size:.68rem; color:#94a3b8; display:block; font-weight:500; }
    .rd-switch input { position:absolute; opacity:0; pointer-events:none; }
    .rd-switch .rs-track { width:38px; height:22px; border-radius:999px; background:#e2e8f0; position:relative; transition:background .18s; flex-shrink:0; }
    .rd-switch .rs-track::after { content:''; position:absolute; top:3px; left:3px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 3px rgba(15,23,42,.2); transition:left .18s; }
    .rd-switch input:checked + .rs-track { background:#3b82f6; }
    .rd-switch input:checked + .rs-track::after { left:19px; }
    .rd-switch.rs-green input:checked + .rs-track { background:#22c55e; }
    .rd-switch.rs-violet input:checked + .rs-track { background:#8b5cf6; }
    .resp-drawer .form-control { border-radius:10px; border:1.5px solid #e2e8f0; font-size:.85rem; }
    .resp-drawer .form-control:focus { border-color:#93c5fd; box-shadow:0 0 0 .15rem rgba(59,130,246,.12); }
    .resp-drawer label.rd-lbl { font-size:.78rem; font-weight:700; color:#475569; }
    .resp-drawer.rd-wide { width:600px; right:-640px; }
    .resp-drawer.rd-wide.open { right:0; }
    .rd-file { border:1.5px dashed #cbd5e1; border-radius:12px; padding:.9rem; text-align:center; cursor:pointer; transition:all .15s; background:#fbfcfe; display:block; }
    .rd-file:hover { border-color:#93c5fd; background:#eff6ff; }
    .rd-file i { font-size:1.3rem; color:#3b82f6; display:block; margin-bottom:.25rem; }
    .rd-file .rf-t { font-size:.82rem; font-weight:700; color:#334155; }
    .rd-file .rf-s { font-size:.68rem; color:#94a3b8; }
    .rd-file input { display:none; }
    .rd-hint { display:flex; align-items:flex-start; gap:.45rem; background:#f8fafc; border:1.5px dashed #e2e8f0; border-radius:10px; padding:.55rem .8rem; font-size:.72rem; color:#64748b; margin-bottom:.9rem; }
    .rd-hint i { color:#8b5cf6; margin-top:.1rem; }
    /* EntityPicker abre por cima dos drawers */
    .modal-backdrop { z-index:1055; }
    #modalEntityPicker { z-index:1060; }
</style>
@endpush

@section('content')
@php
    $p = $aluno->pessoa;
    $iniciais = collect(explode(' ', trim($p->nome ?? '?')))->filter()->map(fn ($s) => mb_strtoupper(mb_substr($s, 0, 1)))->take(2)->implode('');
@endphp

{{-- Header do perfil --}}
<div class="card">
    <div class="card-body py-3 as-perfil">
        <div class="as-avatar">{{ $iniciais }}</div>
        <div>
            <div class="as-nome">{{ $p->nome ?? '—' }}</div>
            <div class="as-meta">
                RA {{ $aluno->registro_academico ?? '—' }} · {{ $aluno->escola->nome ?? '—' }}
                <span class="badge badge-{{ $aluno->esta_ativo ? 'success' : 'secondary' }} ml-1">{{ $aluno->esta_ativo ? 'Ativo' : 'Inativo' }}</span>
            </div>
        </div>
        <div class="as-acoes">
            @can('aluno.show')
                <a href="{{ route('aluno.historico', $aluno->id) }}" class="btn btn-info btn-sm"><i class="fa fa-history"></i> Histórico</a>
                <a href="{{ route('aluno.declaracao', $aluno->id) }}" class="btn btn-danger btn-sm" target="_blank"><i class="fa fa-file-pdf"></i> Declaração</a>
                @if($aluno->matriculas->contains(fn ($m) => $m->status === 'concluida' && $m->turma?->etapa?->emite_certificado))
                    <a href="{{ route('aluno.certificado', $aluno->id) }}" class="btn btn-success btn-sm" target="_blank"><i class="fa fa-certificate"></i> Certificado</a>
                @endif
            @endcan
            @can('saude.show')
                <button type="button" id="btnFichaSaude" class="btn btn-outline-danger btn-sm"><i class="fa fa-notes-medical"></i> Ficha de Saúde</button>
            @endcan
            @can('aluno.edit')
                <a href="{{ route('aluno.edit', $aluno->id) }}" class="btn btn-warning btn-sm"><i class="fa fa-edit"></i> Editar</a>
            @endcan
        </div>
    </div>
</div>

<div class="card">
    <ul class="nav nav-tabs as-tabs px-2 pt-2" role="tablist">
        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#as-dados"><i class="fa fa-user mr-1"></i> Dados</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#as-resp"><i class="fa fa-users mr-1"></i> Responsáveis <span class="badge badge-light border ml-1">{{ $vinculos->count() }}</span></a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#as-docs"><i class="fa fa-folder-open mr-1"></i> Documentos <span class="badge badge-light border ml-1">{{ $aluno->documentos->count() }}</span></a></li>
        @can('saude.show')
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#as-saude"><i class="fa fa-notes-medical mr-1"></i> Saúde @if($ficha?->tem_alertas)<span class="badge badge-danger ml-1" title="Possui alertas de saúde">!</span>@endif</a></li>
        @endcan
    </ul>

    <div class="tab-content">
        {{-- Aba: dados pessoais + escolares --}}
        <div class="tab-pane fade show active" id="as-dados">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
@php
    $idade = ($p->data_nascimento ?? null)?->age;
    $info = function (string $icon, string $label, $valor) {
        return '<div class="as-item"><i class="fa '.$icon.'"></i><div><label>'.$label.'</label><span>'.e($valor ?: '—').'</span></div></div>';
    };
@endphp
                        <div class="as-sec"><i class="fa fa-user mr-1"></i> Dados pessoais</div>
                        <div class="as-info">
                            {!! $info('fa-user', 'Nome', $p->nome ?? null) !!}
                            {!! $info('fa-user-tag', 'Nome social', $p->nome_social ?? null) !!}
                            {!! $info('fa-id-card', 'CPF', $p->cpf ?? null) !!}
                            {!! $info('fa-address-card', 'RG', $p->rg ?? null) !!}
                            {!! $info('fa-birthday-cake', 'Nascimento', optional($p->data_nascimento ?? null)->format('d/m/Y').($idade !== null ? " ({$idade} anos)" : '')) !!}
                            {!! $info('fa-venus-mars', 'Sexo', \App\Models\Pessoa::SEXOS[$p->sexo ?? ''] ?? null) !!}
                        </div>
                        <div class="as-sec"><i class="fa fa-address-book mr-1"></i> Contato e endereço</div>
                        <div class="as-info">
                            {!! $info('fa-envelope', 'E-mail', $p->email ?? null) !!}
                            {!! $info('fa-phone', 'Telefone', $p->telefone ?? null) !!}
                            {!! $info('fa-mobile-alt', 'Celular', $p->celular ?? null) !!}
                            {!! $info('fa-map-marker-alt', 'Endereço', (collect([$p->endereco ?? null, $p->cidade ?? null, $p->estado ?? null])->filter()->implode(', ') ?: null).($p->cep ? ' — CEP '.$p->cep : '')) !!}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="as-sec"><i class="fa fa-graduation-cap mr-1"></i> Dados escolares</div>
                        <div class="as-info">
                            {!! $info('fa-school', 'Escola/unidade', $aluno->escola->nome ?? null) !!}
                            {!! $info('fa-calendar-check', 'Data de ingresso', optional($aluno->data_ingresso)->format('d/m/Y')) !!}
                            {!! $info('fa-sun', 'Turno preferencial', \App\Models\Aluno::TURNOS[$aluno->turno_preferencial ?? ''] ?? null) !!}
                        </div>
                        <div class="as-sec"><i class="fa fa-heartbeat mr-1"></i> Saúde e observações</div>
                        <div class="as-info">
                            {!! $info('fa-universal-access', 'Necessidades', $aluno->necessidades_especiais) !!}
                            {!! $info('fa-notes-medical', 'Saúde', $aluno->informacoes_saude) !!}
                            {!! $info('fa-phone-volume', 'Emergência', $aluno->contatos_emergencia) !!}
                            {!! $info('fa-ban', 'Restrições', $aluno->restricoes_acesso) !!}
                            {!! $info('fa-sticky-note', 'Observações', $aluno->observacoes) !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Aba: responsaveis --}}
        <div class="tab-pane fade" id="as-resp">
            <div class="card-body">
                @can('aluno.responsavel.store')
                    <div class="d-flex justify-content-end mb-2">
                        <button type="button" class="btn btn-primary btn-sm btn-abrir-drawer" data-drawer="#drawerNovoVinculo">
                            <i class="fa fa-user-plus mr-1"></i> Adicionar responsável
                        </button>
                    </div>
                @endcan
                @forelse($vinculos as $v)
                    <div class="as-resp d-flex justify-content-between align-items-start">
                        <div>
                            <a href="{{ route('responsavel.show', $v->responsavel_id) }}" class="font-weight-bold">{{ $v->pessoa_nome }}</a>
                            <div class="mt-1">
                                <span class="badge badge-info">{{ $tiposResponsavel[$v->tipo] ?? $v->tipo }}</span>
                                @if($v->principal)<span class="badge badge-primary">Principal</span>@endif
                                @if($v->pode_retirar)<span class="badge badge-success">Pode retirar</span>@endif
                                @if(!$v->autoriza_contato)<span class="badge badge-secondary">Sem contato</span>@endif
                            </div>
                            @if($v->restricoes)<small class="text-muted d-block mt-1">Restrições: {{ $v->restricoes }}</small>@endif
                            @if($v->observacoes)<small class="text-muted d-block">{{ $v->observacoes }}</small>@endif
                        </div>
                        <div class="text-nowrap ml-2">
                            @can('aluno.responsavel.update')
                                <button type="button" class="btn btn-xs btn-outline-primary btn-editar-vinculo"
                                    data-url="{{ route('aluno.responsavel.update', [$aluno->id, $v->id]) }}"
                                    data-nome="{{ $v->pessoa_nome }}"
                                    data-tipo="{{ $tiposResponsavel[$v->tipo] ?? $v->tipo }}"
                                    data-iniciais="{{ collect(explode(' ', trim($v->pessoa_nome ?? '?')))->filter()->map(fn ($s) => mb_strtoupper(mb_substr($s, 0, 1)))->take(2)->implode('') }}"
                                    data-principal="{{ $v->principal ? 1 : 0 }}"
                                    data-retirar="{{ $v->pode_retirar ? 1 : 0 }}"
                                    data-contato="{{ $v->autoriza_contato ? 1 : 0 }}"
                                    data-restricoes="{{ $v->restricoes }}"
                                    data-observacoes="{{ $v->observacoes }}">
                                    <i class="fa fa-pen mr-1"></i>Editar
                                </button>
                            @endcan
                            @can('aluno.responsavel.destroy')
                                <form method="POST" action="{{ route('aluno.responsavel.destroy', [$aluno->id, $v->id]) }}" class="d-inline ml-1">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-xs btn-outline-danger" data-swal-confirm="O vínculo com {{ $v->pessoa_nome }} será removido. Esta ação não pode ser desfeita." data-swal-title="Remover este vínculo?" data-swal-confirm-text="Sim, remover" data-swal-color="#dc2626"><i class="fa fa-times"></i></button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @empty
                    <p class="text-muted text-center py-3 mb-0">Nenhum responsável vinculado.</p>
                @endforelse

            </div>
        </div>

        {{-- Aba: documentos --}}
        <div class="tab-pane fade" id="as-docs">
            <div class="card-body">
                @can('aluno.documento.store')
                    <div class="d-flex justify-content-end mb-2">
                        <button type="button" class="btn btn-primary btn-sm btn-abrir-drawer" data-drawer="#drawerDocumento">
                            <i class="fa fa-upload mr-1"></i> Anexar documento
                        </button>
                    </div>
                @endcan
                @forelse($aluno->documentos->sortByDesc('id') as $doc)
                    <div class="as-doc d-flex justify-content-between align-items-start">
                        <div>
                            <span class="font-weight-bold"><i class="fa fa-file-alt text-primary mr-1"></i> {{ $doc->titulo }}</span>
                            <div class="mt-1">
                                <span class="badge badge-secondary">{{ $tiposDocumento[$doc->tipo] ?? $doc->tipo }}</span>
                                @if($doc->arquivo_path)
                                    <span class="badge badge-success">Anexado</span>
                                @else
                                    <span class="badge badge-warning">Sem arquivo</span>
                                @endif
                            </div>
                            @if($doc->descricao)<small class="text-muted d-block mt-1">{{ $doc->descricao }}</small>@endif
                        </div>
                        <div class="text-right text-nowrap ml-2">
                            @if($doc->arquivo_path)
                                @can('aluno.documento.arquivo')
                                    <a href="{{ route('aluno.documento.arquivo', [$aluno->id, $doc->id]) }}" class="btn btn-xs btn-outline-primary" title="Download"><i class="fa fa-download"></i></a>
                                @endcan
                            @endif
                            @can('aluno.documento.update')
                                <button type="button" class="btn btn-xs btn-outline-primary btn-editar-documento ml-1"
                                    data-url="{{ route('aluno.documento.update', [$aluno->id, $doc->id]) }}"
                                    data-tipo="{{ $doc->tipo }}"
                                    data-titulo="{{ $doc->titulo }}"
                                    data-descricao="{{ $doc->descricao }}">
                                    <i class="fa fa-pen mr-1"></i>Editar
                                </button>
                            @endcan
                            @can('aluno.documento.destroy')
                                <form method="POST" action="{{ route('aluno.documento.destroy', [$aluno->id, $doc->id]) }}" class="d-inline ml-1">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-xs btn-outline-danger" data-swal-confirm="O documento será excluído e o arquivo também será removido." data-swal-title="Excluir este documento?" data-swal-confirm-text="Sim, excluir" data-swal-color="#dc2626"><i class="fa fa-times"></i></button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @empty
                    <p class="text-muted text-center py-3 mb-0">Nenhum documento anexado.</p>
                @endforelse

            </div>
        </div>

        {{-- Aba: ficha de saude --}}
        @can('saude.show')
        <div class="tab-pane fade" id="as-saude">
            <div class="card-body">
                @if($ficha)
                    @can('saude.update')
                        <div class="d-flex justify-content-end mb-2">
                            <button type="button" class="btn btn-warning btn-sm btn-abrir-drawer" data-drawer="#drawerSaude">
                                <i class="fa fa-edit"></i> Editar ficha
                            </button>
                        </div>
                    @endcan
                    @if($ficha->tem_alertas)
                        <div class="alert alert-warning py-2 small">
                            <i class="fa fa-exclamation-triangle mr-1"></i>
                            Aluno com alertas de saúde: verifique alergias, medicamentos e condições crônicas abaixo.
                        </div>
                    @endif
                    <div class="row">
                        <div class="col-md-6">
                            <div class="as-sec"><i class="fa fa-heartbeat mr-1"></i> Saúde</div>
                            <dl class="row mb-0">
                                <dt class="col-sm-4">Tipo sanguíneo</dt><dd class="col-sm-8">{{ $ficha->tipo_sanguineo_label }}</dd>
                                <dt class="col-sm-4">Alergias</dt><dd class="col-sm-8">{{ $ficha->alergias ?: '—' }}</dd>
                                <dt class="col-sm-4">Medicamentos</dt><dd class="col-sm-8">{{ $ficha->medicamentos ?: '—' }}</dd>
                                <dt class="col-sm-4">Condições crônicas</dt><dd class="col-sm-8">{{ $ficha->condicoes_cronicas ?: '—' }}</dd>
                            </dl>
                        </div>
                        <div class="col-md-6">
                            <div class="as-sec"><i class="fa fa-phone mr-1"></i> Contato de emergência</div>
                            <dl class="row mb-0">
                                <dt class="col-sm-4">Nome</dt><dd class="col-sm-8">{{ $ficha->contato_emergencia_nome ?: '—' }}</dd>
                                <dt class="col-sm-4">Parentesco</dt><dd class="col-sm-8">{{ $ficha->contato_emergencia_parentesco ?: '—' }}</dd>
                                <dt class="col-sm-4">Telefone</dt><dd class="col-sm-8">{{ $ficha->contato_emergencia_telefone ?: '—' }}</dd>
                            </dl>
                            <div class="as-sec"><i class="fa fa-sticky-note mr-1"></i> Observações</div>
                            <p class="mb-0">{{ $ficha->observacoes ?: '—' }}</p>
                        </div>
                    </div>
                @else
                    <div class="text-center py-4">
                        <i class="fa fa-notes-medical fa-2x text-muted mb-2 d-block"></i>
                        <p class="text-muted">Ficha de saúde ainda não preenchida.</p>
                        @can('saude.update')
                            <button type="button" class="btn btn-primary btn-sm btn-abrir-drawer" data-drawer="#drawerSaude">
                                <i class="fa fa-plus mr-1"></i> Preencher ficha
                            </button>
                        @endcan
                    </div>
                @endif
            </div>
        </div>
        @endcan
    </div>
</div>

{{-- Overlay compartilhado dos drawers --}}
<div class="resp-drawer-overlay" id="drawerOverlay"></div>

@can('aluno.responsavel.store')
{{-- Drawer: vincular novo responsavel --}}
<div class="resp-drawer" id="drawerNovoVinculo" aria-hidden="true">
    <div class="rd-head">
        <i class="rd-ico fa fa-user-plus" style="background:#f0fdf4;color:#22c55e;"></i>
        <div>
            <div class="rd-t">Adicionar responsável</div>
            <div class="rd-s">Vincule um responsável ao aluno</div>
        </div>
        <button type="button" class="rd-close" data-fechar-drawer><i class="fa fa-times"></i></button>
    </div>
    <form method="POST" action="{{ route('aluno.responsavel.store', $aluno->id) }}">
        @csrf
        <div class="rd-body">
            <div class="rd-sec"><i class="fa fa-search mr-1"></i> Responsável</div>
            <div class="form-group">
                <label class="rd-lbl">Buscar responsável <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="text" id="resp_display" class="form-control" placeholder="Clique na lupa para buscar..." readonly tabindex="-1">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-outline-primary" id="btnBuscarResp"><i class="fa fa-search"></i></button>
                    </div>
                </div>
                <input type="hidden" name="responsavel_id" id="responsavel_id">
                <small class="text-muted">Cadastros existentes na sua empresa — busque por nome, CPF ou telefone.</small>
            </div>
            <div class="form-group">
                <label class="rd-lbl">Tipo de vínculo</label>
                <select name="tipo" class="form-control">
                    @foreach($tiposResponsavel as $tk => $tl)
                        <option value="{{ $tk }}">{{ $tl }}</option>
                    @endforeach
                </select>
            </div>

            <div class="rd-sec"><i class="fa fa-toggle-on mr-1"></i> Permissões</div>
            <label class="rd-switch rs-green">
                <span><span class="rs-label">Responsável principal</span><span class="rs-desc">Contato prioritário da escola</span></span>
                <input type="hidden" name="principal" value="0">
                <input type="checkbox" name="principal" value="1" id="nvP">
                <span class="rs-track"></span>
            </label>
            <label class="rd-switch">
                <span><span class="rs-label">Pode retirar o aluno</span><span class="rs-desc">Autorizado a buscar na saída</span></span>
                <input type="hidden" name="pode_retirar" value="0">
                <input type="checkbox" name="pode_retirar" value="1" id="nvR">
                <span class="rs-track"></span>
            </label>
            <label class="rd-switch rs-violet">
                <span><span class="rs-label">Autoriza contato</span><span class="rs-desc">Aceita comunicações da escola</span></span>
                <input type="hidden" name="autoriza_contato" value="0">
                <input type="checkbox" name="autoriza_contato" value="1" id="nvC" checked>
                <span class="rs-track"></span>
            </label>

            <div class="rd-sec"><i class="fa fa-ban mr-1"></i> Restrições e observações</div>
            <div class="form-group">
                <label class="rd-lbl">Restrições</label>
                <input name="restricoes" class="form-control" placeholder="Ex.: não autorizado a retirar o aluno" maxlength="2000">
            </div>
            <div class="form-group mb-0">
                <label class="rd-lbl">Observações</label>
                <textarea name="observacoes" class="form-control" rows="2" maxlength="2000" placeholder="Anotações internas sobre este vínculo..."></textarea>
            </div>
        </div>
        <div class="rd-foot">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-fechar-drawer>Cancelar</button>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-link mr-1"></i> Vincular</button>
        </div>
    </form>
</div>
@endcan

@can('aluno.responsavel.update')
{{-- Drawer: editar vinculo do responsavel --}}
<div class="resp-drawer" id="drawerVinculo" aria-hidden="true">
    <div class="rd-head">
        <i class="rd-ico fa fa-user-friends"></i>
        <div>
            <div class="rd-t">Editar vínculo</div>
            <div class="rd-s">Permissões do responsável sobre o aluno</div>
        </div>
        <button type="button" class="rd-close" data-fechar-drawer><i class="fa fa-times"></i></button>
    </div>
    <form method="POST" id="formVinculo" action="">
        @csrf @method('PUT')
        <div class="rd-body">
            <div class="rd-perfil">
                <div class="rd-avatar" id="dvIniciais">?</div>
                <div>
                    <div class="rd-perfil-nome" id="dvNome">—</div>
                    <div class="rd-perfil-meta"><span class="badge badge-info" id="dvTipo">—</span></div>
                </div>
            </div>

            <div class="rd-sec"><i class="fa fa-toggle-on mr-1"></i> Permissões</div>
            <label class="rd-switch rs-green">
                <span><span class="rs-label">Responsável principal</span><span class="rs-desc">Contato prioritário da escola</span></span>
                <input type="hidden" name="principal" value="0">
                <input type="checkbox" name="principal" value="1" id="dvPrincipal">
                <span class="rs-track"></span>
            </label>
            <label class="rd-switch">
                <span><span class="rs-label">Pode retirar o aluno</span><span class="rs-desc">Autorizado a buscar na saída</span></span>
                <input type="hidden" name="pode_retirar" value="0">
                <input type="checkbox" name="pode_retirar" value="1" id="dvRetirar">
                <span class="rs-track"></span>
            </label>
            <label class="rd-switch rs-violet">
                <span><span class="rs-label">Autoriza contato</span><span class="rs-desc">Aceita comunicações da escola</span></span>
                <input type="hidden" name="autoriza_contato" value="0">
                <input type="checkbox" name="autoriza_contato" value="1" id="dvContato">
                <span class="rs-track"></span>
            </label>

            <div class="rd-sec"><i class="fa fa-ban mr-1"></i> Restrições e observações</div>
            <div class="form-group">
                <label class="rd-lbl" for="dvRestricoes">Restrições</label>
                <input name="restricoes" id="dvRestricoes" class="form-control" placeholder="Ex.: não autorizado a retirar o aluno" maxlength="2000">
            </div>
            <div class="form-group mb-0">
                <label class="rd-lbl" for="dvObs">Observações</label>
                <textarea name="observacoes" id="dvObs" class="form-control" rows="2" maxlength="2000" placeholder="Anotações internas sobre este vínculo..."></textarea>
            </div>
        </div>
        <div class="rd-foot">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-fechar-drawer>Cancelar</button>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-check mr-1"></i> Salvar vínculo</button>
        </div>
    </form>
</div>
@endcan

@can('aluno.documento.store')
{{-- Drawer: anexar documento --}}
<div class="resp-drawer" id="drawerDocumento" aria-hidden="true">
    <div class="rd-head">
        <i class="rd-ico fa fa-file-upload" style="background:#f0fdf4;color:#22c55e;"></i>
        <div>
            <div class="rd-t">Anexar documento</div>
            <div class="rd-s">Envie um arquivo do aluno</div>
        </div>
        <button type="button" class="rd-close" data-fechar-drawer><i class="fa fa-times"></i></button>
    </div>
    <form method="POST" action="{{ route('aluno.documento.store', $aluno->id) }}" enctype="multipart/form-data">
        @csrf
        <div class="rd-body">
            <div class="rd-hint">
                <i class="fa fa-info-circle"></i>
                <span>PDF, imagem ou Word — máximo de 10 MB por arquivo. O documento fica disponível na ficha do aluno.</span>
            </div>
            <div class="form-group">
                <label class="rd-lbl">Tipo do documento <span class="text-danger">*</span></label>
                <select name="tipo" class="form-control" required>
                    <option value="">Selecione...</option>
                    @foreach($tiposDocumento as $tk => $tl)
                        <option value="{{ $tk }}">{{ $tl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="rd-lbl">Título <span class="text-danger">*</span></label>
                <input name="titulo" class="form-control" placeholder="Ex.: RG frente" required maxlength="150">
            </div>
            <div class="form-group">
                <label class="rd-lbl">Descrição</label>
                <input name="descricao" class="form-control" placeholder="Opcional" maxlength="2000">
            </div>
            <div class="form-group mb-0">
                <label class="rd-lbl">Arquivo <span class="text-danger">*</span></label>
                <label class="rd-file mb-0" id="docFileDrop">
                    <i class="fa fa-cloud-upload-alt"></i>
                    <span class="rf-t" id="docFileLabel">Clique para escolher o arquivo</span>
                    <span class="rf-s">.pdf, .jpg, .jpeg, .png, .doc, .docx</span>
                    <input type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                </label>
            </div>
        </div>
        <div class="rd-foot">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-fechar-drawer>Cancelar</button>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-upload mr-1"></i> Anexar</button>
        </div>
    </form>
</div>
@endcan

@can('aluno.documento.update')
{{-- Drawer: editar documento --}}
<div class="resp-drawer" id="drawerEditarDocumento" aria-hidden="true">
    <div class="rd-head">
        <i class="rd-ico fa fa-file-signature" style="background:#fffbeb;color:#f59e0b;"></i>
        <div>
            <div class="rd-t">Editar documento</div>
            <div class="rd-s" id="edSubtitulo">Atualize os dados do documento</div>
        </div>
        <button type="button" class="rd-close" data-fechar-drawer><i class="fa fa-times"></i></button>
    </div>
    <form method="POST" id="formEditarDocumento" action="" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="rd-body">
            <div class="rd-hint">
                <i class="fa fa-info-circle"></i>
                <span>Envie um novo arquivo apenas se quiser substituir o atual — caso contrário ele é mantido.</span>
            </div>
            <div class="form-group">
                <label class="rd-lbl">Tipo do documento <span class="text-danger">*</span></label>
                <select name="tipo" id="edTipo" class="form-control" required>
                    @foreach($tiposDocumento as $tk => $tl)
                        <option value="{{ $tk }}">{{ $tl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="rd-lbl">Título <span class="text-danger">*</span></label>
                <input name="titulo" id="edTitulo" class="form-control" required maxlength="150">
            </div>
            <div class="form-group">
                <label class="rd-lbl">Descrição</label>
                <input name="descricao" id="edDescricao" class="form-control" placeholder="Opcional" maxlength="2000">
            </div>
            <div class="form-group mb-0">
                <label class="rd-lbl">Substituir arquivo</label>
                <label class="rd-file mb-0" id="edFileDrop">
                    <i class="fa fa-cloud-upload-alt"></i>
                    <span class="rf-t" id="edFileLabel">Clique para escolher novo arquivo</span>
                    <span class="rf-s">.pdf, .jpg, .jpeg, .png, .doc, .docx — opcional</span>
                    <input type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                </label>
            </div>
        </div>
        <div class="rd-foot">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-fechar-drawer>Cancelar</button>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-check mr-1"></i> Salvar documento</button>
        </div>
    </form>
</div>
@endcan

@can('saude.update')
{{-- Drawer: ficha de saude --}}
<div class="resp-drawer rd-wide" id="drawerSaude" aria-hidden="true">
    <div class="rd-head">
        <i class="rd-ico fa fa-notes-medical" style="background:#fef2f2;color:#ef4444;"></i>
        <div>
            <div class="rd-t">Ficha de Saúde</div>
            <div class="rd-s">{{ $p->nome ?? 'Aluno' }}</div>
        </div>
        <button type="button" class="rd-close" data-fechar-drawer><i class="fa fa-times"></i></button>
    </div>
    <form method="POST" action="{{ route('saude.update', $aluno->id) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="voltar" value="aluno">
        <div class="rd-body">
            @if($errors->any() && old('voltar') === 'aluno')
                <div class="alert alert-danger py-2 small">
                    <ul class="mb-0 pl-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="rd-hint">
                <i class="fa fa-info-circle"></i>
                <span>Alergias, medicamentos e condições crônicas ficam visíveis para a equipe pedagógica.</span>
            </div>

            <div class="rd-sec"><i class="fa fa-heartbeat mr-1"></i> Saúde</div>
            <div class="form-group" style="max-width:220px;">
                <x-form-select name="tipo_sanguineo" label="Tipo sanguíneo" :options="['' => '—'] + $tiposSanguineos" :selected="old('tipo_sanguineo', $ficha->tipo_sanguineo ?? '')" />
            </div>
            <div class="row">
                <div class="col-md-4">
                    <label class="rd-lbl">Alergias</label>
                    <textarea name="alergias" class="form-control" rows="3" maxlength="4000"
                        placeholder="Ex.: amendoim, poeira, medicamentos...">{{ old('alergias', $ficha->alergias ?? '') }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="rd-lbl">Medicamentos em uso</label>
                    <textarea name="medicamentos" class="form-control" rows="3" maxlength="4000"
                        placeholder="Ex.: bombinha de asma, insulina...">{{ old('medicamentos', $ficha->medicamentos ?? '') }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="rd-lbl">Condições crônicas</label>
                    <textarea name="condicoes_cronicas" class="form-control" rows="3" maxlength="4000"
                        placeholder="Ex.: asma, diabetes, epilepsia, TEA...">{{ old('condicoes_cronicas', $ficha->condicoes_cronicas ?? '') }}</textarea>
                </div>
            </div>

            <div class="rd-sec"><i class="fa fa-phone mr-1"></i> Contato de emergência</div>
            <div class="row">
                <div class="col-md-5">
                    <x-form-input name="contato_emergencia_nome" label="Nome" :value="old('contato_emergencia_nome', $ficha->contato_emergencia_nome ?? '')" maxlength="190" />
                </div>
                <div class="col-md-3">
                    <x-form-select name="contato_emergencia_parentesco" label="Parentesco" :options="['' => '—'] + $parentescos" :selected="old('contato_emergencia_parentesco', $ficha->contato_emergencia_parentesco ?? '')" />
                </div>
                <div class="col-md-4">
                    <x-form-input name="contato_emergencia_telefone" label="Telefone" :value="old('contato_emergencia_telefone', $ficha->contato_emergencia_telefone ?? '')" maxlength="30" placeholder="(00) 00000-0000" />
                </div>
            </div>

            <div class="rd-sec"><i class="fa fa-sticky-note mr-1"></i> Observações</div>
            <textarea name="observacoes" class="form-control" rows="2" maxlength="4000"
                placeholder="Informações complementares para a equipe...">{{ old('observacoes', $ficha->observacoes ?? '') }}</textarea>
        </div>
        <div class="rd-foot">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-fechar-drawer>Fechar</button>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-check mr-1"></i> Salvar ficha</button>
        </div>
    </form>
</div>
@endcan

@can('aluno.responsavel.store')
@include('partials.entity-picker')
<script>
(function () {
    const input = document.getElementById('responsavel_id');
    const display = document.getElementById('resp_display');

    EntityPicker.registrar('responsavel', {
        titulo: 'Buscar responsável',
        dados: @json($responsaveisPicker ?? []),
        coluna3: { campo: 'alunos', label: 'Alunos' },
        filtros: [],
        onSelect: function (d) {
            input.value = d.id;
            display.value = d.rotulo;
            display.classList.remove('is-invalid');
        },
    });
    document.getElementById('btnBuscarResp').addEventListener('click', function () {
        EntityPicker.abrir('responsavel');
    });
    input.closest('form').addEventListener('submit', function (e) {
        if (!input.value) {
            e.preventDefault();
            display.classList.add('is-invalid');
            EntityPicker.abrir('responsavel');
        }
    });
})();
</script>
@endcan
@stop

@push('js')
<script>
$(function () {
    // Abre a aba indicada pela hash da URL (ex.: retorno #as-saude apos salvar a ficha)
    var hash = location.hash;
    if (hash && $('a[data-toggle="tab"][href="' + hash + '"]').length) {
        $('a[data-toggle="tab"][href="' + hash + '"]').tab('show');
    }
    // Botao do cabecalho ativa a aba Saude sem sair da tela
    $('#btnFichaSaude').on('click', function () {
        $('a[data-toggle="tab"][href="#as-saude"]').tab('show');
    });
    @if($errors->any() && old('voltar') === 'aluno')
        // Erro de validacao do form da ficha: reabre aba e drawer com os campos
        $('a[data-toggle="tab"][href="#as-saude"]').tab('show');
        abrirDrawer('#drawerSaude');
    @endif
});
</script>
<script>
// Drawers laterais do perfil do aluno
function abrirDrawer(sel) {
    var d = document.querySelector(sel);
    if (!d) return;
    document.getElementById('drawerOverlay').classList.add('open');
    d.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function fecharDrawers() {
    document.getElementById('drawerOverlay').classList.remove('open');
    document.querySelectorAll('.resp-drawer.open').forEach(function (d) { d.classList.remove('open'); });
    document.body.style.overflow = '';
}
document.addEventListener('click', function (e) {
    var abrir = e.target.closest('.btn-abrir-drawer');
    if (abrir) { abrirDrawer(abrir.dataset.drawer); return; }
    if (e.target.closest('[data-fechar-drawer]') || e.target.id === 'drawerOverlay') { fecharDrawers(); }
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') fecharDrawers();
});

// Drawer de edicao do vinculo: preenche dados do responsavel clicado
document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-editar-vinculo');
    if (!btn) return;
    var d = btn.dataset;
    document.getElementById('formVinculo').action = d.url;
    document.getElementById('dvIniciais').textContent = d.iniciais || '?';
    document.getElementById('dvNome').textContent = d.nome || '—';
    document.getElementById('dvTipo').textContent = d.tipo || '—';
    document.getElementById('dvPrincipal').checked = d.principal === '1';
    document.getElementById('dvRetirar').checked = d.retirar === '1';
    document.getElementById('dvContato').checked = d.contato === '1';
    document.getElementById('dvRestricoes').value = d.restricoes || '';
    document.getElementById('dvObs').value = d.observacoes || '';
    abrirDrawer('#drawerVinculo');
});

// Drawer de edicao de documento: preenche dados do documento clicado
document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-editar-documento');
    if (!btn) return;
    var d = btn.dataset;
    document.getElementById('formEditarDocumento').action = d.url;
    document.getElementById('edSubtitulo').textContent = d.titulo || 'Atualize os dados do documento';
    document.getElementById('edTipo').value = d.tipo || '';
    document.getElementById('edTitulo').value = d.titulo || '';
    document.getElementById('edDescricao').value = d.descricao || '';
    document.getElementById('edFileLabel').textContent = 'Clique para escolher novo arquivo';
    abrirDrawer('#drawerEditarDocumento');
});

// Mascara de telefone no contato de emergencia da ficha de saude
(function () {
    function maskFone(v) {
        v = v.replace(/\D/g, '').slice(0, 11);
        if (v.length <= 2) { return v; }
        var fim = v.length > 10 ? 7 : 6;
        return v.length <= fim
            ? '(' + v.slice(0, 2) + ') ' + v.slice(2)
            : '(' + v.slice(0, 2) + ') ' + v.slice(2, fim) + '-' + v.slice(fim);
    }
    var tel = document.querySelector('[name="contato_emergencia_telefone"]');
    if (!tel) return;
    tel.addEventListener('input', function () { tel.value = maskFone(tel.value); });
})();

// Upload de documento: mostra o nome do arquivo escolhido
document.addEventListener('change', function (e) {
    var criar = e.target.matches('#drawerDocumento input[type="file"]');
    var editar = e.target.matches('#drawerEditarDocumento input[type="file"]');
    if (!criar && !editar) return;
    var lbl = document.getElementById(criar ? 'docFileLabel' : 'edFileLabel');
    var drop = document.getElementById(criar ? 'docFileDrop' : 'edFileDrop');
    var padrao = criar ? 'Clique para escolher o arquivo' : 'Clique para escolher novo arquivo';
    if (e.target.files.length) {
        lbl.textContent = e.target.files[0].name;
        drop.style.borderColor = '#22c55e';
        drop.style.background = '#f0fdf4';
    } else {
        lbl.textContent = padrao;
    }
});
</script>
@endpush
