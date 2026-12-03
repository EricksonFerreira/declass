@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Lembretes automáticos de mensalidades por portal, e-mail e WhatsApp" :create-url="auth()->user()->hasPermissao('regua_cobranca.create') ? route('regua_cobranca.create') : null" :create-can="'regua_cobranca.create'" />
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
        @include('partials.ux-view-toggle', ['viewKey' => 'regua_cobranca_index_view'])
    </div>

    <div class="card-body p-0 ux-index-body" data-view="cards">
        <div class="ux-cards">
            @forelse($regras as $regra)
                <article class="ux-card">
                    <div class="ux-card__accent"></div>
                    <div class="ux-card__head">
                        <div class="ux-card__avatar"><i class="fas fa-bell"></i></div>
                        <div class="ux-card__head-info">
                            <div class="ux-card__id">dias: {{ $regra->dias }}</div>
                            <div class="ux-card__title">{{ $regra->momento_label }}</div>
                            <div class="ux-card__sub">{{ $regra->canais_label }}</div>
                        </div>
                        <div class="ux-card__badges">
                            @if($regra->ativo)
                                <span class="ux-card__badge ux-card__badge--green">ativa</span>
                            @else
                                <span class="ux-card__badge ux-card__badge--gray">inativa</span>
                            @endif
                        </div>
                    </div>
                    <div class="ux-card__meta">
                        <div class="ux-card__meta-row">
                            <span class="ux-card__meta-label">Lembretes disparados</span>
                            <span class="ux-card__meta-value">{{ $regra->envios_count }}</span>
                        </div>
                    </div>
                    <div class="ux-card__foot">
                        @can('regua_cobranca.edit')
                            <a href="{{ route('regua_cobranca.edit', $regra->id) }}" class="btn btn-xs btn-warning" title="Editar"><i class="fa fa-edit"></i></a>
                        @endcan
                        @can('regua_cobranca.destroy')
                            <x-delete-button :action="route('regua_cobranca.destroy', $regra->id)" titulo="Excluir" mensagem="Remover esta regra da régua?" />
                        @endcan
                    </div>
                </article>
            @empty
                <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                    <i class="fas fa-bell-slash fa-2x mb-2 d-block"></i>
                    Nenhuma regra configurada — sem régua, não há lembretes automáticos.
                </div>
            @endforelse
        </div>

        <div class="ux-table table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Momento do disparo</th>
                        <th>Canais</th>
                        <th class="text-center" title="Lembretes já disparados por esta regra">Envios</th>
                        <th class="text-center">Ativa</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($regras as $regra)
                        <tr>
                            <td>
                                <strong>{{ $regra->momento_label }}</strong>
                                <small class="text-muted d-block">dias: {{ $regra->dias }}</small>
                            </td>
                            <td>{{ $regra->canais_label }}</td>
                            <td class="text-center"><span class="badge badge-secondary">{{ $regra->envios_count }}</span></td>
                            <td class="text-center">
                                @if($regra->ativo)
                                    <span class="badge badge-success">Sim</span>
                                @else
                                    <span class="badge badge-secondary">Não</span>
                                @endif
                            </td>
                            <td class="text-right text-nowrap">
                                @can('regua_cobranca.edit')
                                    <a href="{{ route('regua_cobranca.edit', $regra->id) }}" class="btn btn-xs btn-warning" title="Editar"><i class="fa fa-edit"></i></a>
                                @endcan
                                @can('regua_cobranca.destroy')
                                    <x-delete-button :action="route('regua_cobranca.destroy', $regra->id)" titulo="Excluir" mensagem="Remover esta regra da régua?" />
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                <i class="fas fa-bell-slash fa-2x mb-2 d-block"></i>
                                Nenhuma regra configurada — sem régua, não há lembretes automáticos.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($regras->hasPages())
        <div class="card-footer">{{ $regras->links() }}</div>
    @endif
</div>

<div class="card card-outline card-info">
    <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-info-circle mr-1"></i> Como funciona</h3></div>
    <div class="card-body small text-muted">
        <ol class="pl-3 mb-0">
            <li class="mb-2">Uma vez por dia, o sistema procura mensalidades pendentes cujo vencimento bate com o momento de cada regra.</li>
            <li class="mb-2">Cada regra dispara <strong>uma única vez por mensalidade</strong> — a família não recebe o mesmo lembrete repetido.</li>
            <li class="mb-2">O e-mail vai para os responsáveis cadastrados no aluno (e para a conta do aluno, quando houver).</li>
            <li>Mensalidades pagas ou canceladas não recebem mais lembretes.</li>
        </ol>
    </div>
</div>
@stop

@push('css')
    @include('partials.ux-index-styles')
@endpush
