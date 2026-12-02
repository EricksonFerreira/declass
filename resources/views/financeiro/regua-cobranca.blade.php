@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <x-page-title :title="$titulo" subtitle="Lembretes automáticos de mensalidades por portal e e-mail" />
@stop

@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">Regras de lembrete</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Momento do disparo</th>
                                <th>Canais</th>
                                <th class="text-center" title="Lembretes já disparados por esta regra">Envios</th>
                                <th class="text-center">Ativa</th>
                                <th class="text-right"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($regras as $regra)
                                <tr>
                                    <td>
                                        <strong>{{ $regra->momento_label }}</strong>
                                        <small class="text-muted d-block">dias: {{ $regra->dias }}</small>
                                    </td>
                                    <td>{{ $regra->canais_label }}</td>
                                    <td class="text-center"><span class="badge badge-secondary">{{ $regra->envios_count }}</span></td>
                                    <td class="text-center">
                                        @if($regra->ativo)
                                            <span class="badge badge-success">Sim</span>
                                        @else
                                            <span class="badge badge-secondary">Não</span>
                                        @endif
                                    </td>
                                    <td class="text-right text-nowrap">
                                        <button type="button" class="btn btn-xs btn-warning" data-toggle="modal" data-target="#modal-editar-{{ $regra->id }}" title="Editar"><i class="fa fa-edit"></i></button>
                                        <x-delete-button :action="route('regua_cobranca.destroy', $regra->id)" titulo="Excluir" mensagem="Remover esta regra da régua?" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="fas fa-bell-slash fa-2x mb-2 d-block"></i>
                                        Nenhuma regra configurada — sem régua, não há lembretes automáticos.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title font-weight-bold">Nova regra</h3></div>
            <form method="POST" action="{{ route('regua_cobranca.store') }}">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label>Dias em relação ao vencimento</label>
                        <input type="number" name="dias" class="form-control" value="{{ old('dias', -3) }}" min="-60" max="60" required>
                        <small class="text-muted">
                            Negativo = antes (ex.: -3 = três dias antes); 0 = no dia; positivo = após (ex.: 7 = uma semana de atraso).
                        </small>
                    </div>
                    <div class="form-group mb-2">
                        <label class="d-block">Canais de envio</label>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="canal_app" name="canal_app" value="1" {{ old('canal_app', true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="canal_app">Portal (notificação no sino)</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="canal_email" name="canal_email" value="1" {{ old('canal_email', true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="canal_email">E-mail dos responsáveis</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="canal_whatsapp" name="canal_whatsapp" value="1" {{ old('canal_whatsapp') ? 'checked' : '' }}>
                            <label class="form-check-label" for="canal_whatsapp">WhatsApp (fila de envio manual)</label>
                        </div>
                    </div>
                    <input type="hidden" name="ativo" value="1">
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> Adicionar regra</button>
                </div>
            </form>
        </div>

        <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-info-circle mr-1"></i> Como funciona</h3></div>
            <div class="card-body small text-muted">
                <ol class="pl-3 mb-0">
                    <li class="mb-2">Uma vez por dia, o sistema procura mensalidades pendentes cujo vencimento bate com o momento de cada regra.</li>
                    <li class="mb-2">Cada regra dispara <strong>uma única vez por mensalidade</strong> — a família não recebe o mesmo lembrete repetido.</li>
                    <li class="mb-2">O e-mail vai para os responsáveis cadastrados no aluno (e para a conta do aluno, quando houver).</li>
                    <li>Mensalidades pagas ou canceladas não recebem mais lembretes.</li>
                </ol>
            </div>
        </div>
    </div>
</div>

@foreach($regras as $regra)
    <div class="modal fade" id="modal-editar-{{ $regra->id }}" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('regua_cobranca.update', $regra->id) }}" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Editar regra</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Dias em relação ao vencimento</label>
                        <input type="number" name="dias" class="form-control" value="{{ $regra->dias }}" min="-60" max="60" required>
                        <small class="text-muted">Negativo = antes; 0 = no dia; positivo = após.</small>
                    </div>
                    <div class="form-group">
                        <label class="d-block">Canais de envio</label>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="edit_canal_app_{{ $regra->id }}" name="canal_app" value="1" {{ $regra->canal_app ? 'checked' : '' }}>
                            <label class="form-check-label" for="edit_canal_app_{{ $regra->id }}">Portal (notificação no sino)</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="edit_canal_email_{{ $regra->id }}" name="canal_email" value="1" {{ $regra->canal_email ? 'checked' : '' }}>
                            <label class="form-check-label" for="edit_canal_email_{{ $regra->id }}">E-mail dos responsáveis</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="edit_canal_whatsapp_{{ $regra->id }}" name="canal_whatsapp" value="1" {{ $regra->canal_whatsapp ? 'checked' : '' }}>
                            <label class="form-check-label" for="edit_canal_whatsapp_{{ $regra->id }}">WhatsApp (fila de envio manual)</label>
                        </div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="edit_ativo_{{ $regra->id }}" name="ativo" value="1" {{ $regra->ativo ? 'checked' : '' }}>
                        <label class="form-check-label" for="edit_ativo_{{ $regra->id }}">Regra ativa</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Salvar</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@stop
