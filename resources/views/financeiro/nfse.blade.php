@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Fila de emissão de notas fiscais de serviço das mensalidades recebidas" />
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card">
        <div class="card-header">
            <form method="GET" action="{{ route('nfse.index') }}" class="form-inline">
                <label class="mr-2">Situação:</label>
                <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                    <option value="">Todas</option>
                    @foreach($opcoesStatus as $chave => $rotulo)
                        <option value="{{ $chave }}" {{ $status === $chave ? 'selected' : '' }}>{{ $rotulo }}</option>
                    @endforeach
                </select>
                <a href="{{ route('empresa.integracoes') }}" class="btn btn-sm btn-outline-secondary ml-auto"><i class="fas fa-cog mr-1"></i> Configurar NFS-e</a>
            </form>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>#</th><th>Tomador</th><th>Competência</th><th>Valor</th><th>Situação</th><th>Nº nota</th><th>Erro</th><th style="width:220px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($emissoes as $emissao)
                        <tr>
                            <td>{{ $emissao->id }}</td>
                            <td>{{ $emissao->tomador_nome ?? '—' }}</td>
                            <td>{{ $emissao->competencia ?? '—' }}</td>
                            <td>R$ {{ number_format((float) $emissao->valor, 2, ',', '.') }}</td>
                            <td><span class="badge badge-{{ $emissao->status_cor }}">{{ $emissao->status_label }}</span></td>
                            <td>
                                {{ $emissao->numero_nfse ?? '—' }}
                                @if($emissao->link_pdf)
                                    <a href="{{ $emissao->link_pdf }}" target="_blank" class="ml-1" title="PDF da nota"><i class="fas fa-file-pdf"></i></a>
                                @endif
                            </td>
                            <td class="text-danger" style="font-size:.78rem;max-width:220px;">{{ $emissao->erro_mensagem ? \Illuminate\Support\Str::limit($emissao->erro_mensagem, 60) : '' }}</td>
                            <td>
                                @if(in_array($emissao->status, ['pendente', 'erro', 'processando'], true))
                                    <form method="POST" action="{{ route('nfse.reenviar', $emissao->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-outline-primary" title="Enviar/reenviar ao agregador"><i class="fas fa-paper-plane"></i></button>
                                    </form>
                                    <button type="button" class="btn btn-xs btn-outline-success" data-toggle="modal" data-target="#modalManual{{ $emissao->id }}" title="Registrar emissão manual"><i class="fas fa-edit"></i></button>
                                    <form method="POST" action="{{ route('nfse.cancelar', $emissao->id) }}" class="d-inline" onsubmit="return confirm('Cancelar esta emissão?');">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-outline-danger" title="Cancelar"><i class="fas fa-ban"></i></button>
                                    </form>

                                    <div class="modal fade" id="modalManual{{ $emissao->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('nfse.registrar-manual', $emissao->id) }}" class="modal-content">
                                                @csrf
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Registrar nota emitida — #{{ $emissao->id }}</h5>
                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="text-muted" style="font-size:.85rem;">Use quando a nota foi emitida direto no portal da prefeitura.</p>
                                                    <div class="form-group">
                                                        <label>Número da NFS-e *</label>
                                                        <input type="text" name="numero_nfse" class="form-control" required maxlength="30">
                                                    </div>
                                                    <div class="form-group mb-0">
                                                        <label>Código de verificação</label>
                                                        <input type="text" name="codigo_verificacao" class="form-control" maxlength="60">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="submit" class="btn btn-success">Registrar emissão</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @elseif($emissao->status === 'emitida' && $emissao->emitida_em)
                                    <small class="text-muted">{{ $emissao->emitida_em->format('d/m/Y H:i') }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Nenhuma emissão na fila. As notas são enfileiradas automaticamente na baixa das mensalidades quando a emissão automática está ativa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($emissoes->hasPages())
            <div class="card-footer">{{ $emissoes->links() }}</div>
        @endif
    </div>
@stop
