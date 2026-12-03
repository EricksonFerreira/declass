@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-page-title :title="$titulo" subtitle="Catálogo de competências e habilidades avaliadas por aluno" :create-url="auth()->user()->hasPermissao('competencia.create') ? route('competencia.create') : null" :create-can="'competencia.create'" />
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
            @include('partials.ux-view-toggle', ['viewKey' => 'competencia_index_view'])
        </div>

        <div class="card-body p-0 ux-index-body" data-view="cards">
            <div class="ux-cards">
                @forelse($competencias as $competencia)
                    <article class="ux-card">
                        <div class="ux-card__accent"></div>
                        <div class="ux-card__head">
                            <div class="ux-card__avatar"><i class="fas fa-star-half-alt"></i></div>
                            <div class="ux-card__head-info">
                                <div class="ux-card__id">{{ $competencia->codigo ?? 'sem código' }}</div>
                                <div class="ux-card__title">{{ \Illuminate\Support\Str::limit($competencia->descricao, 90) }}</div>
                                <div class="ux-card__sub">{{ $competencia->disciplina->nome ?? 'Todas as disciplinas' }}</div>
                            </div>
                            <div class="ux-card__badges">
                                @if($competencia->etapa)
                                    <span class="ux-card__badge ux-card__badge--blue">{{ $competencia->etapa->nome }}</span>
                                @else
                                    <span class="ux-card__badge ux-card__badge--gray">todas as etapas</span>
                                @endif
                            </div>
                        </div>
                        <div class="ux-card__foot">
                            @can('competencia.destroy')
                                <x-delete-button :action="route('competencia.destroy', $competencia)" titulo="Excluir" mensagem="Remover a competência &quot;{{ \Illuminate\Support\Str::limit($competencia->descricao, 60) }}&quot;?" />
                            @endcan
                        </div>
                    </article>
                @empty
                    <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                        <i class="fas fa-star-half-alt fa-2x mb-2 d-block"></i>
                        Nenhuma competência encontrada.
                    </div>
                @endforelse
            </div>

            <div class="ux-table table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Código</th>
                            <th>Descrição</th>
                            <th>Disciplina</th>
                            <th>Etapa</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($competencias as $competencia)
                            <tr>
                                <td><code>{{ $competencia->codigo ?? '—' }}</code></td>
                                <td>{{ $competencia->descricao }}</td>
                                <td>{{ $competencia->disciplina->nome ?? 'Todas' }}</td>
                                <td>{{ $competencia->etapa->nome ?? 'Todas' }}</td>
                                <td class="text-right">
                                    @can('competencia.destroy')
                                        <x-delete-button :action="route('competencia.destroy', $competencia)" titulo="Excluir" mensagem="Remover esta competência?" />
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Nenhuma competência encontrada.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($competencias->hasPages())
            <div class="card-footer">{{ $competencias->links() }}</div>
        @endif
    </div>

    <div class="alert alert-info">
        <i class="fas fa-info-circle mr-1"></i> A avaliação dos alunos é feita na tela do aluno — acesse o boletim do aluno e clique em <strong>Competências</strong>. Níveis: {{ implode(', ', $niveis) }}.
    </div>
@stop

@push('css')
    @include('partials.ux-index-styles')
@endpush
