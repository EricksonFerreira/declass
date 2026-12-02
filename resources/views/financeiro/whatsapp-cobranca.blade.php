@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Fila de cobranças geradas pela régua — dispare pelo WhatsApp e confirme" />
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i>
        <strong>Como funciona:</strong> clique em <em>Abrir WhatsApp</em> — a conversa abre no seu WhatsApp (web ou app) com o texto pronto.
        Depois de enviar, clique em <em>Confirmar envio</em> para registrar. O envio 100% automático exige a API oficial do WhatsApp (Meta), contratada pela escola.
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fab fa-whatsapp text-success"></i> Pendentes ({{ $pendentes->count() }})</h3></div>
        <div class="card-body p-0">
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
        </div>
    </div>

    <div class="card collapsed-card">
        <div class="card-header" data-card-widget="collapse" style="cursor:pointer;">
            <h3 class="card-title"><i class="fas fa-history"></i> Histórico recente ({{ $historico->count() }})</h3>
            <div class="card-tools"><i class="fas fa-plus"></i></div>
        </div>
        <div class="card-body p-0" style="display:none;">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr><th>Destinatário</th><th>Situação</th><th>Enviada em</th><th>Por</th></tr>
                    </thead>
                    <tbody>
                        @foreach($historico as $msg)
                            <tr>
                                <td>{{ $msg->destinatario_nome }}</td>
                                <td><span class="badge badge-{{ $msg->status_cor }}">{{ $msg->status_label }}</span></td>
                                <td>{{ $msg->enviado_em?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>{{ $msg->enviadoPor->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@stop
