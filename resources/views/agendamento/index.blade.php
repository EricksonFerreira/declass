@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    <div class="card card-outline card-primary collapsed-card">
        <div class="card-header">
            <h3 class="card-title font-weight-bold"><i class="fas fa-plus mr-1"></i> Abrir horário de atendimento</h3>
            <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('agendamento.slots.store') }}" class="form-inline flex-wrap" style="gap:.75rem">
                @csrf
                <input type="date" name="data" class="form-control" required min="{{ now()->toDateString() }}">
                <input type="time" name="hora_inicio" class="form-control" required>
                <select name="duracao_min" class="form-control">
                    <option value="20">20 min</option>
                    <option value="30" selected>30 min</option>
                    <option value="45">45 min</option>
                    <option value="60">1 hora</option>
                </select>
                <select name="vagas" class="form-control">
                    <option value="1">1 vaga</option>
                    <option value="2">2 vagas</option>
                    <option value="3">3 vagas</option>
                </select>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Abrir horário</button>
            </form>
            <small class="text-muted d-block mt-2">A família reserva pelo portal. Você atende e dá baixa aqui como realizado.</small>
        </div>
    </div>

    @forelse($slots as $slot)
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <strong>{{ $slot->data->format('d/m/Y') }} ({{ $slot->data->translatedFormat('D') }})</strong>
                    às {{ $slot->hora_formatada }} — {{ $slot->duracao_min }} min
                    <span class="text-muted ml-2"><i class="fas fa-user mr-1"></i>{{ $slot->atendente->name ?? 'Equipe' }}</span>
                </div>
                <div>
                    <span class="badge badge-info">{{ $slot->vagas_disponiveis }} de {{ $slot->vagas }} vaga(s) livre(s)</span>
                    @if($slot->agendamentosAtivos->isEmpty())
                        <form method="POST" action="{{ route('agendamento.slots.destroy', $slot) }}" class="d-inline" onsubmit="return confirm('Remover este horário?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-trash"></i></button>
                        </form>
                    @endif
                </div>
            </div>
            @if($slot->agendamentosAtivos->isNotEmpty())
                <div class="card-body table-responsive p-0">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Responsável</th><th>Aluno</th><th>Assunto</th><th>Status</th><th class="text-right">Ações</th></tr></thead>
                        <tbody>
                            @foreach($slot->agendamentosAtivos as $agendamento)
                                <tr>
                                    <td>{{ $agendamento->responsavel->name ?? '—' }}</td>
                                    <td>{{ $agendamento->aluno->pessoa->nome ?? '—' }}</td>
                                    <td>{{ $agendamento->assunto }}</td>
                                    <td><span class="badge badge-{{ $agendamento->status_cor }}">{{ $agendamento->status_label }}</span></td>
                                    <td class="text-right">
                                        @if($agendamento->status === 'agendado')
                                            <form method="POST" action="{{ route('agendamento.realizado', $agendamento) }}" class="d-inline">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-success"><i class="fas fa-check mr-1"></i> Realizado</button>
                                            </form>
                                            <form method="POST" action="{{ route('agendamento.cancelar', $agendamento) }}" class="d-inline" onsubmit="return confirm('Cancelar este agendamento? A vaga será liberada.')">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="card-body py-2 text-muted"><small>Nenhuma reserva ainda.</small></div>
            @endif
        </div>
    @empty
        <div class="alert alert-info">Nenhum horário aberto nos próximos dias — abra o primeiro acima.</div>
    @endforelse

    @if($slots->hasPages())
        {{ $slots->links() }}
    @endif
@stop
