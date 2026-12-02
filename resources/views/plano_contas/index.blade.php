@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Árvore de receitas e despesas com código hierárquico" :create-url="auth()->user()->hasPermissao('plano_contas.create') ? route('plano_contas.create') : null" :create-can="'plano_contas.create'" />
@stop

@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@push('css')
    @include('partials.ux-index-styles')
@endpush

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
        <div class="flex-grow-1">
            <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
        </div>
        @include('partials.ux-view-toggle', ['viewKey' => 'plano_contas_index_view'])
    </div>

    <div class="card-body p-0 ux-index-body" data-view="cards">
        <div class="ux-cards">
            @forelse($contas as $conta)
                @php
                    $corTipoUx = $conta->tipo === 'receita' ? 'green' : 'red';
                    $corSituacaoUx = $conta->ativo ? 'blue' : 'gray';
                @endphp
                <article class="ux-card">
                    <div class="ux-card__accent"></div>
                    <div class="ux-card__head">
                        <div class="ux-card__avatar text-{{ $conta->tipo === 'receita' ? 'success' : 'danger' }}">
                            <i class="fas fa-{{ $conta->tipo === 'receita' ? 'arrow-up' : 'arrow-down' }}"></i>
                        </div>
                        <div class="ux-card__head-info">
                            <div class="ux-card__id">{{ $conta->codigo }}</div>
                            <div class="ux-card__title">{{ $conta->nome }}</div>
                            <div class="ux-card__sub">{{ $conta->parent ? $conta->parent->rotulo_completo : 'Conta raiz' }}</div>
                        </div>
                        <div class="ux-card__badges">
                            <span class="ux-card__badge ux-card__badge--{{ $corTipoUx }}">{{ $conta->tipo_label }}</span>
                            @if(! $conta->ativo)
                                <span class="ux-card__badge ux-card__badge--gray">Inativa</span>
                            @endif
                            @if(! $conta->analitica)
                                <span class="ux-card__badge ux-card__badge--blue">Grupo</span>
                            @endif
                        </div>
                    </div>
                    <div class="ux-card__meta">
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Natureza</span>
                            <span class="ux-card__meta-value">{{ $conta->analitica ? 'Analítica — recebe lançamentos' : 'Grupo — organiza subcontas' }}</span>
                        </div>
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Situação</span>
                            <span class="ux-card__meta-value">{{ $conta->ativo ? 'Ativa' : 'Inativa' }}</span>
                        </div>
                    </div>
                    <div class="ux-card__foot">
                        @can('plano_contas.update')
                            <a href="{{ route('plano_contas.edit', $conta) }}" class="btn btn-xs btn-warning" title="Editar"><i class="fa fa-edit"></i></a>
                            <form method="POST" action="{{ route('plano_contas.update', $conta) }}" class="d-inline">
                                @csrf @method('PUT')
                                <input type="hidden" name="nome" value="{{ $conta->nome }}">
                                <input type="hidden" name="ativo" value="{{ $conta->ativo ? 0 : 1 }}">
                                <button class="btn btn-xs btn-outline-{{ $conta->ativo ? 'secondary' : 'success' }}" title="{{ $conta->ativo ? 'Inativar' : 'Reativar' }}">
                                    <i class="fas fa-{{ $conta->ativo ? 'ban' : 'check' }}"></i>
                                </button>
                            </form>
                        @endcan
                        @if($conta->analitica)
                            @can('plano_contas.destroy')
                                <x-delete-button :action="route('plano_contas.destroy', $conta)" titulo="Excluir" mensagem="Remover a conta &quot;{{ $conta->rotulo_completo }}&quot;?" />
                            @endcan
                        @endif
                    </div>
                </article>
            @empty
                <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                    <i class="fas fa-sitemap fa-2x mb-2 d-block"></i>
                    Nenhuma conta encontrada.
                </div>
            @endforelse
        </div>

        <div class="ux-table table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Código</th>
                        <th>Conta</th>
                        <th>Tipo</th>
                        <th>Situação</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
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
                                @can('plano_contas.update')
                                    <a href="{{ route('plano_contas.edit', $conta) }}" class="btn btn-sm btn-warning" title="Editar"><i class="fa fa-edit"></i></a>
                                    <form method="POST" action="{{ route('plano_contas.update', $conta) }}" class="d-inline">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="nome" value="{{ $conta->nome }}">
                                        <input type="hidden" name="ativo" value="{{ $conta->ativo ? 0 : 1 }}">
                                        <button class="btn btn-sm btn-outline-{{ $conta->ativo ? 'warning' : 'success' }}" title="{{ $conta->ativo ? 'Inativar' : 'Reativar' }}">
                                            <i class="fas fa-{{ $conta->ativo ? 'ban' : 'check' }}"></i>
                                        </button>
                                    </form>
                                @endcan
                                @if($conta->analitica)
                                    @can('plano_contas.destroy')
                                        <x-delete-button :action="route('plano_contas.destroy', $conta)" titulo="Excluir" mensagem="Remover a conta &quot;{{ $conta->rotulo_completo }}&quot;?" />
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Nenhuma conta encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@stop
