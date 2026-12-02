@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Tokens para integração de sistemas externos com a API read-only do DeClass" />
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($novoToken)
        <div class="alert alert-warning">
            <strong><i class="fas fa-key"></i> Copie o token agora — ele não será exibido novamente:</strong>
            <div class="input-group mt-2" style="max-width:640px;">
                <input type="text" class="form-control" readonly value="{{ $novoToken }}" id="novoTokenInput" onclick="this.select();">
                <div class="input-group-append">
                    <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('novoTokenInput').value); this.innerText='Copiado!';">Copiar</button>
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-plus"></i> Novo token</h3></div>
                <form method="POST" action="{{ route('api_token.store') }}">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label>Nome de identificação *</label>
                            <input type="text" name="nome" class="form-control" required maxlength="80" placeholder="Ex.: Integração BI, App da secretaria">
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">Gerar token</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-book"></i> Como usar</h3></div>
                <div class="card-body" style="font-size:.82rem;">
                    <p>Autentique com o cabeçalho:</p>
                    <code>Authorization: Bearer {token}</code>
                    <p class="mt-2 mb-1"><strong>Endpoints (read-only):</strong></p>
                    <ul class="pl-3 mb-0">
                        <li><code>GET /api/v1/alunos</code></li>
                        <li><code>GET /api/v1/alunos/{id}</code></li>
                        <li><code>GET /api/v1/turmas</code></li>
                        <li><code>GET /api/v1/turmas/{id}/alunos</code> (enturmação)</li>
                        <li><code>GET /api/v1/matriculas</code></li>
                        <li><code>GET /api/v1/boletins/{alunoId}</code></li>
                        <li><code>GET /api/v1/mensalidades</code></li>
                    </ul>
                    <p class="mt-2 mb-0 text-muted">Paginação: <code>?per_page=50&page=2</code> · Filtros em matrículas e mensalidades: <code>status</code>, <code>competencia</code>, <code>ano_letivo_id</code>.</p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-list"></i> Tokens emitidos</h3></div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr><th>Nome</th><th>Prefixo</th><th>Criado por</th><th>Último uso</th><th>Situação</th><th style="width:90px;">Ações</th></tr>
                        </thead>
                        <tbody>
                            @forelse($tokens as $token)
                                <tr>
                                    <td>{{ $token->nome }}</td>
                                    <td><code>{{ $token->prefixo }}…</code></td>
                                    <td>{{ $token->user->name ?? '—' }}</td>
                                    <td>{{ $token->ultimo_uso_em?->format('d/m/Y H:i') ?? 'nunca' }}</td>
                                    <td><span class="badge badge-{{ $token->ativo ? 'success' : 'secondary' }}">{{ $token->ativo ? 'Ativo' : 'Revogado' }}</span></td>
                                    <td>
                                        @if($token->ativo)
                                            <form method="POST" action="{{ route('api_token.revogar', $token->id) }}" onsubmit="return confirm('Revogar este token? Integrações que o usam param imediatamente.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-outline-danger" title="Revogar"><i class="fas fa-ban"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Nenhum token criado ainda.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
