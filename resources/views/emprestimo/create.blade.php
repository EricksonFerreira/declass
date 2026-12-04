@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="'Novo Empréstimo'" />
@stop

@section('content')
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('emprestimo.store') }}">
            @csrf

            <div class="row">
                <div class="col-md-6">
                    <x-form-select name="aluno_id" label="Aluno" :options="['' => 'Selecionar aluno'] + ($alunos ?? [])" :selected="old('aluno_id')" required />
                </div>
                <div class="col-md-6">
                    <x-form-select name="livro_id" label="Livro" :options="['' => 'Selecionar livro'] + ($livros ?? [])" :selected="old('livro_id')" required />
                    <small class="text-muted">O número entre parênteses é a quantidade de exemplares disponíveis.</small>
                </div>
            </div>

            <div class="row" id="rowExemplar" style="display:none;">
                <div class="col-md-6">
                    <label class="form-label">Exemplar (código de tombo)</label>
                    <select name="exemplar_id" id="selectExemplar" class="form-control"></select>
                    <small class="text-muted">Confira o código na etiqueta da cópia física que está sendo entregue. Se vazio, o sistema pega o primeiro disponível.</small>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <x-form-input name="data_emprestimo" type="date" label="Data do empréstimo" :value="old('data_emprestimo', now()->toDateString())" required />
                </div>
                <div class="col-md-4">
                    <x-form-input name="data_devolucao_prevista" type="date" label="Devolução prevista" :value="old('data_devolucao_prevista', now()->addDays(15)->toDateString())" required />
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <label class="form-label">Observações</label>
                    <textarea name="observacoes" rows="3" class="form-control" maxlength="1000">{{ old('observacoes') }}</textarea>
                </div>
            </div>

            <div class="mt-3">
                <a href="{{ route('emprestimo.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Registrar empréstimo</button>
            </div>
        </form>
    </div>
</div>
@stop

@push('js')
<script>
$(function () {
    // Copias disponiveis por livro — o select de exemplar so
    // mostra os tombos do titulo escolhido.
    var EXEMPLARES = @json($exemplaresPorLivro ?? []);
    // x-form-select gera id com hash — referenciar pelo name.
    var $livro = $('select[name="livro_id"]');
    var $row = $('#rowExemplar');
    var $select = $('#selectExemplar');

    function atualizarExemplares() {
        var livroId = $livro.val();
        var copias = EXEMPLARES[livroId] || [];
        $select.empty();

        if (!copias.length) {
            $row.hide();
            return;
        }

        $select.append($('<option>', { value: '', text: copias.length === 1
            ? 'Usar a única cópia disponível (automático)'
            : 'Primeira disponível (automático)' }));

        copias.forEach(function (copia) {
            var rotulo = 'Tombo ' + copia.tombo + (copia.localizacao ? ' — ' + copia.localizacao : '');
            $select.append($('<option>', { value: copia.id, text: rotulo }));
        });

        // Uma unica copia disponivel: pre-seleciona para agilizar.
        if (copias.length === 1) {
            $select.val(String(copias[0].id));
        }

        $row.show();
    }

    $livro.on('change', atualizarExemplares);
    atualizarExemplares();
});
</script>
@endpush
