@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="isset($livro) ? 'Editar Livro' : 'Novo Livro'" />
@stop

@push('css')
    @include('partials.ux-index-styles')
<style>
    .frm-sec { font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: #94a3b8; margin: 1.1rem 0 .6rem; }
    .frm-sec:first-child { margin-top: 0; }
    .frm-sec i { margin-right: .3rem; }
    .liv-capa-preview { width: 84px; height: 116px; border-radius: 8px; object-fit: cover; border: 1px solid #e5e9f0; }
    .liv-capa-drop { border: 1px dashed #cbd5e1; border-radius: 10px; padding: .8rem; background: #fbfcfe; }
</style>
@endpush

@section('content')
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ isset($livro) ? route('livro.update', $livro->id) : route('livro.store') }}" enctype="multipart/form-data">
            @csrf
            @if(isset($livro))
                @method('PUT')
            @endif

            <div class="frm-sec"><i class="fa fa-book"></i>Identificação da obra</div>
            <div class="row">
                <div class="col-md-7">
                    <x-form-input name="titulo" label="Título" :value="old('titulo', $livro->titulo ?? '')" required maxlength="180" placeholder="Ex.: Dom Casmurro" />
                </div>
                <div class="col-md-5">
                    <x-form-input name="autor" label="Autor" :value="old('autor', $livro->autor ?? '')" maxlength="140" placeholder="Ex.: Machado de Assis" />
                </div>
            </div>
            <div class="row">
                <div class="col-md-4">
                    <x-form-input name="editora" label="Editora" :value="old('editora', $livro->editora ?? '')" maxlength="140" />
                </div>
                <div class="col-md-4">
                    <x-form-input name="isbn" label="ISBN" :value="old('isbn', $livro->isbn ?? '')" maxlength="20" placeholder="978-85-359-0277-5" />
                </div>
                <div class="col-md-4">
                    <x-form-input name="ano_publicacao" type="number" label="Ano de publicação" :value="old('ano_publicacao', $livro->ano_publicacao ?? '')" min="1400" max="2100" />
                </div>
            </div>

            <div class="frm-sec"><i class="fa fa-archive"></i>Acervo</div>
            <div class="row">
                <div class="col-md-4">
                    <x-form-select name="escola_id" label="Escola" :options="$escolas ?? []" :selected="old('escola_id', $livro->escola_id ?? '')" required />
                </div>
                <div class="col-md-4">
                    <x-form-select name="categoria" label="Categoria" :options="['' => 'Selecionar'] + ($categorias ?? [])" :selected="old('categoria', $livro->categoria ?? 'outro')" />
                </div>
                <div class="col-md-4">
                    <x-form-input name="localizacao" label="Localização na biblioteca" :value="old('localizacao', $livro->localizacao ?? '')" maxlength="60" placeholder="Ex.: Estante A3 · Prateleira 2" />
                </div>
            </div>
            <div class="row">
                <div class="col-md-3">
                    <x-form-input name="exemplares" type="number" label="Exemplares" :value="old('exemplares', $livro->exemplares ?? 1)" required min="1" max="500" />
                </div>
                <div class="col-md-3">
                    <x-form-select name="ativo" label="Status" :options="['S' => 'Ativo', 'N' => 'Inativo']" :selected="old('ativo', $livro->ativo ?? 'S')" />
                </div>
            </div>

            <div class="frm-sec"><i class="fa fa-image"></i>Capa do livro</div>
            <div class="row">
                <div class="col-md-12">
                    <div class="liv-capa-drop d-flex align-items-center" style="gap:1rem;">
                        <img id="capaPreview" src="{{ !empty($livro) ? ($livro->capa_url ?? '') : '' }}" alt=""
                            class="liv-capa-preview" style="{{ (!empty($livro) && $livro->capa_url) ? '' : 'display:none;' }}">
                        <div class="flex-grow-1">
                            <input type="file" name="capa" id="capaInput" class="form-control-file" accept="image/jpeg,image/png,image/webp">
                            <small class="text-muted d-block mt-1">JPG, PNG ou WEBP — máx. 2 MB. A foto aparece nos cards e no detalhe do livro.</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="frm-sec"><i class="fa fa-align-left"></i>Sinopse</div>
            <div class="row">
                <div class="col-12">
                    <textarea name="descricao" rows="4" class="form-control" maxlength="2000"
                        placeholder="Resumo da obra, observações sobre o estado do exemplar...">{{ old('descricao', $livro->descricao ?? '') }}</textarea>
                </div>
            </div>

            <div class="mt-3">
                <a href="{{ route('livro.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

@if(isset($livro) && isset($exemplares))
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title font-weight-bold"><i class="fas fa-barcode mr-1"></i> Exemplares físicos <span class="text-muted font-weight-normal" style="font-size:.8rem;">— cada cópia com seu código de tombo</span></h3>
    </div>
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success py-2">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger py-2">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
        @endif

        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead class="thead-light">
                    <tr>
                        <th>Tombo</th>
                        <th>Situação</th>
                        <th>Origem</th>
                        <th>Conservação</th>
                        <th>Localização</th>
                        <th>Aquisição</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($exemplares as $ex)
                        <tr class="{{ $ex['baixado'] ? 'text-muted' : '' }}">
                            <td class="font-weight-bold text-nowrap"><i class="fas fa-barcode mr-1 text-muted"></i>{{ $ex['tombo'] }}</td>
                            <td>
                                <span class="ux-card__badge ux-card__badge--{{ $ex['situacaoCor'] }}">{{ $ex['situacaoLabel'] }}</span>
                                @if($ex['motivoBaixa'])
                                    <div class="small text-muted" title="Motivo da baixa">{{ \Illuminate\Support\Str::limit($ex['motivoBaixa'], 60) }}</div>
                                @endif
                            </td>
                            <td>{{ $ex['origemLabel'] }}</td>
                            <td>{{ $ex['conservacaoLabel'] }}</td>
                            <td>{{ $ex['localizacao'] ?? '—' }}</td>
                            <td>{{ $ex['aquisicao'] ?? '—' }}</td>
                            <td class="text-right text-nowrap">
                                @if(! $ex['baixado'] && ! $ex['emprestado'])
                                    @if($ex['situacao'] !== 'disponivel')
                                        <form method="POST" action="{{ $ex['situacaoUrl'] }}" class="d-inline">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="situacao" value="disponivel">
                                            <button class="btn btn-xs btn-outline-success" title="Voltar a circular"><i class="fas fa-undo mr-1"></i> Disponibilizar</button>
                                        </form>
                                    @endif
                                    @if($ex['situacao'] !== 'extraviado')
                                        <form method="POST" action="{{ $ex['situacaoUrl'] }}" class="d-inline" onsubmit="return confirm('Marcar este exemplar como extraviado?')">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="situacao" value="extraviado">
                                            <button class="btn btn-xs btn-outline-danger" title="Marcar como extraviado"><i class="fas fa-search-minus"></i></button>
                                        </form>
                                    @endif
                                    @if($ex['situacao'] !== 'manutencao')
                                        <form method="POST" action="{{ $ex['situacaoUrl'] }}" class="d-inline">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="situacao" value="manutencao">
                                            <button class="btn btn-xs btn-outline-secondary" title="Enviar para manutenção"><i class="fas fa-tools"></i></button>
                                        </form>
                                    @endif
                                    <button type="button" class="btn btn-xs btn-danger" title="Baixar do acervo"
                                        onclick="document.getElementById('baixa-exemplar-id').value='{{ $ex['baixarUrl'] }}'; document.getElementById('baixa-tombo').textContent='{{ $ex['tombo'] }}'; $('#modalBaixaExemplar').modal('show');">
                                        <i class="fas fa-archive"></i>
                                    </button>
                                @elseif($ex['emprestado'])
                                    <span class="text-muted small" title="Registre a devolução para operar esta cópia"><i class="fas fa-lock mr-1"></i> emprestado</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">Nenhuma cópia física registrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border rounded p-3 mt-2" style="background:#f8fafc;">
            <div class="frm-sec"><i class="fa fa-plus"></i>Entrada de exemplar</div>
            <form method="POST" action="{{ route('livro.exemplares.store', $livro->id) }}" class="form-inline flex-wrap" style="gap:.6rem;">
                @csrf
                <div>
                    <label class="text-xs d-block mb-0">Tombo</label>
                    <input type="text" name="tombo" class="form-control form-control-sm" placeholder="{{ $proximoTombo }} (automático)" maxlength="30" style="width:180px;">
                </div>
                <div>
                    <label class="text-xs d-block mb-0">Origem</label>
                    <select name="origem" class="form-control form-control-sm">
                        @foreach($origensExemplar as $valor => $rotulo)
                            <option value="{{ $valor }}">{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs d-block mb-0">Conservação</label>
                    <select name="conservacao" class="form-control form-control-sm">
                        @foreach($conservacoesExemplar as $valor => $rotulo)
                            <option value="{{ $valor }}" {{ $valor === 'bom' ? 'selected' : '' }}>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs d-block mb-0">Localização</label>
                    <input type="text" name="localizacao" class="form-control form-control-sm" value="{{ $livro->localizacao }}" maxlength="60" placeholder="Estante A3 · Prateleira 2" style="width:180px;">
                </div>
                <div>
                    <label class="text-xs d-block mb-0">Qtd.</label>
                    <input type="number" name="quantidade" class="form-control form-control-sm" value="1" min="1" max="50" style="width:70px;">
                </div>
                <div class="align-self-end">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-plus mr-1"></i> Registrar entrada</button>
                </div>
            </form>
            <small class="text-muted d-block mt-2">Deixe o tombo em branco para usar a numeração sequencial automática. Tombo manual só na entrada unitária e nunca se repete no acervo.</small>
        </div>
    </div>
</div>

{{-- Modal de baixa de exemplar --}}
<div class="modal fade" id="modalBaixaExemplar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form method="POST" id="formBaixaExemplar" action="">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-archive mr-1 text-danger"></i> Baixar exemplar <span id="baixa-tombo" class="font-weight-bold"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="baixa-exemplar-id" value="">
                    <div class="form-group mb-1">
                        <label class="text-xs">Motivo da baixa <span class="text-danger">*</span></label>
                        <textarea name="motivo_baixa" rows="3" class="form-control" required minlength="5" maxlength="1000" placeholder="Ex.: extraviado em inventário de dezembro/2026 — ata nº 04"></textarea>
                        <small class="text-muted">Boas práticas de biblioteca: uma cópia só sai do registro com motivo documentado (perda, dano irreversível ou descarte).</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-archive mr-1"></i> Confirmar baixa</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('js')
<script>
    // O modal de baixa posta para a url do exemplar escolhido.
    $('#modalBaixaExemplar').on('show.bs.modal', function () {
        var url = document.getElementById('baixa-exemplar-id').value;
        document.getElementById('formBaixaExemplar').action = url;
    });
</script>
@endpush
@endif
@stop

@push('js')
<script>
$(function () {
    // Preview instantaneo da capa escolhida.
    document.getElementById('capaInput').addEventListener('change', function () {
        var img = document.getElementById('capaPreview');
        if (this.files && this.files[0]) {
            img.src = URL.createObjectURL(this.files[0]);
            img.style.display = '';
        }
    });
});
</script>
@endpush
