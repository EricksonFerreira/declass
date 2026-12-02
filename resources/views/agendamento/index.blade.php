@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Horários de atendimento abertos para as famílias reservarem pelo portal">
        @if($podeAbrirSlot)
            <button type="button" class="btn btn-xs btn-success" data-toggle="modal" data-target="#modalAbrirSlot">
                <i class="fa fa-plus" style="font-size:10px"></i> Abrir horário
            </button>
        @endif
    </x-page-title>
@stop

@section('content')
@php
    $estadoEstilos = [
        'livre'   => ['cor' => '#16a34a', 'fundo' => '#e8f7ee', 'texto' => '#166534'],
        'parcial' => ['cor' => '#d97706', 'fundo' => '#fef3c7', 'texto' => '#92400e'],
        'lotado'  => ['cor' => '#2563eb', 'fundo' => '#dbeafe', 'texto' => '#1e40af'],
        'passado' => ['cor' => '#6b7280', 'fundo' => '#f3f4f6', 'texto' => '#4b5563'],
    ];
    $estilo = fn ($estado) => $estadoEstilos[$estado] ?? $estadoEstilos['livre'];
    $diasSemana = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
@endphp

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
        <div class="btn-group">
            <a href="{{ route('agendamento.index', ['mes' => $mesAnterior]) }}" class="btn btn-sm btn-outline-secondary ag-nav-mes"><i class="fa fa-chevron-left"></i></a>
            <a href="{{ route('agendamento.index', ['mes' => $mesAtual]) }}" class="btn btn-sm btn-outline-secondary ag-nav-mes {{ $ehMesAtual ? 'disabled' : '' }}">Hoje</a>
            <a href="{{ route('agendamento.index', ['mes' => $mesProximo]) }}" class="btn btn-sm btn-outline-secondary ag-nav-mes"><i class="fa fa-chevron-right"></i></a>
        </div>
        <h5 class="mb-0 font-weight-bold">{{ $mesCarbon->locale('pt_BR')->translatedFormat('F \d\e Y') }}</h5>
        <div class="flex-grow-1">
            <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
        </div>
    </div>
</div>

<ul class="nav nav-tabs nav-tabs-app" id="agendaTabs" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" data-toggle="tab" href="#tab-calendario" role="tab"><i class="fas fa-calendar-alt mr-1"></i> Calendário</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#tab-lista" role="tab"><i class="fas fa-list-ul mr-1"></i> Lista <span class="badge badge-light border ml-1">{{ $slotsJson->count() }}</span></a>
    </li>
</ul>

<div class="tab-content pt-3">
<div class="tab-pane fade show active" id="tab-calendario" role="tabpanel">
<div class="card">
    <div class="card-body p-2 p-md-3">
        <div class="agenda-cal">
            @foreach($diasSemana as $ds)
                <div class="cal-head">{{ $ds }}</div>
            @endforeach
            @foreach($semanas as $semana)
                @foreach($semana as $dia)
                    <div class="cal-cell {{ $dia['do_mes'] ? '' : 'cal-fora' }} {{ $dia['data']->isToday() ? 'cal-hoje' : '' }}">
                        <div class="cal-num {{ $dia['data']->isToday() ? 'hoje' : '' }}">{{ $dia['data']->day }}</div>
                        @foreach($dia['slots']->take(3) as $slot)
                            @php $est = $estilo($slot['estado']); @endphp
                            <a href="#" class="cal-evt" data-slot="{{ $slot['id'] }}"
                                style="background: {{ $est['fundo'] }}; border-left-color: {{ $est['cor'] }}; color: {{ $est['texto'] }}"
                                title="{{ $slot['hora'] }} — {{ $slot['vagasLivres'] }} de {{ $slot['vagas'] }} vaga(s) livre(s)">
                                <i class="fas fa-clock"></i>
                                {{ $slot['hora'] }} <span class="font-weight-bold">{{ $slot['vagasLivres'] }}/{{ $slot['vagas'] }}</span>
                            </a>
                        @endforeach
                        @if($dia['slots']->count() > 3)
                            <a href="#" class="cal-mais"
                                data-dia="{{ $dia['slots']->first()['dataLonga'] }}"
                                data-slots="{{ $dia['slots']->pluck('id')->implode(',') }}">
                                +{{ $dia['slots']->count() - 3 }} mais
                            </a>
                        @endif
                    </div>
                @endforeach
            @endforeach
        </div>
        <div class="d-flex flex-wrap mt-3 px-1" style="gap:1rem;">
            <small class="text-muted"><span class="ag-legenda" style="background:#e8f7ee;border-left-color:#16a34a;"></span> com vagas</small>
            <small class="text-muted"><span class="ag-legenda" style="background:#fef3c7;border-left-color:#d97706;"></span> parcialmente reservado</small>
            <small class="text-muted"><span class="ag-legenda" style="background:#dbeafe;border-left-color:#2563eb;"></span> lotado</small>
            <small class="text-muted"><span class="ag-legenda" style="background:#f3f4f6;border-left-color:#6b7280;"></span> passado</small>
        </div>
    </div>
</div>
</div>

<div class="tab-pane fade" id="tab-lista" role="tabpanel">
<div class="card">
    <div class="card-body">
        @forelse($slotsPorDia as $dia => $slotsDoDia)
            @php $dataDia = \Carbon\Carbon::parse($dia); @endphp
            <div class="d-flex align-items-center mb-2 mt-3">
                <span class="badge badge-dark p-2">{{ $dataDia->format('d/m/Y') }}</span>
                <span class="ml-2 text-muted small">{{ $dataDia->locale('pt_BR')->translatedFormat('l') }}</span>
                @if($dataDia->isToday())
                    <span class="badge badge-success ml-2">Hoje</span>
                @endif
            </div>
            <div class="list-group mb-3">
                @foreach($slotsDoDia as $slot)
                    @php $est = $estilo($slot['estado']); @endphp
                    <div class="list-group-item" style="border-left: 4px solid {{ $est['cor'] }};">
                        <div class="d-flex align-items-start flex-wrap" style="gap:.5rem;">
                            <div class="flex-grow-1">
                                <div>
                                    <strong><i class="far fa-clock mr-1"></i>{{ $slot['hora'] }}</strong>
                                    <span class="text-muted small ml-1">{{ $slot['duracao'] }} min · {{ $slot['atendente'] }}</span>
                                    <span class="ux-card__badge ux-card__badge--{{ $slot['estado'] === 'livre' ? 'green' : ($slot['estado'] === 'parcial' ? 'amber' : ($slot['estado'] === 'lotado' ? 'blue' : 'gray')) }} ml-1">
                                        {{ $slot['vagasLivres'] }} de {{ $slot['vagas'] }} vaga(s) livre(s)
                                    </span>
                                </div>
                                @if($slot['agendamentos']->isNotEmpty())
                                    <div class="table-responsive mt-2">
                                        <table class="table table-sm mb-0">
                                            <thead><tr><th>Responsável</th><th>Aluno</th><th>Assunto</th><th>Status</th><th class="text-right">Ações</th></tr></thead>
                                            <tbody>
                                                @foreach($slot['agendamentos'] as $agendamento)
                                                    <tr class="{{ $agendamento['status'] === 'cancelado' ? 'text-muted' : '' }}">
                                                        <td>{{ $agendamento['responsavel'] }}</td>
                                                        <td>{{ $agendamento['aluno'] }}</td>
                                                        <td>{{ $agendamento['assunto'] }}</td>
                                                        <td><span class="ux-card__badge ux-card__badge--{{ $agendamento['statusCor'] }}">{{ $agendamento['statusLabel'] }}</span></td>
                                                        <td class="text-right text-nowrap">
                                                            @if($agendamento['realizadoUrl'])
                                                                <form method="POST" action="{{ $agendamento['realizadoUrl'] }}" class="d-inline">
                                                                    @csrf
                                                                    <button class="btn btn-xs btn-outline-success" title="Marcar como realizado"><i class="fas fa-check mr-1"></i> Realizado</button>
                                                                </form>
                                                            @endif
                                                            @if($agendamento['cancelarUrl'])
                                                                <form method="POST" action="{{ $agendamento['cancelarUrl'] }}" class="d-inline" onsubmit="return confirm('Cancelar este agendamento? A vaga será liberada.')">
                                                                    @csrf
                                                                    <button class="btn btn-xs btn-outline-danger" title="Cancelar agendamento"><i class="fas fa-times"></i></button>
                                                                </form>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <small class="text-muted d-block mt-1">Nenhuma reserva ainda — as famílias veem este horário no portal.</small>
                                @endif
                            </div>
                            <div class="text-right">
                                @if($slot['destroyUrl'])
                                    <form method="POST" action="{{ $slot['destroyUrl'] }}" onsubmit="return confirm('Remover este horário?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-xs btn-outline-secondary" title="Remover horário"><i class="fas fa-trash"></i></button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <div class="text-center text-muted py-5">
                <i class="fas fa-calendar-alt fa-3x mb-3 d-block"></i>
                Nenhum horário neste mês{{ count($itensFiltered ?? []) ? ' com os filtros aplicados' : '' }} — abra o primeiro pelo botão acima.
            </div>
        @endforelse
    </div>
</div>
</div>
</div>

{{-- Modal de detalhe do slot --}}
<div class="modal fade" id="modalSlot" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content evt-modal">
            <div class="evt-topo">
                <span class="evt-icone"><i class="fas fa-clock"></i></span>
                <button type="button" class="evt-fechar" data-dismiss="modal" aria-label="Fechar">&times;</button>
                <span class="badge evt-badge"></span>
                <h5 class="evt-titulo"></h5>
            </div>
            <div class="modal-body evt-corpo">
                <div class="evt-detalhe">
                    <div class="evt-linha m-data"><i class="far fa-calendar-alt"></i><span></span></div>
                    <div class="evt-linha m-hora"><i class="far fa-clock"></i><span></span></div>
                    <div class="evt-linha m-atendente"><i class="fas fa-user"></i><span></span></div>
                    <div class="evt-linha m-vagas"><i class="fas fa-users"></i><span></span></div>
                    <div class="ag-reservas mt-3"></div>
                </div>
                <div class="evt-dia-lista"></div>
            </div>
            <div class="modal-footer evt-rodape">
                <button type="button" class="btn btn-sm btn-outline-secondary evt-voltar">
                    <i class="fas fa-arrow-left mr-1"></i> Voltar ao dia
                </button>
                <form method="POST" class="ag-remover-form d-inline" onsubmit="return confirm('Remover este horário?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash mr-1"></i> Remover horário</button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Modal de abertura de horário --}}
<div class="modal fade" id="modalAbrirSlot" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('agendamento.slots.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-plus mr-1 text-success"></i> Abrir horário de atendimento</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="text-xs">Data</label>
                        <input type="date" name="data" class="form-control" required min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}">
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label class="text-xs">Hora de início</label>
                            <input type="time" name="hora_inicio" class="form-control" required>
                        </div>
                        <div class="col-6 form-group">
                            <label class="text-xs">Duração</label>
                            <select name="duracao_min" class="form-control">
                                <option value="20">20 min</option>
                                <option value="30" selected>30 min</option>
                                <option value="45">45 min</option>
                                <option value="60">1 hora</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group mb-1">
                        <label class="text-xs">Vagas neste horário</label>
                        <select name="vagas" class="form-control">
                            <option value="1">1 vaga — atendimento individual</option>
                            <option value="2">2 vagas</option>
                            <option value="3">3 vagas</option>
                        </select>
                    </div>
                    <small class="text-muted">A família reserva pelo portal. Você atende e dá baixa como realizado aqui.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Fechar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1"></i> Abrir horário</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    $(function () {
        var hash = window.location.hash;
        var link = hash ? $('#agendaTabs a[href="' + hash + '"]') : $();
        if (!link.length) {
            link = $('#agendaTabs a[href="#tab-calendario"]');
        }
        link.tab('show');

        $('#agendaTabs a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            history.replaceState(null, '', e.target.hash);
            $('.ag-nav-mes').each(function () {
                this.href = this.href.split('#')[0] + e.target.hash;
            });
        });

        var SLOTS = @json($slotsJson);
        var CSRF = @json(csrf_token());
        var $modal = $('#modalSlot');
        var ultimoDia = null;

        function linha(seletor, texto) {
            $modal.find(seletor).toggle(!!texto).find('span').first().text(texto || '');
        }

        function formAcao(url, rotulo, icone, classe, confirmacao) {
            if (!url) return '';
            var conf = confirmacao ? ' onsubmit="return confirm(\'' + confirmacao + '\')"' : '';
            return '<form method="POST" action="' + url + '" class="d-inline"' + conf + '>' +
                '<input type="hidden" name="_token" value="' + CSRF + '">' +
                '<button class="btn btn-xs ' + classe + '"><i class="fas ' + icone + '"></i> ' + rotulo + '</button>' +
                '</form>';
        }

        function badgeAg(statusCor, statusLabel) {
            return '<span class="ux-card__badge ux-card__badge--' + statusCor + '">' + statusLabel + '</span>';
        }

        function abrirSlot(id, voltar) {
            var slot = SLOTS[id];
            if (!slot) return;
            $modal.find('.evt-modal').css('--evt-cor', '#2563eb').css('--evt-fundo', '#dbeafe');
            $modal.find('.evt-icone i').attr('class', 'fas fa-clock');
            $modal.find('.evt-badge').text(slot.vagasLivres + ' de ' + slot.vagas + ' vaga(s) livre(s)').css('background', '#2563eb');
            $modal.find('.evt-titulo').text(slot.data + ' às ' + slot.hora);
            linha('.m-data', slot.dataLonga);
            linha('.m-hora', slot.hora + ' — ' + slot.duracao + ' minutos');
            linha('.m-atendente', slot.atendente);
            linha('.m-vagas', slot.reservadas + ' reserva(s) · ' + slot.vagasLivres + ' vaga(s) livre(s) de ' + slot.vagas);

            var lista = $modal.find('.ag-reservas').empty();
            if (slot.agendamentos.length) {
                lista.append('<h6 class="text-xs text-secondary font-weight-bold text-uppercase mb-2">Reservas</h6>');
                slot.agendamentos.forEach(function (ag) {
                    var cancelado = ag.status === 'cancelado';
                    var linhaAg = $('<div class="ag-reserva"></div>').toggleClass('ag-cancelado', cancelado);
                    var acoes = formAcao(ag.realizadoUrl, 'Realizado', 'fa-check', 'btn-outline-success') +
                        formAcao(ag.cancelarUrl, '', 'fa-times', 'btn-outline-danger', 'Cancelar este agendamento? A vaga será liberada.');
                    linhaAg.append(
                        '<div class="d-flex align-items-center flex-wrap" style="gap:.4rem;">' +
                        '<div class="flex-grow-1"><strong>' + $('<div>').text(ag.responsavel).html() + '</strong>' +
                        '<span class="text-muted small"> · ' + $('<div>').text(ag.aluno).html() + '</span>' +
                        (ag.assunto ? '<div class="small text-muted">' + $('<div>').text(ag.assunto).html() + '</div>' : '') +
                        '</div>' +
                        badgeAg(ag.statusCor, ag.statusLabel) +
                        '<span class="text-nowrap">' + acoes + '</span>' +
                        '</div>'
                    );
                    lista.append(linhaAg);
                });
            } else {
                lista.append('<div class="text-muted small"><i class="fas fa-info-circle mr-1"></i> Nenhuma reserva ainda — as famílias veem este horário no portal.</div>');
            }

            var formRemover = $modal.find('.ag-remover-form');
            if (slot.destroyUrl) {
                formRemover.attr('action', slot.destroyUrl).show();
            } else {
                formRemover.hide();
            }

            $modal.find('.evt-detalhe').show();
            $modal.find('.evt-dia-lista').hide().empty();
            $modal.find('.evt-voltar').toggle(!!voltar);
            if (!$modal.hasClass('show')) $modal.modal('show');
        }

        function abrirDia(rotulo, ids) {
            ultimoDia = { rotulo: rotulo, ids: ids };
            $modal.find('.evt-modal').css('--evt-cor', '#2563eb').css('--evt-fundo', '#dbeafe');
            $modal.find('.evt-icone i').attr('class', 'fas fa-calendar-day');
            $modal.find('.evt-badge').text(ids.length + (ids.length > 1 ? ' horários' : ' horário')).css('background', '#2563eb');
            $modal.find('.evt-titulo').text(rotulo);
            var lista = $modal.find('.evt-dia-lista').empty();
            ids.forEach(function (id) {
                var slot = SLOTS[id];
                if (!slot) return;
                $('<a href="#" class="dia-evt">')
                    .attr('data-slot', id)
                    .css({ background: '#f3f6fb', 'border-left-color': '#2563eb' })
                    .append($('<i class="fas fa-clock">').css('color', '#2563eb'))
                    .append($('<span>').text(slot.hora + ' — ' + slot.vagasLivres + ' de ' + slot.vagas + ' vaga(s) livre(s) · ' + slot.atendente))
                    .appendTo(lista);
            });
            $modal.find('.evt-detalhe').hide();
            $modal.find('.ag-remover-form').hide();
            lista.show();
            $modal.modal('show');
        }

        $('.agenda-cal').on('click', 'a.cal-evt', function (e) {
            e.preventDefault();
            ultimoDia = null;
            abrirSlot($(this).data('slot'), false);
        });
        $('.agenda-cal').on('click', 'a.cal-mais', function (e) {
            e.preventDefault();
            abrirDia($(this).data('dia'), String($(this).data('slots')).split(','));
        });
        $modal.on('click', '.dia-evt', function (e) {
            e.preventDefault();
            abrirSlot($(this).data('slot'), true);
        });
        $modal.on('click', '.evt-voltar', function () {
            if (ultimoDia) abrirDia(ultimoDia.rotulo, ultimoDia.ids);
        });
    });
</script>
@stop

@push('css')
<style>
    .ag-nav-mes.disabled { pointer-events: none; opacity: .65; }

    .agenda-cal {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 1px;
        background: #dee2e6;
        border: 1px solid #dee2e6;
        border-radius: .4rem;
        overflow: hidden;
    }
    .cal-head {
        background: #f1f3f5;
        text-align: center;
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: #6c757d;
        padding: .45rem .25rem;
    }
    .cal-cell { background: #fff; min-height: 104px; padding: .3rem .35rem; }
    .cal-cell.cal-fora { background: #f8f9fa; }
    .cal-cell.cal-fora .cal-num { color: #c3c8cd; }
    .cal-cell.cal-hoje { background: #f0f7ff; box-shadow: inset 0 0 0 2px #007bff; }
    .cal-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        font-size: .78rem;
        font-weight: 700;
        color: #495057;
    }
    .cal-num.hoje { background: #007bff; color: #fff; }
    .cal-evt {
        display: block;
        margin-top: 2px;
        padding: 1px 5px;
        font-size: 11px;
        line-height: 1.45;
        border-radius: 3px;
        border-left: 3px solid transparent;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .cal-evt:hover { filter: brightness(.94); text-decoration: none; }
    .cal-mais { display: block; margin-top: 2px; padding-left: 5px; font-size: 10px; color: #6c757d; }

    .ag-legenda {
        display: inline-block;
        width: 14px;
        height: 10px;
        border-radius: 2px;
        border-left: 3px solid transparent;
        margin-right: 4px;
        vertical-align: middle;
    }

    .evt-modal { --evt-cor: #2563eb; --evt-fundo: #dbeafe; border: 0; border-radius: .9rem; overflow: hidden; box-shadow: 0 12px 40px rgba(0, 0, 0, .22); }
    .evt-topo { position: relative; background: var(--evt-fundo); padding: 1.35rem 1.35rem 1.05rem; transition: background .2s; }
    .evt-icone {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: var(--evt-cor);
        color: #fff;
        font-size: 1.35rem;
        box-shadow: 0 4px 10px rgba(0, 0, 0, .18);
        margin-bottom: .65rem;
    }
    .evt-badge { font-size: .68rem; letter-spacing: .06em; text-transform: uppercase; padding: .35em .7em; color: #fff; margin-right: .3rem; }
    .evt-titulo { margin: .45rem 0 0; font-weight: 800; color: #212529; line-height: 1.25; padding-right: 1.5rem; }
    .evt-fechar {
        position: absolute;
        top: .7rem;
        right: .9rem;
        border: 0;
        background: rgba(255, 255, 255, .55);
        width: 30px;
        height: 30px;
        border-radius: 50%;
        font-size: 1.25rem;
        line-height: 1;
        color: #343a40;
    }
    .evt-fechar:hover { background: rgba(255, 255, 255, .85); }
    .evt-corpo { padding: 1.1rem 1.35rem 1.25rem; }
    .evt-linha { display: flex; align-items: baseline; gap: .6rem; padding: .3rem 0; font-size: .9rem; color: #343a40; }
    .evt-linha i { width: 16px; text-align: center; color: var(--evt-cor); flex: none; }
    .evt-rodape { padding: .7rem 1.35rem; border-top: 1px solid #eef1f4; }
    .dia-evt {
        display: flex;
        align-items: center;
        gap: .6rem;
        padding: .55rem .75rem;
        border-radius: .45rem;
        border-left: 4px solid transparent;
        margin-bottom: .45rem;
        font-size: .88rem;
        font-weight: 600;
        color: #343a40;
    }
    .dia-evt:last-child { margin-bottom: 0; }
    .dia-evt:hover { filter: brightness(.95); text-decoration: none; color: #212529; }
    .dia-evt i { width: 15px; text-align: center; flex: none; }
    .dia-evt span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .ag-reserva {
        border: 1px solid #edf0f3;
        border-radius: .5rem;
        padding: .55rem .75rem;
        margin-bottom: .45rem;
        background: #fafbfc;
    }
    .ag-reserva.ag-cancelado { opacity: .6; }
    .ag-reserva.ag-cancelado strong { text-decoration: line-through; }

    @media (max-width: 575.98px) {
        .cal-cell { min-height: 62px; }
        .cal-evt { font-size: 10px; }
        .cal-evt { padding: 2px 4px; min-height: 8px; border-radius: 4px; margin-bottom: 2px; }
        .cal-evt span, .cal-evt i { display: none; }
        .cal-head { font-size: .68rem; }
        .cal-mais { font-size: 9px; }
    }
</style>
@endpush
