@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Acordos de dívidas com novo parcelamento" />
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
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Aluno</th>
                        <th class="text-right">Dívida original</th>
                        <th class="text-right">Total do acordo</th>
                        <th>Parcelas</th>
                        <th>1º vencimento</th>
                        <th>Situação</th>
                        <th>Criado em</th>
                        <th class="text-right"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($renegociacoes as $r)
                        @php
                            $pagas = $r->itensNovos->filter(fn ($i) => $i->mensalidade?->status === 'paga')->count();
                            $corSituacao = ['ativa' => 'warning', 'quitada' => 'success', 'cancelada' => 'secondary'][$r->situacao] ?? 'secondary';
                        @endphp
                        <tr>
                            <td>{{ $r->id }}</td>
                            <td>
                                <strong>{{ $r->matricula->aluno->pessoa->nome ?? '—' }}</strong>
                                @if($r->observacao)
                                    <small class="text-muted d-block" title="{{ $r->observacao }}">{{ \Illuminate\Support\Str::limit($r->observacao, 60) }}</small>
                                @endif
                            </td>
                            <td class="text-right">
                                R$ {{ number_format($r->valor_original, 2, ',', '.') }}
                                @if($r->desconto > 0)
                                    <small class="text-success d-block">desc. R$ {{ number_format($r->desconto, 2, ',', '.') }}</small>
                                @endif
                                @if($r->acrescimo > 0)
                                    <small class="text-danger d-block">acrésc. R$ {{ number_format($r->acrescimo, 2, ',', '.') }}</small>
                                @endif
                            </td>
                            <td class="text-right font-weight-bold">R$ {{ number_format($r->valor_total, 2, ',', '.') }}</td>
                            <td>{{ $pagas }}/{{ $r->parcelas }} pagas</td>
                            <td>{{ $r->primeiro_vencimento->format('d/m/Y') }}</td>
                            <td><span class="badge badge-{{ $corSituacao }}">{{ $r->situacao_label }}</span></td>
                            <td>{{ $r->created_at->format('d/m/Y') }}</td>
                            <td class="text-right">
                                @if($r->situacao === 'ativa')
                                    @can('renegociacao.cancelar')
                                        <form method="POST" action="{{ route('renegociacao.cancelar', $r->id) }}" class="d-inline"
                                              onsubmit="return confirm('Cancelar o acordo #{{ $r->id }}? As mensalidades originais voltam a ficar em aberto.');">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-danger" title="Cancelar acordo"><i class="fa fa-undo"></i> Cancelar</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="fas fa-handshake fa-2x mb-2 d-block"></i>
                                Nenhuma renegociação registrada. Para criar um acordo, filtre o aluno em Mensalidades e clique em "Renegociar" no extrato.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($renegociacoes->hasPages())
        <div class="card-footer">{{ $renegociacoes->links() }}</div>
    @endif
</div>
@stop
