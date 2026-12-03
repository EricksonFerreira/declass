@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-page-title :title="$titulo" subtitle="Trilhas de aulas em vídeo atribuídas às turmas" :create-url="auth()->user()->hasPermissao('curso.create') ? route('curso.create') : null" :create-can="'curso.create'" />
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
            <div class="flex-grow-1">
                <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
            </div>
            @include('partials.ux-view-toggle', ['viewKey' => 'curso_index_view'])
        </div>

        <div class="card-body p-0 ux-index-body" data-view="cards">
            <div class="ux-cards">
                @forelse($cursos as $curso)
                    <article class="ux-card">
                        <div class="ux-card__accent"></div>
                        <div class="ux-card__head">
                            <div class="ux-card__avatar"><i class="fas fa-video"></i></div>
                            <div class="ux-card__head-info">
                                <div class="ux-card__id">{{ $curso->aulas_count }} aula(s)</div>
                                <div class="ux-card__title">{{ $curso->nome }}</div>
                                <div class="ux-card__sub">{{ \Illuminate\Support\Str::limit($curso->descricao, 80) ?: 'Sem descrição' }}</div>
                            </div>
                            <div class="ux-card__badges">
                                @if($curso->turmas->isNotEmpty())
                                    <span class="ux-card__badge ux-card__badge--green">visível no portal</span>
                                @else
                                    <span class="ux-card__badge ux-card__badge--amber">sem turma</span>
                                @endif
                            </div>
                        </div>
                        <div class="ux-card__meta">
                            <div class="ux-card__meta-row">
                                <span class="ux-card__meta-label">Turmas</span>
                                <span class="ux-card__meta-value">
                                    @if($curso->turmas->isNotEmpty())
                                        {{ $curso->turmas->take(3)->pluck('nome')->implode(', ') }}{{ $curso->turmas->count() > 3 ? ' +'.($curso->turmas->count() - 3) : '' }}
                                    @else
                                        invisível no portal
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="ux-card__foot">
                            @can('curso.show')
                                <a href="{{ route('curso.show', $curso) }}" class="btn btn-xs btn-outline-primary"><i class="fas fa-edit mr-1"></i> Gerenciar trilha</a>
                            @endcan
                            @can('curso.destroy')
                                <x-delete-button :action="route('curso.destroy', $curso)" titulo="Excluir" mensagem="Excluir o curso &quot;{{ $curso->nome }}&quot; e suas aulas?" />
                            @endcan
                        </div>
                    </article>
                @empty
                    <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                        <i class="fas fa-video fa-2x mb-2 d-block"></i>
                        Nenhum curso encontrado.
                    </div>
                @endforelse
            </div>

            <div class="ux-table table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Curso</th>
                            <th>Aulas</th>
                            <th>Turmas</th>
                            <th>Portal</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cursos as $curso)
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $curso->nome }}</div>
                                    <small class="text-muted">{{ \Illuminate\Support\Str::limit($curso->descricao, 60) }}</small>
                                </td>
                                <td>{{ $curso->aulas_count }}</td>
                                <td>
                                    @foreach($curso->turmas->take(3) as $turma)
                                        <span class="badge badge-secondary">{{ $turma->nome }}</span>
                                    @endforeach
                                    @if($curso->turmas->count() > 3)
                                        <span class="text-muted small">+{{ $curso->turmas->count() - 3 }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($curso->turmas->isNotEmpty())
                                        <span class="badge badge-success">visível</span>
                                    @else
                                        <span class="badge badge-warning">invisível</span>
                                    @endif
                                </td>
                                <td class="text-right text-nowrap">
                                    @can('curso.show')
                                        <a href="{{ route('curso.show', $curso) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                    @endcan
                                    @can('curso.destroy')
                                        <x-delete-button :action="route('curso.destroy', $curso)" titulo="Excluir" mensagem="Excluir o curso &quot;{{ $curso->nome }}&quot; e suas aulas?" />
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Nenhum curso encontrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($cursos->hasPages())
            <div class="card-footer">{{ $cursos->links() }}</div>
        @endif
    </div>
@stop

@push('css')
    @include('partials.ux-index-styles')
@endpush
