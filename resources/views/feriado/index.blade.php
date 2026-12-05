@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title title="Feriados" subtitle="Dias sem aula ou com registro especial — alimentam o calendário letivo">
        @can('feriado.create')
            <button type="button" class="btn btn-xs btn-primary btn-create-resource" data-abrir-feriado=""><i class="fa fa-plus" style="font-size:10px"></i> Adicionar</button>
        @endcan
    </x-page-title>
@stop

@push('css')
    @include('partials.ux-index-styles')
    <style>
        .fer-index[data-view="calendario"] .ux-cards, .fer-index[data-view="calendario"] .ux-table { display: none; }
        .fer-index[data-view="cards"] .ux-cal, .fer-index[data-view="cards"] .ux-table { display: none; }
        .fer-index[data-view="table"] .ux-cards, .fer-index[data-view="table"] .ux-cal { display: none; }

        .cal-meses { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px; padding: 10px 8px 14px; }
        .cal-mes { border: 1px solid #e2e9f4; border-radius: 12px; overflow: hidden; background: #fff; }
        .cal-mes-tit { font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: #475569; background: #f8fafc; padding: 7px 10px; border-bottom: 1px solid #eef2f7; }
        .cal-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; padding: 8px; }
        .cal-wd { font-size: .6rem; font-weight: 700; color: #94a3b8; text-align: center; }
        .cal-d { font-size: .7rem; text-align: center; padding: 3px 0; border-radius: 5px; color: #64748b; }
        .cal-d.sus { background: #fee2e2; color: #b91c1c; font-weight: 700; cursor: help; }
        .cal-d.aula { background: #dbeafe; color: #1d4ed8; font-weight: 700; cursor: help; }
        .cal-d.hoje { outline: 2px solid #2563eb; outline-offset: -1px; }
        .cal-legend { display: flex; gap: 14px; padding: 0 12px 10px; font-size: .7rem; color: #64748b; }
        .cal-legend span i { margin-right: 4px; }

        .fer-cards.ux-cards { grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px; padding: 8px 6px 12px; }
        .fer-cards .ux-card { border-radius: 12px; box-shadow: 0 1px 4px rgba(11,18,32,.05); }
        .fer-cards .ux-card:hover { transform: none; box-shadow: 0 4px 14px rgba(11,18,32,.10); }
        .fer-cards .ux-card__accent { display: none; }
        .fer-cards .ux-card__head { padding: 9px 11px 7px; gap: 8px; }
        .fer-cards .ux-card__avatar { width: 32px; height: 32px; border-radius: 8px; font-size: .68rem; }
        .fer-cards .ux-card__avatar--passado { background: #e2e8f0; }
        .fer-cards .ux-card__title { font-size: .8rem; white-space: normal; }
        .fer-cards .ux-card__sub { font-size: .68rem; }
        .fer-cards .ux-card__badges { flex-direction: row; align-items: center; flex-wrap: wrap; justify-content: flex-end; }
        .fer-cards .ux-card__badge { font-size: .6rem; padding: 3px 6px; }
        .fer-cards .ux-card__meta { padding: 7px 11px 5px; gap: 5px 10px; }
        .fer-cards .ux-card__meta-label { font-size: .6rem; }
        .fer-cards .ux-card__meta-value { font-size: .74rem; }
        .fer-cards .ux-card__foot { padding: 7px 11px 9px; }
        .fer-cards .ux-card__foot .btn { padding: .15rem .45rem; font-size: .72rem; }
        .fer-cards .ux-card--muted { opacity: .6; }

        /* Dias clicaveis do calendario */
        .cal-add { cursor: pointer; transition: transform .1s, box-shadow .1s; }
        .cal-add:hover { box-shadow: 0 0 0 2px #93c5fd inset; transform: scale(1.12); z-index: 1; position: relative; }

        /* Drawer de cadastro rapido */
        .fer-overlay { position:fixed; inset:0; background:rgba(15,23,42,.45); backdrop-filter:blur(2px); z-index:1040; opacity:0; visibility:hidden; transition:opacity .25s, visibility .25s; }
        .fer-overlay.open { opacity:1; visibility:visible; }
        .fer-drawer { position:fixed; top:0; right:-440px; width:420px; max-width:92vw; height:100vh; height:100dvh; background:#fff; z-index:1050; box-shadow:-8px 0 32px rgba(15,23,42,.14); transition:right .3s cubic-bezier(.32,.72,0,1); display:flex; flex-direction:column; }
        .fer-drawer.open { right:0; }
        .fer-drawer > form { display:flex; flex-direction:column; flex:1 1 auto; min-height:0; }
        .fd-head { display:flex; align-items:center; gap:.6rem; padding:1rem 1.15rem; border-bottom:1px solid #f1f5f9; background:#fbfcfe; flex-shrink:0; }
        .fd-ico { width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:.85rem; background:#fef2f2; color:#ef4444; flex-shrink:0; }
        .fd-t { font-size:.92rem; font-weight:800; color:#0f172a; }
        .fd-s { font-size:.72rem; color:#94a3b8; }
        .fd-close { margin-left:auto; width:30px; height:30px; border-radius:8px; border:1.5px solid #e2e8f0; background:#fff; color:#64748b; display:flex; align-items:center; justify-content:center; cursor:pointer; }
        .fd-close:hover { background:#f1f5f9; color:#0f172a; }
        .fd-body { flex:1 1 auto; min-height:0; overflow-y:auto; padding:1.1rem 1.15rem; }
        .fd-foot { padding:.9rem 1.15rem; border-top:1px solid #f1f5f9; background:#fbfcfe; display:flex; gap:.5rem; justify-content:flex-end; flex-shrink:0; }
        .fd-foot .btn { border-radius:999px; font-weight:700; }
        .fd-hint { display:flex; align-items:flex-start; gap:.45rem; background:#f8fafc; border:1.5px dashed #e2e8f0; border-radius:10px; padding:.55rem .8rem; font-size:.72rem; color:#64748b; margin-bottom:.9rem; }
        .fd-hint i { color:#ef4444; margin-top:.1rem; }
        .fer-drawer .form-control { border-radius:10px; border:1.5px solid #e2e8f0; font-size:.85rem; }
        .fer-drawer .form-control:focus { border-color:#93c5fd; box-shadow:0 0 0 .15rem rgba(59,130,246,.12); }
        .fer-drawer label.fd-lbl { font-size:.78rem; font-weight:700; color:#475569; }
        .fd-data-destaque { display:inline-flex; align-items:center; gap:.4rem; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; border-radius:999px; font-size:.72rem; font-weight:700; padding:2px 10px; margin-left:.4rem; }
    </style>
@endpush

@section('content')
@php
    // mapa dia => feriados que cobrem o dia (para a visao de calendario)
    $porDia = [];
    foreach ($feriados as $f) {
        $fim = $f->periodo_fim->copy();
        for ($d = $f->data_inicio->copy(); $d->lte($fim); $d->addDay()) {
            $porDia[$d->format('Y-m-d')][] = $f;
        }
    }
    $meses = collect(array_keys($porDia))->map(fn ($d) => substr($d, 0, 7))->unique()->sort()->values();
    $hoje = now()->toDateString();
@endphp
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
        <div class="flex-grow-1">
            <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
        </div>
        <div class="ux-view-toggle" id="ferViewToggle">
            <button type="button" class="btn btn-xs btn-outline-secondary active" data-view="calendario"><i class="far fa-calendar-alt mr-1"></i>Calendário</button>
            <button type="button" class="btn btn-xs btn-outline-secondary" data-view="cards"><i class="fas fa-th-large mr-1"></i>Cards</button>
            <button type="button" class="btn btn-xs btn-outline-secondary" data-view="table"><i class="fas fa-table mr-1"></i>Lista</button>
        </div>
    </div>

    <div class="card-body p-0 ux-index-body fer-index" data-view="calendario">
        {{-- Visao calendario --}}
        <div class="ux-cal">
            @if($meses->isEmpty())
                <div class="text-center text-muted py-4">
                    <i class="far fa-calendar-times fa-2x mb-2 d-block"></i>
                    Nenhum feriado cadastrado.
                </div>
            @else
                <div class="cal-legend pt-3">
                    <span><i class="fa fa-square" style="color:#fecaca;"></i>Suspende aulas</span>
                </div>
                <div class="cal-meses">
                    @foreach($meses as $ym)
                        @php
                            $mes = \Carbon\Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
                            $offset = $mes->dayOfWeek;
                        @endphp
                        <div class="cal-mes">
                            <div class="cal-mes-tit">{{ ucfirst($mes->translatedFormat('F')) }} {{ $mes->format('Y') }}</div>
                            <div class="cal-grid">
                                @foreach(['D','S','T','Q','Q','S','S'] as $wd)<span class="cal-wd">{{ $wd }}</span>@endforeach
                                @for($i = 0; $i < $offset; $i++)<span></span>@endfor
                                @for($dia = 1; $dia <= $mes->daysInMonth; $dia++)
                                    @php($key = $mes->format('Y-m-').str_pad($dia, 2, '0', STR_PAD_LEFT))
                                    @php($fs = $porDia[$key] ?? [])
                                    @php($cls = $fs ? (collect($fs)->contains(fn ($f) => $f->suspende_aulas === 'S') ? 'sus' : 'aula') : '')
                                    <span class="cal-d cal-add {{ $cls }} {{ $key === $hoje ? 'hoje' : '' }}" data-date="{{ $key }}"
                                        title="{{ $fs ? collect($fs)->map(fn ($f) => $f->nome)->implode(' · ') : 'Clique para adicionar feriado' }}">{{ $dia }}</span>
                                @endfor
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Visao cards --}}
        <div class="ux-cards fer-cards">
            @forelse($feriados as $f)
                @php($passado = $f->periodo_fim->isPast() && $f->periodo_fim->toDateString() !== $hoje)
                <article class="ux-card {{ $passado ? 'ux-card--muted' : '' }}">
                    <div class="ux-card__accent"></div>
                    <div class="ux-card__head">
                        <div class="ux-card__avatar {{ $passado ? 'ux-card__avatar--passado' : '' }}">{{ $f->data_inicio->format('d') }}</div>
                        <div class="ux-card__head-info">
                            <div class="ux-card__title">{{ $f->nome }}</div>
                            <div class="ux-card__sub">{{ $f->escola->nome ?? 'Toda a rede' }}</div>
                        </div>
                        <div class="ux-card__badges">
                            @if($f->suspende_aulas === 'S')
                                <span class="ux-card__badge ux-card__badge--red">Suspende aulas</span>
                            @else
                                <span class="ux-card__badge ux-card__badge--blue">Aula normal</span>
                            @endif
                        </div>
                    </div>
                    <div class="ux-card__meta">
                        <div class="ux-card__meta-row ux-card__meta-row--full">
                            <span class="ux-card__meta-label">Período</span>
                            <span class="ux-card__meta-value">
                                {{ $f->data_inicio->format('d/m/Y') }}
                                @if($f->data_fim) — {{ $f->data_fim->format('d/m/Y') }} @endif
                            </span>
                        </div>
                    </div>
                    <div class="ux-card__foot">
                        @can('feriado.edit')
                            <a href="{{ route('feriado.edit', $f->id) }}" class="btn btn-xs btn-warning" title="Editar"><i class="fa fa-edit"></i></a>
                        @endcan
                        @can('feriado.destroy')
                            <x-delete-button :action="route('feriado.destroy', $f->id)" titulo="Excluir" mensagem="Excluir o feriado &quot;{{ $f->nome }}&quot;?" />
                        @endcan
                    </div>
                </article>
            @empty
                <div class="text-center text-muted py-4" style="grid-column:1/-1;">
                    <i class="far fa-calendar-times fa-2x mb-2 d-block"></i>
                    Nenhum feriado cadastrado.
                </div>
            @endforelse
        </div>

        {{-- Visao lista (tabela) --}}
        <div class="ux-table table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Data</th>
                        <th>Nome</th>
                        <th>Escola</th>
                        <th>Aulas</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($feriados as $f)
                        <tr class="{{ $f->data_inicio->isPast() ? 'text-muted' : '' }}">
                            <td class="text-nowrap">
                                {{ $f->data_inicio->format('d/m/Y') }}
                                @if($f->data_fim) — {{ $f->data_fim->format('d/m/Y') }} @endif
                            </td>
                            <td class="font-weight-bold">{{ $f->nome }}</td>
                            <td>{{ $f->escola->nome ?? 'Toda a rede' }}</td>
                            <td>
                                @if($f->suspende_aulas === 'S')
                                    <span class="badge badge-danger">Suspensas</span>
                                @else
                                    <span class="badge badge-secondary">Aula normal</span>
                                @endif
                            </td>
                            <td class="text-right">
                                @can('feriado.edit')
                                    <a href="{{ route('feriado.edit', $f->id) }}" class="btn btn-xs btn-warning"><i class="fa fa-edit"></i></a>
                                @endcan
                                @can('feriado.destroy')
                                    <x-delete-button :action="route('feriado.destroy', $f->id)" titulo="Excluir" mensagem="Excluir o feriado &quot;{{ $f->nome }}&quot;?" />
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Nenhum feriado cadastrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@can('feriado.create')
{{-- Drawer: cadastro rapido de feriado --}}
<div class="fer-overlay" id="ferOverlay"></div>
<div class="fer-drawer" id="ferDrawer" aria-hidden="true">
    <div class="fd-head">
        <i class="fd-ico fa fa-calendar-plus"></i>
        <div>
            <div class="fd-t">Novo feriado<span class="fd-data-destaque" id="fdDataDestaque" style="display:none;"></span></div>
            <div class="fd-s">Aparece no calendário letivo das turmas</div>
        </div>
        <button type="button" class="fd-close" data-fechar-feriado><i class="fa fa-times"></i></button>
    </div>
    <form method="POST" action="{{ route('feriado.store') }}">
        @csrf
        <div class="fd-body">
            <div class="fd-hint">
                <i class="fa fa-info-circle"></i>
                <span><strong>Suspende aulas</strong>: o dia aparece como "sem aula" no calendário. <strong>Aula normal</strong>: o dia continua letivo e vira apenas registro.</span>
            </div>
            <div class="form-group">
                <label class="fd-lbl">Nome <span class="text-danger">*</span></label>
                <input name="nome" class="form-control" required maxlength="150" placeholder="Ex.: Carnaval, Tiradentes, Recesso de julho">
            </div>
            <div class="form-group">
                <label class="fd-lbl">Escola</label>
                <select name="escola_id" class="form-control">
                    <option value="">Toda a rede</option>
                    @foreach($escolas as $eid => $enome)
                        <option value="{{ $eid }}">{{ $enome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row">
                <div class="col-6">
                    <div class="form-group">
                        <label class="fd-lbl">Início <span class="text-danger">*</span></label>
                        <input type="date" name="data_inicio" id="fdDataInicio" class="form-control" required>
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group">
                        <label class="fd-lbl">Fim (opcional)</label>
                        <input type="date" name="data_fim" class="form-control">
                    </div>
                </div>
            </div>
            <div class="form-group mb-0">
                <label class="fd-lbl">Aulas neste período <span class="text-danger">*</span></label>
                <select name="suspende_aulas" class="form-control" required>
                    <option value="S">Suspensas (sem aula)</option>
                    <option value="N">Aula normal (só registro)</option>
                </select>
            </div>
        </div>
        <div class="fd-foot">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-fechar-feriado>Cancelar</button>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-check mr-1"></i> Salvar feriado</button>
        </div>
    </form>
</div>
@endcan
@stop

@push('js')
<script>
$(function () {
    var body = document.querySelector('.fer-index');
    var btns = document.querySelectorAll('#ferViewToggle [data-view]');
    function setView(view) {
        if (!body) return;
        body.dataset.view = view;
        btns.forEach(btn => btn.classList.toggle('active', btn.dataset.view === view));
        localStorage.setItem('feriado_index_view', view);
    }
    btns.forEach(btn => btn.addEventListener('click', () => setView(btn.dataset.view)));
    setView(localStorage.getItem('feriado_index_view') || 'calendario');

    // Drawer de cadastro rapido de feriado
    var overlay = document.getElementById('ferOverlay');
    var drawer = document.getElementById('ferDrawer');
    function abrirFeriado(data) {
        if (!drawer) return;
        var input = document.getElementById('fdDataInicio');
        var destaque = document.getElementById('fdDataDestaque');
        input.value = data || '';
        if (data) {
            var p = data.split('-');
            destaque.textContent = p[2] + '/' + p[1] + '/' + p[0];
            destaque.style.display = '';
        } else {
            destaque.style.display = 'none';
        }
        overlay.classList.add('open');
        drawer.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function fecharFeriado() {
        if (!drawer) return;
        overlay.classList.remove('open');
        drawer.classList.remove('open');
        document.body.style.overflow = '';
    }
    document.addEventListener('click', function (e) {
        var dia = e.target.closest('.cal-add');
        if (dia) { abrirFeriado(dia.dataset.date); return; }
        var btnAdd = e.target.closest('[data-abrir-feriado]');
        if (btnAdd) { abrirFeriado(''); return; }
        if (e.target.closest('[data-fechar-feriado]') || e.target.id === 'ferOverlay') { fecharFeriado(); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') fecharFeriado();
    });
});
</script>
@endpush
