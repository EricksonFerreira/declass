@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card card-outline card-primary collapsed-card">
        <div class="card-header">
            <h3 class="card-title font-weight-bold"><i class="fas fa-plus mr-1"></i> Nova conta</h3>
            <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('plano_contas.store') }}" class="form-inline flex-wrap" style="gap:.75rem">
                @csrf
                <input type="text" name="nome" class="form-control" required maxlength="120" placeholder="Nome da conta (ex.: Mensalidades)">
                <select name="parent_id" class="form-control">
                    <option value="">Conta raiz</option>
                    @foreach($pais as $pai)
                        <option value="{{ $pai->id }}">{{ $pai->rotulo_completo }}</option>
                    @endforeach
                </select>
                <select name="tipo" class="form-control">
                    <option value="receita">Receita</option>
                    <option value="despesa">Despesa</option>
                </select>
                <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Criar</button>
            </form>
            <small class="text-muted d-block mt-2">O código é gerado automaticamente a partir do pai (ex.: pai <code>1</code> → filhos <code>1.1</code>, <code>1.2</code>…). Conta filha herda o tipo do pai.</small>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-striped mb-0">
                <thead><tr><th>Código</th><th>Conta</th><th>Tipo</th><th>Situação</th><th class="text-right">Ações</th></tr></thead>
                <tbody>
                    @forelse($contas as $conta)
                        <tr>
                            <td><code>{{ $conta->codigo }}</code></td>
                            <td style="padding-left: {{ 0.75 + $conta->nivel * 1.5 }}rem">
                                {{ $conta->nome }}
                                @if(! $conta->analitica)
                                    <span class="badge badge-secondary">grupo</span>
                                @endif
                            </td>
                            <td><span class="badge badge-{{ $conta->tipo === 'receita' ? 'success' : 'danger' }}">{{ $conta->tipo_label }}</span></td>
                            <td>
                                @if($conta->ativo)
                                    <span class="badge badge-success">ativa</span>
                                @else
                                    <span class="badge badge-secondary">inativa</span>
                                @endif
                            </td>
                            <td class="text-right text-nowrap">
                                <form method="POST" action="{{ route('plano_contas.update', $conta) }}" class="d-inline">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="nome" value="{{ $conta->nome }}">
                                    <input type="hidden" name="ativo" value="{{ $conta->ativo ? 0 : 1 }}">
                                    <button class="btn btn-sm btn-outline-{{ $conta->ativo ? 'warning' : 'success' }}" title="{{ $conta->ativo ? 'Inativar' : 'Reativar' }}">
                                        <i class="fas fa-{{ $conta->ativo ? 'ban' : 'check' }}"></i>
                                    </button>
                                </form>
                                @if($conta->analitica)
                                    <form method="POST" action="{{ route('plano_contas.destroy', $conta) }}" class="d-inline" onsubmit="return confirm('Remover esta conta?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Nenhuma conta criada — comece pelas raízes (ex.: 1 Receitas, 2 Despesas).</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop
