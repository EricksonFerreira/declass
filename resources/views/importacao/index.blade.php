@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-page-title :title="$titulo" subtitle="Importe alunos e responsáveis em massa a partir de uma planilha CSV" />
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    {{-- Passo a passo --}}
    <div class="row imp-passos">
        <div class="col-md-4">
            <div class="imp-passo {{ $linhas === null ? 'imp-passo--ativo' : 'imp-passo--feito' }}">
                <span class="imp-passo__num">1</span>
                <div>
                    <div class="imp-passo__titulo">Baixe a planilha modelo</div>
                    <div class="imp-passo__desc">Preencha com os dados dos alunos no Excel ou Google Planilhas</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="imp-passo {{ $linhas === null ? 'imp-passo--ativo' : 'imp-passo--feito' }}">
                <span class="imp-passo__num">2</span>
                <div>
                    <div class="imp-passo__titulo">Envie o arquivo preenchido</div>
                    <div class="imp-passo__desc">O sistema analisa e aponta erros linha a linha antes de gravar</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="imp-passo {{ $linhas !== null ? 'imp-passo--ativo' : '' }}">
                <span class="imp-passo__num">3</span>
                <div>
                    <div class="imp-passo__titulo">Confira e confirme</div>
                    <div class="imp-passo__desc">Só as linhas válidas são importadas — nada duplicado</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5">
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-file-download mr-1"></i> Planilha modelo</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-2">
                        Baixe o modelo com o cabeçalho na ordem certa e duas linhas de exemplo (irmãos dividindo o mesmo responsável pelo CPF).
                    </p>
                    <a href="{{ route('importacao.modelo') }}" class="btn btn-success btn-block">
                        <i class="fas fa-file-download mr-1"></i> Baixar modelo CSV
                    </a>
                    <div class="mt-3 small text-muted">
                        <div class="font-weight-bold text-dark mb-1">Regras do arquivo:</div>
                        <ul class="pl-3 mb-0">
                            <li>Colunas na ordem: <code>{{ implode(', ', $colunas) }}</code></li>
                            <li>Separador <code>;</code> ou <code>,</code> — primeira linha de cabeçalho é ignorada</li>
                            <li>Data de nascimento como <code>dd/mm/aaaa</code></li>
                            <li>Responsável deduplicado pelo CPF: irmãos compartilham o mesmo cadastro</li>
                            <li>Aluno com mesmo nome e nascimento já cadastrado é pulado</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-file-upload mr-1"></i> Enviar arquivo preenchido</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('importacao.preview') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="imp-dropzone" id="impDropzone">
                            <i class="fas fa-file-csv imp-dropzone__icone"></i>
                            <div class="imp-dropzone__texto" id="impDropzoneTexto">
                                Arraste o arquivo aqui ou <strong>clique para escolher</strong>
                            </div>
                            <div class="imp-dropzone__hint">CSV ou TXT — máx. 2 MB</div>
                            <input type="file" name="arquivo" id="impArquivo" required accept=".csv,.txt">
                        </div>
                        <button class="btn btn-primary btn-block mt-3"><i class="fas fa-search mr-1"></i> Analisar arquivo</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if($linhas !== null)
        <div class="row">
            <div class="col-4">
                <div class="imp-stat">
                    <div class="imp-stat__valor">{{ count($linhas) }}</div>
                    <div class="imp-stat__rotulo">linhas no arquivo</div>
                </div>
            </div>
            <div class="col-4">
                <div class="imp-stat imp-stat--ok">
                    <div class="imp-stat__valor">{{ count($linhas) - $totalErros }}</div>
                    <div class="imp-stat__rotulo">válidas para importar</div>
                </div>
            </div>
            <div class="col-4">
                <div class="imp-stat imp-stat--erro">
                    <div class="imp-stat__valor">{{ $totalErros }}</div>
                    <div class="imp-stat__rotulo">com erro</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title font-weight-bold"><i class="fas fa-list-check mr-1"></i> Conferência antes de gravar</h3>
                @if(count($linhas) - $totalErros > 0)
                    <form method="POST" action="{{ route('importacao.confirmar') }}" onsubmit="return confirm('Confirmar a importação das linhas válidas?')">
                        @csrf
                        <button class="btn btn-success"><i class="fas fa-check mr-1"></i> Importar {{ count($linhas) - $totalErros }} linha(s) válida(s)</button>
                    </form>
                @else
                    <span class="badge badge-danger">Nenhuma linha válida — corrija o arquivo e reenvie</span>
                @endif
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr><th>#</th><th>Aluno</th><th>Nascimento</th><th>Responsável</th><th>CPF</th><th>Contato</th><th>Situação</th></tr>
                    </thead>
                    <tbody>
                        @foreach($linhas as $item)
                            <tr class="{{ $item['erros'] !== [] ? 'table-danger' : '' }}">
                                <td>{{ $item['linha'] }}</td>
                                <td>{{ $item['dados']['nome_aluno'] }}</td>
                                <td>{{ $item['dados']['data_nascimento'] }}</td>
                                <td>{{ $item['dados']['nome_responsavel'] }}</td>
                                <td>{{ $item['dados']['cpf_responsavel'] }}</td>
                                <td><small>{{ $item['dados']['telefone_responsavel'] }} {{ $item['dados']['email_responsavel'] }}</small></td>
                                <td>
                                    @if($item['erros'] === [])
                                        <span class="ux-card__badge ux-card__badge--green">válida</span>
                                    @else
                                        <small class="text-danger">{{ implode('; ', $item['erros']) }}</small>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@stop

@push('js')
<script>
    // Dropzone: clique abre o seletor e o nome do arquivo aparece.
    $(function () {
        var zone = document.getElementById('impDropzone');
        var input = document.getElementById('impArquivo');
        var texto = document.getElementById('impDropzoneTexto');
        if (!zone) return;

        zone.addEventListener('click', function () { input.click(); });
        zone.addEventListener('dragover', function (e) { e.preventDefault(); zone.classList.add('imp-dropzone--over'); });
        zone.addEventListener('dragleave', function () { zone.classList.remove('imp-dropzone--over'); });
        zone.addEventListener('drop', function (e) {
            e.preventDefault();
            zone.classList.remove('imp-dropzone--over');
            if (e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                input.dispatchEvent(new Event('change'));
            }
        });
        input.addEventListener('change', function () {
            if (input.files.length) {
                texto.innerHTML = '<strong>' + input.files[0].name + '</strong> pronto para análise';
                zone.classList.add('imp-dropzone--cheio');
            }
        });
    });
</script>
@endpush

@push('css')
    @include('partials.ux-index-styles')
<style>
    .imp-passos { margin-bottom: 1rem; }
    .imp-passo {
        display: flex; align-items: center; gap: .7rem;
        background: #fff; border: 1px solid #e5e9f0; border-radius: 10px;
        padding: .7rem .9rem; height: 100%; opacity: .65;
    }
    .imp-passo--ativo { opacity: 1; border-color: #2563eb; box-shadow: 0 2px 8px rgba(37,99,235,.12); }
    .imp-passo--feito { opacity: 1; border-color: #bbf7d0; background: #f0fdf4; }
    .imp-passo__num {
        width: 30px; height: 30px; border-radius: 50%; flex: none;
        background: #2563eb; color: #fff; font-weight: 800; font-size: .85rem;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .imp-passo--feito .imp-passo__num { background: #16a34a; }
    .imp-passo__titulo { font-weight: 700; font-size: .85rem; color: #1f2937; }
    .imp-passo__desc { font-size: .74rem; color: #64748b; line-height: 1.3; }

    .imp-dropzone {
        position: relative; border: 2px dashed #cbd5e1; border-radius: 12px;
        background: #fbfcfe; text-align: center; padding: 2rem 1rem; cursor: pointer;
        transition: border-color .15s, background .15s;
    }
    .imp-dropzone:hover, .imp-dropzone--over { border-color: #2563eb; background: #eff6ff; }
    .imp-dropzone--cheio { border-color: #16a34a; background: #f0fdf4; border-style: solid; }
    .imp-dropzone input[type="file"] {
        position: absolute; inset: 0; opacity: 0; cursor: pointer;
    }
    .imp-dropzone__icone { font-size: 2rem; color: #94a3b8; display: block; margin-bottom: .5rem; }
    .imp-dropzone--cheio .imp-dropzone__icone { color: #16a34a; }
    .imp-dropzone__texto { font-size: .9rem; color: #475569; pointer-events: none; }
    .imp-dropzone__hint { font-size: .72rem; color: #94a3b8; margin-top: .25rem; pointer-events: none; }

    .imp-stat {
        background: #fff; border: 1px solid #e5e9f0; border-radius: 10px;
        text-align: center; padding: .8rem .5rem; margin-bottom: 1rem;
    }
    .imp-stat__valor { font-size: 1.5rem; font-weight: 800; color: #1f2937; }
    .imp-stat--ok .imp-stat__valor { color: #16a34a; }
    .imp-stat--erro .imp-stat__valor { color: #dc2626; }
    .imp-stat__rotulo { font-size: .72rem; color: #64748b; text-transform: uppercase; letter-spacing: .04em; }
</style>
@endpush
