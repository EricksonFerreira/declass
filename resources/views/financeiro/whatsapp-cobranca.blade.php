@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Fila de cobranças geradas pela régua — dispare pelo WhatsApp e confirme" />
@stop

@push('css')
<style>
    .wpp-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: .8rem; margin-bottom: 1rem; }
    .wpp-stat { display: flex; align-items: center; gap: .8rem; background: #fff; border: 1px solid #e8edf5; border-radius: 14px; padding: .9rem 1.1rem; box-shadow: 0 1px 3px rgba(15,23,42,.05); transition: transform .15s, box-shadow .15s, border-color .15s; color: inherit; }
    .wpp-stat:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15,23,42,.1); text-decoration: none; color: inherit; }
    .wpp-stat.on { border-color: #25d366; box-shadow: 0 0 0 2px rgba(37,211,102,.18); }
    .wpp-stat i.wpp-ico { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
    .wpp-stat .n { font-size: 1.4rem; font-weight: 800; color: #0f172a; line-height: 1.05; }
    .wpp-stat .l { font-size: .68rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .03em; }
    .wpp-stat .hint { margin-left: auto; font-size: .68rem; color: #cbd5e1; }
</style>
@endpush

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i>
        <strong>Como funciona:</strong> clique em <em>Abrir WhatsApp</em> — a conversa abre no seu WhatsApp (web ou app) com o texto pronto.
        Depois de enviar, clique em <em>Confirmar envio</em> para registrar. O envio 100% automático exige a API oficial do WhatsApp (Meta), contratada pela escola.
    </div>

    <div class="wpp-stats">
        <a href="{{ route('whatsapp_cobranca.index', ['aba' => 'pendentes']) }}" class="wpp-stat {{ $aba === 'pendentes' ? 'on' : '' }}">
            <i class="fab fa-whatsapp wpp-ico" style="background:#f0fdf4;color:#25d366;"></i>
            <span>
                <span class="n">{{ $totalPendentes }}</span>
                <span class="l d-block">Pendentes de envio</span>
            </span>
            <i class="fas fa-chevron-right hint"></i>
        </a>
        <a href="{{ route('whatsapp_cobranca.index', ['aba' => 'historico']) }}" class="wpp-stat {{ $aba === 'historico' ? 'on' : '' }}">
            <i class="fas fa-history wpp-ico" style="background:#eff6ff;color:#3b82f6;"></i>
            <span>
                <span class="n">{{ $totalHistorico }}</span>
                <span class="l d-block">Histórico</span>
            </span>
            <i class="fas fa-chevron-right hint"></i>
        </a>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
            <div class="flex-grow-1">
                <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
            </div>
        </div>
        <div class="card-body p-0">
            @if($aba === 'pendentes')
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr><th>Destinatário</th><th>Aluno</th><th>Mensagem</th><th style="width:280px;">Ações</th></tr>
                        </thead>
                        <tbody>
                            @forelse($pendentes as $msg)
                                <tr>
                                    <td>
                                        <strong>{{ $msg->destinatario_nome }}</strong><br>
                                        <small class="text-muted">{{ $msg->telefone }}</small>
                                    </td>
                                    <td>{{ $msg->mensalidade?->matricula?->aluno?->pessoa?->nome ?? '—' }}</td>
                                    <td><small style="white-space:pre-line;">{{ $msg->mensagem }}</small></td>
                                    <td>
                                        <a href="{{ $msg->wa_url }}" target="_blank" class="btn btn-xs btn-success" title="Abre a conversa com o texto pronto">
                                            <i class="fab fa-whatsapp"></i> Abrir WhatsApp
                                        </a>
                                        <form method="POST" action="{{ route('whatsapp_cobranca.enviar', $msg->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-primary" title="Registrar que a mensagem foi enviada">
                                                <i class="fas fa-check"></i> Confirmar envio
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('whatsapp_cobranca.cancelar', $msg->id) }}" class="d-inline" onsubmit="return confirm('Cancelar esta cobrança?');">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-secondary" title="Cancelar (ex.: já pagou)">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Fila vazia — nenhuma cobrança pendente de envio.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr><th>Destinatário</th><th>Aluno</th><th>Situação</th><th>Enviada em</th><th>Por</th></tr>
                        </thead>
                        <tbody>
                            @forelse($historico as $msg)
                                <tr>
                                    <td>
                                        <strong>{{ $msg->destinatario_nome }}</strong><br>
                                        <small class="text-muted">{{ $msg->telefone }}</small>
                                    </td>
                                    <td>{{ $msg->mensalidade?->matricula?->aluno?->pessoa?->nome ?? '—' }}</td>
                                    <td><span class="badge badge-{{ $msg->status_cor }}">{{ $msg->status_label }}</span></td>
                                    <td>{{ $msg->enviado_em?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td>{{ $msg->enviadoPor->name ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">Nenhuma mensagem no histórico.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@stop
