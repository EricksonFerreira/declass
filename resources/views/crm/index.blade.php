@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Funil de captação de alunos — arraste o lead pelas etapas até a matrícula" />
@stop

@push('css')
<style>
    .crm-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: .8rem; margin-bottom: 1rem; }
    .crm-stat { background: #fff; border: 1px solid #e8edf5; border-radius: 14px; padding: .8rem 1rem; display: flex; align-items: center; gap: .7rem; box-shadow: 0 1px 3px rgba(15,23,42,.05); }
    .crm-stat i { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: .9rem; flex-shrink: 0; }
    .crm-stat .n { font-size: 1.25rem; font-weight: 800; color: #0f172a; line-height: 1.05; }
    .crm-stat .l { font-size: .64rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .03em; }

    .crm-board { display: flex; gap: .85rem; overflow-x: auto; padding-bottom: .8rem; align-items: flex-start; }
    .crm-col { min-width: 250px; width: 250px; flex-shrink: 0; background: #f4f6fa; border-radius: 14px; border: 1px solid #e8edf5; }
    .crm-col-head { padding: .65rem .8rem; display: flex; align-items: center; gap: .5rem; border-bottom: 1px solid #e8edf5; }
    .crm-col-head .dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
    .crm-col-head .t { font-size: .78rem; font-weight: 800; color: #0f172a; }
    .crm-col-head .c { margin-left: auto; font-size: .7rem; font-weight: 700; color: #94a3b8; background: #fff; border-radius: 20px; padding: .1rem .5rem; border: 1px solid #e8edf5; }
    .crm-col-body { padding: .6rem; display: flex; flex-direction: column; gap: .55rem; min-height: 60px; }

    .crm-card { background: #fff; border: 1px solid #e8edf5; border-radius: 11px; padding: .6rem .7rem; box-shadow: 0 1px 2px rgba(15,23,42,.04); cursor: pointer; transition: box-shadow .15s; }
    .crm-card:hover { box-shadow: 0 4px 12px rgba(15,23,42,.1); }
    .crm-card .nm { font-size: .82rem; font-weight: 700; color: #0f172a; }
    .crm-card .al { font-size: .72rem; color: #64748b; }
    .crm-card .meta { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .45rem; }
    .crm-card .meta .badge { font-size: .6rem; font-weight: 600; }
    .crm-card .fup { font-size: .66rem; color: #b91c1c; font-weight: 700; margin-top: .35rem; }

    .crm-followups { background: #fffbeb; border: 1px solid #fde68a; border-radius: 14px; padding: .8rem 1rem; margin-bottom: 1rem; }
</style>
@endpush

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="crm-stats">
        <div class="crm-stat">
            <i class="fas fa-filter" style="background:#eff6ff;color:#3b82f6;"></i>
            <div><div class="n">{{ $stats['ativos'] }}</div><div class="l">Leads no funil</div></div>
        </div>
        <div class="crm-stat">
            <i class="fas fa-trophy" style="background:#f0fdf4;color:#22c55e;"></i>
            <div><div class="n">{{ $stats['ganhos_mes'] }}</div><div class="l">Matriculados no mês</div></div>
        </div>
        <div class="crm-stat">
            <i class="fas fa-times-circle" style="background:#fef2f2;color:#ef4444;"></i>
            <div><div class="n">{{ $stats['perdidos_mes'] }}</div><div class="l">Perdidos no mês</div></div>
        </div>
        <div class="crm-stat">
            <button type="button" class="btn btn-primary btn-sm w-100" data-toggle="modal" data-target="#modalNovoLead">
                <i class="fas fa-plus"></i> Novo lead
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm w-100 mt-1" data-toggle="modal" data-target="#modalNovaEtapa">
                <i class="fas fa-columns"></i> Nova etapa
            </button>
        </div>
    </div>

    @if($followups->isNotEmpty())
        <div class="crm-followups">
            <strong style="font-size:.8rem;"><i class="fas fa-bell text-warning"></i> Follow-ups vencendo (hoje/amanhã):</strong>
            <div class="d-flex flex-wrap mt-1" style="gap:.4rem;">
                @foreach($followups as $fup)
                    <a href="{{ route('crm.show', $fup->lead_id) }}" class="badge badge-warning border" style="font-size:.7rem;" title="{{ $fup->descricao }}">
                        {{ $fup->lead->nome_responsavel ?? 'Lead' }} — {{ $fup->proxima_acao_em?->format('d/m H:i') }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="crm-board">
        @foreach($etapas as $etapa)
            <div class="crm-col">
                <div class="crm-col-head">
                    <span class="dot" style="background:{{ $etapa->cor }};"></span>
                    <span class="t">{{ $etapa->nome }}</span>
                    <span class="c">{{ $etapa->leads->count() }}</span>
                </div>
                <div class="crm-col-body">
                    @foreach($etapa->leads as $lead)
                        <a href="{{ route('crm.show', $lead->id) }}" class="text-decoration-none">
                            <div class="crm-card" style="border-left:3px solid {{ $etapa->cor }};">
                                <div class="nm">{{ $lead->nome_responsavel }}</div>
                                @if($lead->nome_aluno)
                                    <div class="al"><i class="fas fa-child"></i> {{ $lead->nome_aluno }}{{ $lead->serie_pretendida ? ' — '.$lead->serie_pretendida : '' }}</div>
                                @endif
                                <div class="meta">
                                    <span class="badge badge-light border">{{ $lead->origem_label }}</span>
                                    @if($lead->escola)
                                        <span class="badge badge-light border">{{ $lead->escola->nome }}</span>
                                    @endif
                                    @if($lead->telefone_wa)
                                        <span class="badge badge-success"><i class="fab fa-whatsapp"></i></span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                    @if($etapa->leads->isEmpty())
                        <div class="text-center text-muted py-3" style="font-size:.7rem;">Sem leads</div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Modal novo lead --}}
    <div class="modal fade" id="modalNovoLead" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST" action="{{ route('crm.store') }}">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-plus"></i> Novo lead</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Nome do responsável *</label>
                                <input type="text" name="nome_responsavel" class="form-control" required value="{{ old('nome_responsavel') }}">
                            </div>
                            <div class="form-group col-md-3">
                                <label>Telefone / WhatsApp</label>
                                <input type="text" name="telefone" class="form-control" value="{{ old('telefone') }}" placeholder="(00) 90000-0000">
                            </div>
                            <div class="form-group col-md-3">
                                <label>E-mail</label>
                                <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-5">
                                <label>Nome do aluno</label>
                                <input type="text" name="nome_aluno" class="form-control" value="{{ old('nome_aluno') }}">
                            </div>
                            <div class="form-group col-md-4">
                                <label>Série pretendida</label>
                                <input type="text" name="serie_pretendida" class="form-control" value="{{ old('serie_pretendida') }}" placeholder="Ex.: 5º ano, Infantil 4">
                            </div>
                            <div class="form-group col-md-3">
                                <label>Origem *</label>
                                <select name="origem" class="form-control" required>
                                    @foreach($origens as $valor => $label)
                                        <option value="{{ $valor }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Escola de interesse</label>
                                <select name="escola_id" class="form-control">
                                    <option value="">—</option>
                                    @foreach($escolas as $escola)
                                        <option value="{{ $escola->id }}">{{ $escola->nome }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-8">
                                <label>Observações</label>
                                <input type="text" name="observacoes" class="form-control" value="{{ old('observacoes') }}" placeholder="Anotações iniciais sobre o interesse">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Cadastrar no funil</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal nova etapa --}}
    <div class="modal fade" id="modalNovaEtapa" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('crm.etapas.store') }}">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-columns"></i> Nova etapa do funil</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nome *</label>
                            <input type="text" name="nome" class="form-control" required maxlength="60" placeholder="Ex.: Documentação enviada">
                        </div>
                        <div class="form-row">
                            <div class="form-group col-6">
                                <label>Cor *</label>
                                <input type="color" name="cor" class="form-control" value="#3b82f6" style="height:38px;padding:2px;">
                            </div>
                            <div class="form-group col-6">
                                <label>Tipo *</label>
                                <select name="tipo" class="form-control" required>
                                    <option value="aberta">Em andamento</option>
                                    <option value="ganho">Ganho</option>
                                    <option value="perdido">Perdido</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Criar etapa</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@stop
