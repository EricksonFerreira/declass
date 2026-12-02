@extends('adminlte::page')
@section('title', $titulo)
@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title font-weight-bold"><i class="far fa-calendar-check mr-1"></i> Meus agendamentos</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped mb-0">
                <thead><tr><th>Data</th><th>Horário</th><th>Com quem</th><th>Assunto</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse($meusAgendamentos as $agendamento)
                        <tr>
                            <td>{{ $agendamento->slot->data->format('d/m/Y') }}</td>
                            <td>{{ $agendamento->slot->hora_formatada }}</td>
                            <td>{{ $agendamento->slot->atendente->name ?? 'Equipe' }}</td>
                            <td>{{ $agendamento->assunto }}</td>
                            <td><span class="badge badge-{{ $agendamento->status_cor }}">{{ $agendamento->status_label }}</span></td>
                            <td class="text-right">
                                @if($agendamento->status === 'agendado' && ! $agendamento->slot->passado)
                                    <form method="POST" action="{{ route('portal.agendamentos.cancelar', $agendamento) }}" onsubmit="return confirm('Cancelar este agendamento?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-times mr-1"></i> Cancelar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Você ainda não tem atendimentos agendados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card-outline card-success">
        <div class="card-header"><h3 class="card-title font-weight-bold"><i class="far fa-calendar-plus mr-1"></i> Horários disponíveis</h3></div>
        <div class="card-body">
            @if($slots->isEmpty())
                <p class="text-muted mb-0">Nenhum horário aberto no momento — a escola avisa quando novos horários forem liberados.</p>
            @else
                <div class="row">
                    @foreach($slots as $slot)
                        <div class="col-md-4 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100">
                                <div class="font-weight-bold">{{ $slot->data->format('d/m/Y') }} — {{ $slot->hora_formatada }}</div>
                                <div class="text-muted small mb-2">
                                    {{ $slot->duracao_min }} min · {{ $slot->atendente->name ?? 'Equipe' }}
                                </div>
                                <form method="POST" action="{{ route('portal.agendamentos.store') }}">
                                    @csrf
                                    <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                                    <div class="form-group">
                                        <input type="text" name="assunto" class="form-control form-control-sm" required maxlength="150" placeholder="Assunto (ex.: desempenho do aluno)">
                                    </div>
                                    @if($alunos->count() > 1)
                                        <div class="form-group">
                                            <select name="aluno_id" class="form-control form-control-sm">
                                                <option value="">Aluno relacionado (opcional)</option>
                                                @foreach($alunos as $aluno)
                                                    <option value="{{ $aluno->id }}">{{ $aluno->pessoa->nome }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @elseif($alunos->count() === 1)
                                        <input type="hidden" name="aluno_id" value="{{ $alunos->first()->id }}">
                                    @endif
                                    <button type="submit" class="btn btn-sm btn-success btn-block"><i class="fas fa-check mr-1"></i> Agendar</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@stop
