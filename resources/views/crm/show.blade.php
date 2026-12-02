@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Dados, movimentação no funil e histórico de contatos" />
@stop

@push('css')
<style>
    .crm-timeline { position: relative; padding-left: 28px; }
    .crm-timeline:before { content: ''; position: absolute; left: 9px; top: 4px; bottom: 4px; width: 2px; background: #e2e8f0; }
    .crm-tl-item { position: relative; padding-bottom: 1.1rem; }
    .crm-tl-item .dot { position: absolute; left: -28px; top: 2px; width: 20px; height: 20px; border-radius: 50%; background: #fff; border: 2px solid #3b82f6; display: flex; align-items: center; justify-content: center; font-size: .55rem; color: #3b82f6; }
    .crm-tl-item .tl-head { font-size: .74rem; color: #64748b; }
    .crm-tl-item .tl-body { background: #f8fafc; border: 1px solid #e8edf5; border-radius: 10px; padding: .55rem .75rem; font-size: .82rem; margin-top: .2rem; white-space: pre-line; }
    .crm-tl-item .tl-fup { font-size: .68rem; color: #b45309; font-weight: 700; margin-top: .25rem; }
</style>
@endpush

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header d-flex align-items-center" style="gap:.5rem;">
                    <span style="width:12px;height:12px;border-radius:50%;background:{{ $lead->etapa->cor ?? '#3b82f6' }};"></span>
                    <h3 class="card-title mb-0">{{ $lead->etapa->nome ?? '—' }}</h3>
                    @if($lead->fechado_em)
                        <span class="badge badge-secondary">Fechado em {{ $lead->fechado_em->format('d/m/Y') }}</span>
                    @endif
                    <div class="ml-auto">
                        <a href="{{ route('crm.index') }}" class="btn btn-sm btn-secondary">Voltar ao funil</a>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('crm.update', $lead->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-row">
                            <div class="form-group col-md-7">
                                <label>Responsável *</label>
                                <input type="text" name="nome_responsavel" class="form-control" required value="{{ old('nome_responsavel', $lead->nome_responsavel) }}">
                            </div>
                            <div class="form-group col-md-5">
                                <label>Telefone / WhatsApp</label>
                                <input type="text" name="telefone" class="form-control" value="{{ old('telefone', $lead->telefone) }}">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>E-mail</label>
                                <input type="email" name="email" class="form-control" value="{{ old('email', $lead->email) }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label>Origem *</label>
                                <select name="origem" class="form-control" required>
                                    @foreach($origens as $valor => $label)
                                        <option value="{{ $valor }}" @selected($lead->origem === $valor)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Aluno</label>
                                <input type="text" name="nome_aluno" class="form-control" value="{{ old('nome_aluno', $lead->nome_aluno) }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label>Série pretendida</label>
                                <input type="text" name="serie_pretendida" class="form-control" value="{{ old('serie_pretendida', $lead->serie_pretendida) }}">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Escola de interesse</label>
                                <select name="escola_id" class="form-control">
                                    <option value="">—</option>
                                    @foreach($escolas as $escola)
                                        <option value="{{ $escola->id }}" @selected((int) $lead->escola_id === (int) $escola->id)>{{ $escola->nome }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label>Observações</label>
                                <input type="text" name="observacoes" class="form-control" value="{{ old('observacoes', $lead->observacoes) }}">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Salvar dados</button>
                        @if($lead->telefone_wa)
                            <a href="https://wa.me/{{ $lead->telefone_wa }}" target="_blank" class="btn btn-success btn-sm">
                                <i class="fab fa-whatsapp"></i> Chamar no WhatsApp
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-arrows-alt"></i> Mover no funil</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('crm.mover', $lead->id) }}">
                        @csrf
                        <div class="form-group">
                            <label>Nova etapa</label>
                            <select name="etapa_id" class="form-control" id="etapaMover">
                                @foreach($etapas as $etapa)
                                    <option value="{{ $etapa->id }}" data-tipo="{{ $etapa->tipo }}" @selected((int) $lead->etapa_id === (int) $etapa->id)>{{ $etapa->nome }} ({{ $etapa->tipo_label }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group" id="campoMotivoPerda" style="display:none;">
                            <label>Motivo da perda *</label>
                            <input type="text" name="perdido_motivo" class="form-control" maxlength="255" value="{{ old('perdido_motivo', $lead->perdido_motivo) }}" placeholder="Ex.: preço, escolheu outra escola, sem retorno">
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-arrows-alt"></i> Mover</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-comments"></i> Registrar contato</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('crm.interacao', $lead->id) }}">
                        @csrf
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Tipo *</label>
                                <select name="tipo" class="form-control" required>
                                    @foreach($tiposInteracao as $valor => $label)
                                        <option value="{{ $valor }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-8">
                                <label>Próxima ação em (follow-up)</label>
                                <input type="datetime-local" name="proxima_acao_em" class="form-control">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Descrição *</label>
                            <textarea name="descricao" class="form-control" rows="2" required placeholder="Ex.: Liguei, a mãe pediu para retornar na sexta com valores da mensalidade"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Registrar</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-stream"></i> Timeline ({{ $lead->interacoes->count() }})</h3></div>
                <div class="card-body">
                    <div class="crm-timeline">
                        @forelse($lead->interacoes as $interacao)
                            <div class="crm-tl-item">
                                <span class="dot"><i class="fas {{ $interacao->tipo_icone }}"></i></span>
                                <div class="tl-head">
                                    <strong>{{ $interacao->tipo_label }}</strong> por {{ $interacao->user->name ?? 'usuário' }}
                                    — {{ $interacao->created_at?->format('d/m/Y H:i') }}
                                </div>
                                <div class="tl-body">{{ $interacao->descricao }}</div>
                                @if($interacao->proxima_acao_em)
                                    <div class="tl-fup"><i class="fas fa-bell"></i> Próxima ação: {{ $interacao->proxima_acao_em->format('d/m/Y H:i') }}</div>
                                @endif
                            </div>
                        @empty
                            <div class="text-muted text-center py-3" style="font-size:.8rem;">Nenhum contato registrado ainda — registre o primeiro acima.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
<script>
    (function () {
        var select = document.getElementById('etapaMover');
        var campo = document.getElementById('campoMotivoPerda');
        function alternar() {
            var tipo = select.options[select.selectedIndex].getAttribute('data-tipo');
            campo.style.display = tipo === 'perdido' ? '' : 'none';
        }
        select.addEventListener('change', alternar);
        alternar();
    })();
</script>
@endpush
