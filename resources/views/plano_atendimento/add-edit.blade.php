@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="isset($plano) ? 'Editar Plano de Atendimento' : 'Novo Plano de Atendimento'" />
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
                <span class="wz-label">Identificação</span>
            </div>
            <div class="wz-step" data-goto="1">
                <span class="wz-num">2</span>
                <span class="wz-label">Plano</span>
            </div>
            <div class="wz-step" data-goto="2">
                <span class="wz-num">3</span>
                <span class="wz-label">Conteúdo pedagógico</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ isset($plano) ? route('plano_atendimento.update', $plano->id) : route('plano_atendimento.store') }}" id="pfForm" novalidate>
        @csrf
        @if(isset($plano))
            @method('PUT')
        @endif

        {{-- Etapa 1: identificacao --}}
        <div class="wz-pane" data-step="0">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-user-graduate uf-ic--blue"></i>
                    <div>
                        <div class="uf-t">Identificação</div>
                        <div class="uf-s">Aluno e escola do plano de atendimento</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-6">
                            @if(isset($plano))
                                <x-form-input name="aluno_nome" label="Aluno" :value="$plano->aluno->pessoa->nome ?? ''" disabled />
                            @else
                                <label class="form-label" for="pf_aluno_display">Aluno <span class="text-danger">*</span></label>
                                <div class="input-group mb-3">
                                    <input type="text" id="pf_aluno_display" class="form-control" placeholder="Buscar aluno..." readonly tabindex="-1">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-primary" id="btnBuscarAluno"><i class="fa fa-search mr-1"></i> Buscar</button>
                                    </div>
                                </div>
                                @error('aluno_id')<span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>@enderror
                                <input type="hidden" name="aluno_id" id="aluno_id" value="{{ old('aluno_id') }}">
                            @endif
                        </div>
                        <div class="col-md-6">
                            @if(isset($plano))
                                <x-form-input name="escola_nome" label="Escola" :value="$plano->escola->nome ?? ''" disabled />
                            @else
                                <x-form-select name="escola_id" label="Escola" :options="['' => 'Selecionar'] + ($escolas ?? [])" :selected="old('escola_id')" required />
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Etapa 2: plano --}}
        <div class="wz-pane" data-step="1">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-clipboard-list uf-ic--violet"></i>
                    <div>
                        <div class="uf-t">Plano</div>
                        <div class="uf-s">Tipo, responsável e datas de acompanhamento</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-3">
                            <x-form-select name="tipo" label="Tipo de plano" :options="$tipos ?? []" :selected="old('tipo', $plano->tipo ?? '')" required />
                        </div>
                        <div class="col-md-3">
                            <x-form-select name="status" label="Status" :options="$statusList ?? []" :selected="old('status', $plano->status ?? 'ativo')" />
                        </div>
                        <div class="col-md-3">
                            <x-form-select name="user_id" label="Profissional responsável" :options="['' => '—'] + ($profissionais ?? [])" :selected="old('user_id', $plano->user_id ?? '')" />
                        </div>
                        <div class="col-md-3">
                            <x-form-select name="ativo" label="Situação" :options="['S' => 'Ativo', 'N' => 'Inativo']" :selected="old('ativo', $plano->ativo ?? 'S')" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <x-form-input name="data_elaboracao" type="date" label="Data de elaboração" :value="old('data_elaboracao', isset($plano) && $plano->data_elaboracao ? $plano->data_elaboracao->format('Y-m-d') : '')" />
                        </div>
                        <div class="col-md-3">
                            <x-form-input name="proxima_revisao" type="date" label="Próxima revisão" :value="old('proxima_revisao', isset($plano) && $plano->proxima_revisao ? $plano->proxima_revisao->format('Y-m-d') : '')" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Etapa 3: conteudo pedagogico --}}
        <div class="wz-pane" data-step="2">
            <div class="uf-card">
                <div class="uf-head">
                    <i class="fa fa-notes-medical uf-ic--amber"></i>
                    <div>
                        <div class="uf-t">Conteúdo pedagógico</div>
                        <div class="uf-s">Diagnóstico, objetivos e estratégias do atendimento</div>
                    </div>
                </div>
                <div class="uf-body">
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Diagnóstico</label>
                            <textarea name="diagnostico" class="form-control" rows="3" maxlength="4000"
                                placeholder="Avaliação, laudos e condições identificadas.">{{ old('diagnostico', $plano->diagnostico ?? '') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Necessidades específicas</label>
                            <textarea name="necessidades" class="form-control" rows="3" maxlength="4000"
                                placeholder="Acessibilidade, recursos, adaptações necessárias.">{{ old('necessidades', $plano->necessidades ?? '') }}</textarea>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-md-6">
                            <label class="form-label">Objetivos <span class="text-danger">*</span></label>
                            <textarea name="objetivos" class="form-control" rows="3" required maxlength="4000"
                                placeholder="Metas do plano (curto, médio e longo prazo).">{{ old('objetivos', $plano->objetivos ?? '') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estratégias e adaptações</label>
                            <textarea name="estrategias" class="form-control" rows="3" maxlength="4000"
                                placeholder="Metodologias, recursos e adaptações de avaliação.">{{ old('estrategias', $plano->estrategias ?? '') }}</textarea>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-md-12">
                            <label class="form-label">Observações</label>
                            <textarea name="observacoes" class="form-control" rows="2" maxlength="2000">{{ old('observacoes', $plano->observacoes ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="wz-foot">
            <a href="{{ route('plano_atendimento.index') }}" class="btn btn-secondary">Cancelar</a>
            <div class="wz-nav">
                <button type="button" class="btn btn-outline-secondary" data-wz-prev style="display:none;">
                    <i class="fa fa-arrow-left mr-1"></i> Voltar
                </button>
                <button type="button" class="btn btn-primary" data-wz-next>
                    Próximo <i class="fa fa-arrow-right ml-1"></i>
                </button>
                <button type="submit" class="btn btn-success" data-wz-submit style="display:none;">
                    <i class="fa fa-check mr-1"></i> Salvar plano
                </button>
            </div>
        </div>
    </form>
</div>

@if(!isset($plano))
@include('partials.entity-picker')
@endif
@stop

@push('js')
<script src="{{ asset('js/wizard-steps.js') }}"></script>
@if(!isset($plano))
<script>
(function () {
@php $alunoPre = collect($alunosPicker ?? [])->firstWhere('id', (int) old('aluno_id')); @endphp
    const input = document.getElementById('aluno_id');
    const display = document.getElementById('pf_aluno_display');
    const pre = @json($alunoPre);

    EntityPicker.registrar('aluno', {
        titulo: 'Buscar aluno',
        dados: @json($alunosPicker ?? []),
        filtros: [{ campo: 'escola_id', campoRotulo: 'escola', label: 'Escola' }],
        onSelect: function (d) {
            input.value = d.id;
            display.value = d.rotulo;
            display.classList.remove('is-invalid');
        },
    });
    if (pre) {
        input.value = pre.id;
        display.value = pre.rotulo;
    }
    document.getElementById('btnBuscarAluno').addEventListener('click', function () {
        EntityPicker.abrir('aluno');
    });
    document.getElementById('pfForm').addEventListener('submit', function (e) {
        if (!input.value) {
            e.preventDefault();
            var passo = document.querySelector('[data-wizard] .wz-step[data-goto="0"]');
            if (passo) passo.click();
            display.classList.add('is-invalid');
            EntityPicker.abrir('aluno');
        }
    });
})();
</script>
@endif
@endpush
