@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="isset($evento) ? 'Editar Evento' : 'Novo Evento'" />
@stop

@push('css')
<link rel="stylesheet" href="{{ asset('css/wizard-steps.css') }}">
<style>
    .uf-card { background: #fff; border: 1px solid #e8edf5; border-radius: 16px; box-shadow: 0 1px 3px rgba(15,23,42,.05); margin-bottom: 1rem; overflow: hidden; }
    .uf-head { display: flex; align-items: center; gap: .6rem; padding: .85rem 1.15rem; border-bottom: 1px solid #f1f5f9; background: #fbfcfe; }
    .uf-head i { width: 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: .78rem; flex-shrink: 0; }
    .uf-head .uf-t { font-size: .86rem; font-weight: 800; color: #0f172a; }
    .uf-head .uf-s { font-size: .72rem; color: #94a3b8; }
    .uf-ic--blue { background: #eff6ff; color: #3b82f6; }
    .uf-ic--green { background: #f0fdf4; color: #22c55e; }
    .uf-ic--violet { background: #f5f3ff; color: #8b5cf6; }
    .uf-ic--amber { background: #fffbeb; color: #f59e0b; }
    .uf-body { padding: 1.1rem 1.15rem .4rem; }
    .uf-body .form-control { border-radius: 10px; border: 1.5px solid #e2e8f0; font-size: .85rem; }
    .uf-body .form-control:focus { border-color: #93c5fd; box-shadow: 0 0 0 .15rem rgba(59,130,246,.12); }
    .uf-body label, .uf-body .form-label { font-size: .78rem; font-weight: 700; color: #475569; }
</style>
@endpush

@section('content')
<div data-wizard>
    <div class="uf-card" style="padding: 1.1rem 1.15rem .2rem;">
        <div class="wz-steps">
            <div class="wz-step" data-goto="0">
                <span class="wz-num">1</span>
                <span class="wz-label">Evento</span>
            </div>
            <div class="wz-step" data-goto="1">
                <span class="wz-num">2</span>
                <span class="wz-label">Data e local</span>
            </div>
            <div class="wz-step" data-goto="2">
                <span class="wz-num">3</span>
                <span class="wz-label">Alcance</span>
            </div>
            <div class="wz-step" data-goto="3">
                <span class="wz-num">4</span>
                <span class="wz-label">Descrição</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ isset($evento) ? route('evento.update', $evento->id) : route('evento.store') }}" novalidate>
        @csrf
        @if(isset($evento))
            @method('PUT')
        @endif

        {{-- Etapa 1: evento --}}
        <div class="wz-pane" data-step="0">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-calendar-alt uf-ic--blue"></i>
                    <div>
                        <div class="uf-t">Evento</div>
                        <div class="uf-s">Título, tipo e escola organizadora</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-8">
                            <x-form-input name="titulo" label="Título" :value="old('titulo', $evento->titulo ?? '')" required maxlength="190" placeholder="Ex.: Reunião de pais e mestres" />
                        </div>
                        <div class="col-md-4">
                            <x-form-select name="tipo" label="Tipo" :options="$tipos ?? []" :selected="old('tipo', $evento->tipo ?? 'evento')" required />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            @if(isset($evento))
                                <x-form-input name="escola_nome" label="Escola" :value="$evento->escola->nome ?? 'Rede toda'" disabled />
                            @else
                                <x-form-select name="escola_id" label="Escola" :options="['' => 'Rede toda'] + ($escolas ?? [])" :selected="old('escola_id')" />
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Etapa 2: data e local --}}
        <div class="wz-pane" data-step="1">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-clock uf-ic--green"></i>
                    <div>
                        <div class="uf-t">Data e local</div>
                        <div class="uf-s">Quando e onde o evento acontece</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-4">
                            <x-form-input name="data_inicio" type="date" label="Data de início" :value="old('data_inicio', isset($evento) ? $evento->data_inicio->format('Y-m-d') : '')" required />
                        </div>
                        <div class="col-md-4">
                            <x-form-input name="data_fim" type="date" label="Data de fim" :value="old('data_fim', isset($evento) && $evento->data_fim ? $evento->data_fim->format('Y-m-d') : '')" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <x-form-input name="hora_inicio" type="time" label="Hora de início" :value="old('hora_inicio', isset($evento) && $evento->hora_inicio ? \Carbon\Carbon::parse($evento->hora_inicio)->format('H:i') : '')" />
                        </div>
                        <div class="col-md-3">
                            <x-form-input name="hora_fim" type="time" label="Hora de fim" :value="old('hora_fim', isset($evento) && $evento->hora_fim ? \Carbon\Carbon::parse($evento->hora_fim)->format('H:i') : '')" />
                        </div>
                        <div class="col-md-6">
                            <x-form-input name="local" label="Local" :value="old('local', $evento->local ?? '')" maxlength="190" placeholder="Ex.: Auditório, Sala dos Professores" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Etapa 3: alcance --}}
        <div class="wz-pane" data-step="2">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-users uf-ic--violet"></i>
                    <div>
                        <div class="uf-t">Alcance</div>
                        <div class="uf-s">Público, efeito nas aulas e turmas envolvidas</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-4">
                            <x-form-select name="publico" label="Público" :options="$publicos ?? []" :selected="old('publico', $evento->publico ?? 'interno')" required />
                        </div>
                        <div class="col-md-4">
                            <x-form-select name="status" label="Status" :options="$statusList ?? []" :selected="old('status', $evento->status ?? 'agendado')" required />
                        </div>
                        <div class="col-md-4">
                            <x-form-select name="suspende_aulas" label="Aulas neste dia" :options="['N' => 'Aula normal (o evento convive)', 'S' => 'Suspensas (sem aula, só o evento)']" :selected="old('suspende_aulas', $evento->suspende_aulas ?? 'N')" required hint="Ex.: festa junina com aula = Aula normal; excursão = Suspensas" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8">
                            <label class="form-label">Turmas específicas <small class="text-muted">(vazio = todas do alcance)</small></label>
                            <select name="turmas[]" id="select-turmas" class="form-control mb-3" multiple size="5"
                                data-escola-fixa="{{ $evento->escola_id ?? '' }}">
                            </select>
                            <small class="text-muted d-block mb-3">Ex.: excursão só do 3º Ano A — marque só essa turma. Ctrl+clique para várias.</small>
                            @error('turmas')<span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Etapa 4: descricao --}}
        <div class="wz-pane" data-step="3">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-align-left uf-ic--amber"></i>
                    <div>
                        <div class="uf-t">Descrição</div>
                        <div class="uf-s">Detalhes, programação e orientações do evento</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-12">
                            <label class="form-label">Descrição</label>
                            <textarea name="descricao" class="form-control" rows="4" maxlength="4000"
                                placeholder="Detalhes do evento, programação, orientações...">{{ old('descricao', $evento->descricao ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="wz-foot">
            <a href="{{ route('evento.index') }}" class="btn btn-secondary">Cancelar</a>
            <div class="wz-nav">
                <button type="button" class="btn btn-outline-secondary" data-wz-prev style="display:none;">
                    <i class="fa fa-arrow-left mr-1"></i> Voltar
                </button>
                <button type="button" class="btn btn-primary" data-wz-next>
                    Próximo <i class="fa fa-arrow-right ml-1"></i>
                </button>
                <button type="submit" class="btn btn-success" data-wz-submit style="display:none;">
                    <i class="fa fa-check mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </form>
</div>
@stop

@section('js')
<script src="{{ asset('js/wizard-steps.js') }}"></script>
<script>
(function () {
    var turmas = @json($turmasJson ?? []);
    var escolaSel = document.querySelector('[name="escola_id"]');
    var sel = document.getElementById('select-turmas');
    var selecionadas = @json(old('turmas', isset($evento) ? $evento->turmas->pluck('id')->all() : []));
    var escolaFixa = sel && sel.dataset.escolaFixa ? parseInt(sel.dataset.escolaFixa, 10) : null;
    if (!sel) return;

    function preencher() {
        var escolaId = escolaSel && escolaSel.value ? parseInt(escolaSel.value, 10) : escolaFixa;
        sel.querySelectorAll('option').forEach(function (o) { o.remove(); });
        turmas.filter(function (t) { return escolaId === null || t.escola_id === escolaId; })
            .forEach(function (t) {
                var o = document.createElement('option');
                o.value = t.id; o.textContent = t.label;
                o.selected = selecionadas.map(String).includes(String(t.id));
                sel.appendChild(o);
            });
    }

    if (escolaSel) escolaSel.addEventListener('change', preencher);
    preencher();
})();
</script>
@stop
