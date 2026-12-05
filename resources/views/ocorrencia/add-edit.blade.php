@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="isset($ocorrencia) ? 'Editar Ocorrência' : 'Nova Ocorrência'" />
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
    .uf-notify { display: flex; align-items: center; gap: .75rem; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: .8rem 1rem; }
</style>
@endpush

@section('content')
<div data-wizard>
    <div class="uf-card" style="padding: 1.1rem 1.15rem .2rem;">
        <div class="wz-steps">
            <div class="wz-step" data-goto="0">
                <span class="wz-num">1</span>
                <span class="wz-label">Identificação</span>
            </div>
            <div class="wz-step" data-goto="1">
                <span class="wz-num">2</span>
                <span class="wz-label">Classificação</span>
            </div>
            <div class="wz-step" data-goto="2">
                <span class="wz-num">3</span>
                <span class="wz-label">Detalhes</span>
            </div>
            <div class="wz-step" data-goto="3">
                <span class="wz-num">4</span>
                <span class="wz-label">Notificação</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ isset($ocorrencia) ? route('ocorrencia.update', $ocorrencia->id) : route('ocorrencia.store') }}" novalidate>
        @csrf
        @if(isset($ocorrencia))
            @method('PUT')
        @endif

        {{-- Etapa 1: identificacao --}}
        <div class="wz-pane" data-step="0">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-user-graduate uf-ic--blue"></i>
                    <div>
                        <div class="uf-t">Identificação</div>
                        <div class="uf-s">Quem, onde e quando aconteceu</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-6">
                            @if(isset($ocorrencia))
                                <x-form-input name="aluno_nome" label="Aluno" :value="$ocorrencia->aluno->pessoa->nome ?? ''" disabled />
                            @else
                                @php($alunoSel = collect($alunosPicker ?? [])->firstWhere('id', (int) old('aluno_id')))
                                <label class="form-label" for="aluno_display">Aluno <span class="text-danger">*</span></label>
                                <div class="input-group mb-3">
                                    <input type="text" id="aluno_display" class="form-control @error('aluno_id') is-invalid @enderror"
                                        placeholder="Selecionar aluno..." value="{{ $alunoSel['rotulo'] ?? '' }}" readonly tabindex="-1">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-primary" id="btnBuscarAluno"><i class="fa fa-search mr-1"></i>Buscar</button>
                                    </div>
                                </div>
                                <input type="hidden" name="aluno_id" id="aluno_id" value="{{ old('aluno_id') }}">
                                @error('aluno_id')<span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>@enderror
                            @endif
                        </div>
                        <div class="col-md-6">
                            @if(isset($ocorrencia))
                                <x-form-input name="escola_nome" label="Escola" :value="$ocorrencia->escola->nome ?? ''" disabled />
                            @else
                                <x-form-select name="escola_id" label="Escola" :options="['' => 'Selecionar'] + ($escolas ?? [])" :selected="old('escola_id')" required />
                            @endif
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <x-form-input name="data" type="date" label="Data" :value="old('data', isset($ocorrencia) ? $ocorrencia->data->format('Y-m-d') : now()->toDateString())" required />
                        </div>
                        <div class="col-md-9">
                            <x-form-input name="local" label="Local" :value="old('local', $ocorrencia->local ?? '')" maxlength="100" placeholder="Ex.: Pátio, sala de aula, laboratório" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Etapa 2: classificacao --}}
        <div class="wz-pane" data-step="1">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-tags uf-ic--violet"></i>
                    <div>
                        <div class="uf-t">Classificação</div>
                        <div class="uf-s">Tipo e gravidade do registro</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-4">
                            <x-form-select name="tipo" label="Tipo" :options="$tipos ?? []" :selected="old('tipo', $ocorrencia->tipo ?? '')" required />
                        </div>
                        <div class="col-md-4" id="wrap-gravidade">
                            <x-form-select name="gravidade" label="Gravidade" :options="['' => '—'] + ($gravidades ?? [])" :selected="old('gravidade', $ocorrencia->gravidade ?? 'leve')" />
                        </div>
                        <div class="col-md-4">
                            <x-form-select name="ativo" label="Status" :options="['S' => 'Ativo', 'N' => 'Inativo']" :selected="old('ativo', $ocorrencia->ativo ?? 'S')" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Etapa 3: detalhes --}}
        <div class="wz-pane" data-step="2">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-align-left uf-ic--amber"></i>
                    <div>
                        <div class="uf-t">Detalhes</div>
                        <div class="uf-s">O que aconteceu e o que foi feito</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-12">
                            <label class="form-label">Descrição <span class="text-danger">*</span></label>
                            <textarea name="descricao" class="form-control" rows="4" required maxlength="4000"
                                placeholder="Descreva o ocorrido com detalhes: horário, envolvidos, circunstâncias.">{{ old('descricao', $ocorrencia->descricao ?? '') }}</textarea>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-md-12">
                            <label class="form-label">Medida adotada</label>
                            <textarea name="medida_adotada" class="form-control" rows="2" maxlength="2000"
                                placeholder="Ex.: Advertência verbal, convocação dos pais, afastamento das atividades.">{{ old('medida_adotada', $ocorrencia->medida_adotada ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Etapa 4: notificacao --}}
        <div class="wz-pane" data-step="3">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-bell uf-ic--green"></i>
                    <div>
                        <div class="uf-t">Notificação</div>
                        <div class="uf-s">Aviso à família sobre este registro</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="uf-notify mb-3">
                        <i class="fa fa-bell text-info fa-lg"></i>
                        <div class="form-check mb-0">
                            <input type="hidden" name="notifica_responsavel" value="0">
                            <input type="checkbox" name="notifica_responsavel" value="1" class="form-check-input" id="notifica_resp"
                                {{ old('notifica_responsavel', $ocorrencia->notifica_responsavel ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label font-weight-bold" for="notifica_resp">Notificar o responsável</label>
                        </div>
                    </div>
                    <small class="text-muted d-block mb-3">O responsável recebe um aviso sobre este registro pelo portal.</small>
                </div>
            </div>
        </div>

        <div class="wz-foot">
            <a href="{{ route('ocorrencia.index') }}" class="btn btn-secondary">Cancelar</a>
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

@if(!isset($ocorrencia))
    @include('partials.entity-picker')
@endif
@stop

@push('js')
<script src="{{ asset('js/wizard-steps.js') }}"></script>
<script>
(function () {
    // Elogio nao tem gravidade: esconde o campo e grava 'leve'
    var tipo = document.querySelector('select[name="tipo"]');
    var wrapGrav = document.getElementById('wrap-gravidade');
    if (tipo && wrapGrav) {
        var selGrav = wrapGrav.querySelector('select');
        function sincronizarTipo() {
            var elogio = tipo.value === 'elogio';
            wrapGrav.style.display = elogio ? 'none' : '';
            if (elogio && selGrav) selGrav.value = 'leve';
        }
        tipo.addEventListener('change', sincronizarTipo);
        sincronizarTipo();
    }

    var input = document.getElementById('aluno_id');
    if (!input || !window.EntityPicker) return;
    var display = document.getElementById('aluno_display');
    var escola = input.closest('form').querySelector('select[name="escola_id"]');

    EntityPicker.registrar('aluno', {
        titulo: 'Buscar aluno',
        dados: @json($alunosPicker ?? []),
        filtros: [{campo: 'escola_id', campoRotulo: 'escola', label: 'Escola'}],
        onSelect: function (d) {
            input.value = d.id;
            display.value = d.rotulo;
            display.classList.remove('is-invalid');
            // preenche a escola do aluno selecionado
            if (escola && d.escola_id) escola.value = String(d.escola_id);
        },
    });
    document.getElementById('btnBuscarAluno').addEventListener('click', function () {
        EntityPicker.abrir('aluno');
    });
    input.closest('form').addEventListener('submit', function (e) {
        if (!input.value) {
            e.preventDefault();
            // volta para a etapa de identificacao e abre a busca
            var passo = document.querySelector('[data-wizard] .wz-step[data-goto="0"]');
            if (passo) passo.click();
            display.classList.add('is-invalid');
            EntityPicker.abrir('aluno');
        }
    });
})();
</script>
@endpush
