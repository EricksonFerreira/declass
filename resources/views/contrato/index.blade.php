@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Contratos gerados automaticamente a cada matrícula — assinatura digital no sistema ou por PDF anexado" />
@stop

@push('css')
<style>
    .ct-tabs { display:flex; gap:.4rem; flex-wrap:wrap; margin-bottom:.9rem; padding-bottom:.7rem; border-bottom:1px solid #f1f5f9; }
    .ct-tabs .ux-tab { display:inline-flex; align-items:center; gap:.4rem; padding:.38rem .9rem; border-radius:999px; border:1.5px solid #e2e8f0; background:#fff; font-size:.76rem; font-weight:700; color:#64748b; text-decoration:none; transition:all .13s; }
    .ct-tabs .ux-tab:hover { border-color:#c7d2fe; color:#4f46e5; text-decoration:none; }
    .ct-tabs .ux-tab.is-on { background:#4f46e5; border-color:#4f46e5; color:#fff; }
    .ct-tabs .ux-tab-n { font-size:.64rem; font-weight:800; background:#f1f5f9; color:#64748b; border-radius:999px; padding:.1rem .45rem; }
    .ct-tabs .ux-tab.is-on .ux-tab-n { background:rgba(255,255,255,.22); color:#fff; }
    .ct-tabs .ux-tab--warn:hover { border-color:#fcd34d; color:#b45309; }
    .ct-tabs .ux-tab--warn.is-on { background:#d97706; border-color:#d97706; }
    .ct-tabs .ux-tab--ok:hover { border-color:#86efac; color:#15803d; }
    .ct-tabs .ux-tab--ok.is-on { background:#16a34a; border-color:#16a34a; }
</style>
@endpush

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    {{-- Abas-filtro por situacao, mesmo padrao das demais listas --}}
    <div class="ct-tabs">
        <a href="{{ route('contrato.index') }}" class="ux-tab {{ !($statusFiltro ?? null) ? 'is-on' : '' }}">
            <i class="fa fa-list"></i> Todos
            <span class="ux-tab-n">{{ $totalCount }}</span>
        </a>
        <a href="{{ route('contrato.index', ['status' => 'pendente']) }}" class="ux-tab ux-tab--warn {{ ($statusFiltro ?? null) === 'pendente' ? 'is-on' : '' }}">
            <i class="fa fa-file-signature"></i> Aguardando assinatura
            <span class="ux-tab-n">{{ $aguardandoCount }}</span>
        </a>
        <a href="{{ route('contrato.index', ['status' => 'assinado']) }}" class="ux-tab ux-tab--ok {{ ($statusFiltro ?? null) === 'assinado' ? 'is-on' : '' }}">
            <i class="fa fa-check-double"></i> Assinados
            <span class="ux-tab-n">{{ $assinadosCount }}</span>
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <x-filter :filters="$filters" :additional-filters="$additionalFilters" :itens-filtered="$itensFiltered" :nome-filtro="$nomeFiltro" />
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>#</th><th>Aluno</th><th>Turma / ano letivo</th><th>Gerado</th>
                            <th>Situação</th><th>Assinatura</th><th style="width:190px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($contratos as $contrato)
                            <tr>
                                <td>{{ $contrato->id }}</td>
                                <td>{{ $contrato->aluno->pessoa->nome ?? '—' }}</td>
                                <td>
                                    {{ $contrato->matricula->turma->nome ?? '—' }}
                                    @if($contrato->matricula?->turma?->anoLetivo?->ano)
                                        <small class="text-muted d-block">Ano letivo {{ $contrato->matricula->turma->anoLetivo->ano }}</small>
                                    @endif
                                </td>
                                <td>{{ $contrato->created_at?->format('d/m/Y') }}</td>
                                <td><span class="badge badge-{{ $contrato->status_cor }}">{{ $contrato->status_label }}</span></td>
                                <td>
                                    @if($contrato->status === 'assinado')
                                        <small>
                                            {{ $contrato->assinante_nome ?? 'Assinado' }}
                                            <span class="text-muted d-block">
                                                {{ $contrato->metodo_label }} · {{ $contrato->assinado_em?->format('d/m/Y H:i') }}
                                            </span>
                                        </small>
                                    @else
                                        <small class="text-muted">—</small>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <a href="{{ route('contrato.pdf', $contrato->id) }}" target="_blank" class="btn btn-xs btn-danger" title="Baixar PDF"><i class="fas fa-file-pdf"></i></a>
                                    @if($contrato->arquivo_assinado_path)
                                        <a href="{{ route('contrato.anexo', $contrato->id) }}" class="btn btn-xs btn-outline-success" title="Baixar PDF assinado anexado"><i class="fas fa-paperclip"></i></a>
                                    @endif
                                    @if($contrato->status === 'pendente')
                                        <button type="button" class="btn btn-xs btn-success btn-assinar"
                                            data-id="{{ $contrato->id }}"
                                            data-aluno="{{ $contrato->aluno->pessoa->nome ?? '' }}"
                                            title="Assinar contrato"><i class="fas fa-pen-nib"></i> Assinar</button>
                                        <form method="POST" action="{{ route('contrato.cancelar', $contrato->id) }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-outline-secondary" title="Cancelar contrato"
                                                data-swal-confirm="O contrato #{{ $contrato->id }} deixará de valer. A matrícula permanece ativa — um novo contrato pode ser gerado se necessário."
                                                data-swal-title="Cancelar este contrato?"
                                                data-swal-confirm-text="Sim, cancelar"
                                                data-swal-color="#dc2626"><i class="fas fa-times"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Nenhum contrato nesta situação.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($contratos->hasPages())
            <div class="card-footer">{{ $contratos->links() }}</div>
        @endif
    </div>

    {{-- Modal de assinatura: digital no sistema ou anexo de PDF manual --}}
    <div class="modal fade" id="modalAssinar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-pen-nib"></i> Assinar contrato <span id="assinaturaContratoId" class="text-muted"></span></h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3">Aluno: <strong id="assinaturaAluno"></strong></p>

                    <ul class="nav nav-pills mb-3" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-toggle="pill" href="#assinaturaDigital"><i class="fas fa-keyboard mr-1"></i> Assinatura digital</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="pill" href="#assinaturaAnexo"><i class="fas fa-file-upload mr-1"></i> Anexar PDF assinado</a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="assinaturaDigital">
                            <form method="POST" id="formAssinarDigital" action="">
                                @csrf
                                <div class="form-group">
                                    <label>Nome de quem assina <span class="text-danger">*</span></label>
                                    <input type="text" name="assinante_nome" class="form-control" maxlength="150" required placeholder="Nome completo do responsável">
                                </div>
                                <div class="form-group">
                                    <label>CPF de quem assina <span class="text-danger">*</span></label>
                                    <input type="text" name="assinante_cpf" id="assinaturaCpf" class="form-control" maxlength="14" required placeholder="000.000.000-00">
                                </div>
                                <div class="alert alert-light border small mb-3">
                                    <i class="fas fa-shield-alt text-success"></i>
                                    A assinatura digital registra nome, CPF, data/hora, IP e hash de verificação do documento — a mesma evidência usada no portal da família.
                                </div>
                                <button type="submit" class="btn btn-success btn-block"
                                    data-swal-confirm="Confirma que o responsável está ciente e concorda com os termos do contrato?"
                                    data-swal-title="Confirmar assinatura digital"
                                    data-swal-confirm-text="Sim, assinar"
                                    data-swal-color="#16a34a"><i class="fas fa-check"></i> Assinar digitalmente</button>
                            </form>
                        </div>
                        <div class="tab-pane fade" id="assinaturaAnexo">
                            <form method="POST" id="formAssinarAnexo" action="" enctype="multipart/form-data">
                                @csrf
                                <div class="form-group">
                                    <label>PDF assinado manualmente <span class="text-danger">*</span></label>
                                    <input type="file" name="arquivo_assinado" class="form-control-file" accept="application/pdf" required>
                                    <small class="text-muted">Digitalize o contrato com as assinaturas coletadas em papel (máx. 5 MB).</small>
                                </div>
                                <button type="submit" class="btn btn-primary btn-block"
                                    data-swal-confirm="O contrato será marcado como assinado e o PDF anexado ficará vinculado a ele."
                                    data-swal-title="Assinar por anexo?"
                                    data-swal-confirm-text="Sim, confirmar"
                                    data-swal-color="#2563eb"><i class="fas fa-paperclip"></i> Anexar e marcar como assinado</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var baseAssinarAnexo = @json(url('/admin/contratos'));
    var modalEl = document.getElementById('modalAssinar');

    document.querySelectorAll('.btn-assinar').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.dataset.id;
            document.getElementById('assinaturaContratoId').textContent = '#' + id;
            document.getElementById('assinaturaAluno').textContent = btn.dataset.aluno || '';
            document.getElementById('formAssinarAnexo').action = baseAssinarAnexo + '/' + id + '/assinar-anexo';
            document.getElementById('formAssinarDigital').action = baseAssinarAnexo + '/' + id + '/assinar-digital';
            if (window.jQuery) { jQuery(modalEl).modal('show'); }
        });
    });

    // mascara de CPF no campo da assinatura digital
    var cpfEl = document.getElementById('assinaturaCpf');
    if (cpfEl) {
        cpfEl.addEventListener('input', function () {
            var v = cpfEl.value.replace(/\D/g, '').slice(0, 11);
            if (v.length > 9) { cpfEl.value = v.replace(/^(\d{3})(\d{3})(\d{3})(\d{0,2}).*/, '$1.$2.$3-$4'); }
            else if (v.length > 6) { cpfEl.value = v.replace(/^(\d{3})(\d{3})(\d{0,3}).*/, '$1.$2.$3'); }
            else if (v.length > 3) { cpfEl.value = v.replace(/^(\d{3})(\d{0,3}).*/, '$1.$2'); }
            else { cpfEl.value = v; }
        });
    }
});
</script>
@endpush
