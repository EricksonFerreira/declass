<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Models\AgendamentoSlot;
use Illuminate\Http\Request;

/**
 * Agenda de atendimento da equipe (coordenacao/secretaria): abertura
 * de horarios para a familia reservar pelo portal, acompanhamento dos
 * agendamentos e baixa como realizado.
 */
class AgendamentoController extends Controller
{
    public function index()
    {
        $slots = AgendamentoSlot::query()
            ->with(['atendente', 'agendamentosAtivos.responsavel', 'agendamentosAtivos.aluno.pessoa'])
            ->where('data', '>=', now()->subDays(7)->toDateString())
            ->orderBy('data')
            ->orderBy('hora_inicio')
            ->paginate(30);

        return view('agendamento.index', [
            'titulo' => 'Agendamento de atendimento',
            'slots' => $slots,
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'data' => 'required|date|after_or_equal:today',
            'hora_inicio' => 'required|date_format:H:i',
            'duracao_min' => 'required|integer|min:10|max:240',
            'vagas' => 'required|integer|min:1|max:10',
        ]);

        $dados['user_id'] = auth()->id();
        $dados['ativo'] = true;

        AgendamentoSlot::create($dados);

        return back()->with('success', 'Horário de atendimento aberto.');
    }

    public function destroy(AgendamentoSlot $slot)
    {
        if ($slot->agendamentosAtivos()->exists()) {
            return back()->with('error', 'Horário com agendamentos ativos — cancele os agendamentos antes.');
        }

        $slot->delete();

        return back()->with('success', 'Horário removido.');
    }

    public function realizado(Agendamento $agendamento)
    {
        if ($agendamento->status !== 'agendado') {
            return back()->with('error', 'Só é possível dar baixa em atendimento agendado.');
        }

        $agendamento->update(['status' => 'realizado']);

        return back()->with('success', 'Atendimento marcado como realizado.');
    }

    public function cancelar(Agendamento $agendamento)
    {
        if ($agendamento->status !== 'agendado') {
            return back()->with('error', 'Este agendamento já foi encerrado.');
        }

        $agendamento->update(['status' => 'cancelado']);

        return back()->with('success', 'Agendamento cancelado — a vaga foi liberada.');
    }
}
