<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\Agendamento;
use App\Models\AgendamentoSlot;
use App\Models\User;
use App\Services\BreadcrumbService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Agenda de atendimento da equipe (coordenacao/secretaria): abertura
 * de horarios para a familia reservar pelo portal, acompanhamento dos
 * agendamentos e baixa como realizado. A listagem e centrada no mes
 * visivel — calendario e lista mostram o mesmo recorte filtrado.
 */
class AgendamentoController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        private BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Agendamentos';
        $this->nomeFiltro = 'agendamento';

        $this->middleware('can:agendamento.index')->only('index');
        $this->middleware('can:agendamento.slots.store')->only('store');
        $this->middleware('can:agendamento.slots.destroy')->only('destroy');
        $this->middleware('can:agendamento.realizado')->only('realizado');
        $this->middleware('can:agendamento.cancelar')->only('cancelar');
        $this->middleware('can:agendamento.filtro')->only('filtro');
        $this->middleware('can:agendamento.removerFiltro')->only('removerFiltro');
    }

    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);

        $mesParam = (string) request('mes', '');
        $mesCarbon = preg_match('/^\d{4}-\d{2}$/', $mesParam)
            ? \Carbon\Carbon::createFromFormat('Y-m-d', $mesParam.'-01')->startOfMonth()
            : now()->startOfMonth();

        // O calendario cobre semanas cheias — slots das pontas de
        // semana vizinha tambem entram na grade.
        $inicio = $mesCarbon->copy()->startOfWeek();
        $fim = $mesCarbon->copy()->endOfMonth()->endOfWeek();

        $query = AgendamentoSlot::query()
            ->with(['atendente', 'agendamentos.responsavel', 'agendamentos.aluno.pessoa'])
            ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
            ->orderBy('data')
            ->orderBy('hora_inicio');

        $slots = $this->aplicarFiltros($query, $itensFiltered)->get();

        // Payload dos slots para o calendario, modal e lista — tudo
        // pre-formatado (a blade nao chama metodo de model), inclusive
        // as urls de acao e os gates de permissao ja resolvidos.
        $usuario = auth()->user();
        $podeRealizado = $usuario->hasPermissao('agendamento.realizado');
        $podeCancelar = $usuario->hasPermissao('agendamento.cancelar');
        $podeRemoverSlot = $usuario->hasPermissao('agendamento.slots.destroy');

        $corStatus = ['agendado' => 'blue', 'realizado' => 'green', 'cancelado' => 'gray'];

        $slotsJson = $slots->keyBy('id')->map(function ($slot) use ($podeRealizado, $podeCancelar, $podeRemoverSlot, $corStatus) {
            $agendamentosAtivos = $slot->agendamentos->where('status', '!=', 'cancelado');
            $reservadas = $agendamentosAtivos->count();
            $vagasLivres = max(0, $slot->vagas - $reservadas);

            // Estado visual da celula do calendario.
            $estado = match (true) {
                $slot->passado => 'passado',
                $vagasLivres === 0 => 'lotado',
                $reservadas > 0 => 'parcial',
                default => 'livre',
            };

            return [
                'id' => $slot->id,
                'dataKey' => $slot->data->toDateString(),
                'data' => $slot->data->format('d/m/Y'),
                'dataLonga' => ucfirst($slot->data->locale('pt_BR')->translatedFormat('l, d \d\e F \d\e Y')),
                'hora' => $slot->hora_formatada,
                'duracao' => $slot->duracao_min,
                'atendente' => $slot->atendente->name ?? 'Equipe',
                'vagas' => $slot->vagas,
                'reservadas' => $reservadas,
                'vagasLivres' => $vagasLivres,
                'passado' => $slot->passado,
                'estado' => $estado,
                'destroyUrl' => $podeRemoverSlot && $agendamentosAtivos->isEmpty()
                    ? route('agendamento.slots.destroy', $slot)
                    : null,
                'agendamentos' => $slot->agendamentos->sortBy('id')->map(function ($ag) use ($podeRealizado, $podeCancelar, $corStatus) {
                    return [
                        'responsavel' => $ag->responsavel->name ?? '—',
                        'aluno' => $ag->aluno->pessoa->nome ?? '—',
                        'assunto' => $ag->assunto,
                        'status' => $ag->status,
                        'statusLabel' => $ag->status_label,
                        'statusCor' => $corStatus[$ag->status] ?? 'gray',
                        'observacoes' => $ag->observacoes,
                        'realizadoUrl' => $podeRealizado && $ag->status === 'agendado'
                            ? route('agendamento.realizado', $ag)
                            : null,
                        'cancelarUrl' => $podeCancelar && $ag->status === 'agendado'
                            ? route('agendamento.cancelar', $ag)
                            : null,
                    ];
                })->values(),
            ];
        });

        // Grade do mes: os arrays ja formatados agrupados por dia.
        $slotsPorDia = $slotsJson->groupBy('dataKey');

        $semanas = [];
        $cursor = $inicio->copy();

        while ($cursor->lte($fim)) {
            $semana = [];
            for ($i = 0; $i < 7; $i++, $cursor->addDay()) {
                $semana[] = [
                    'data' => $cursor->copy(),
                    'do_mes' => $cursor->month === $mesCarbon->month,
                    'slots' => collect($slotsPorDia[$cursor->toDateString()] ?? [])->values(),
                ];
            }
            $semanas[] = $semana;
        }

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('agendamento.index', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Agendamentos', 'Acompanhamento'),
            'slotsPorDia' => $slotsPorDia,
            'semanas' => $semanas,
            'mesCarbon' => $mesCarbon,
            'mesAnterior' => $mesCarbon->copy()->subMonth()->format('Y-m'),
            'mesProximo' => $mesCarbon->copy()->addMonth()->format('Y-m'),
            'mesAtual' => now()->format('Y-m'),
            'ehMesAtual' => $mesCarbon->isSameMonth(now()),
            'filters' => $filters,
            'itensFiltered' => $itensFiltered,
            'additionalFilters' => $additionalFilters,
            'nomeFiltro' => $this->nomeFiltro,
            'slotsJson' => $slotsJson,
            'podeAbrirSlot' => $usuario->hasPermissao('agendamento.slots.store'),
        ]);
    }

    public function filtro(Request $request)
    {
        $this->criarFiltros($request, $this->nomeFiltro);

        return $this->redirecionaRotaRedirect($this->nomeFiltro);
    }

    public function removerFiltro(Request $request)
    {
        $this->removeSessao($this->nomeFiltro, $request->input('atributo'));

        return $this->redirecionaRotaRedirect($this->nomeFiltro);
    }

    public function configurarSessao()
    {
        session()->put("$this->nomeFiltro.urlPadrao", 'agendamento');
        session()->put("$this->nomeFiltro.rotaRedirect", 'agendamento.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            ['name' => 'familia', 'label' => 'Família (responsável ou aluno)', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    public function obterFiltrosSecundarios(): array
    {
        return [
            [
                'name' => 'user_id', 'label' => 'Atendente', 'type' => 'select',
                'typeWhere' => 'where',
                'options' => User::query()
                    ->whereIn('id', AgendamentoSlot::query()->select('user_id')->distinct())
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all(),
            ],
            [
                'name' => 'status', 'label' => 'Situação', 'type' => 'select',
                'typeWhere' => 'where', 'options' => Agendamento::STATUS,
            ],
            [
                'name' => 'data', 'label' => 'Data', 'type' => 'date', 'typeWhere' => 'where',
            ],
        ];
    }

    /**
     * Aplica os filtros de sessao a query de slots — familia e status
     * atravessam a relacao com os agendamentos (reservas) do slot.
     */
    private function aplicarFiltros($query, array $filters)
    {
        foreach ($filters as $field => $value) {
            if (! is_array($value) || ! array_key_exists('valor', $value)) {
                continue;
            }

            $typeWhere = $value['typeWhere'] ?? 'where';
            $val = $value['valor'];

            if ($val === null || $val === '') {
                continue;
            }

            if ($field === 'familia') {
                $query->whereHas('agendamentos', function ($q) use ($val) {
                    $q->where(function ($q2) use ($val) {
                        $q2->whereHas('responsavel', fn ($r) => $r->where('name', 'like', '%'.$val.'%'))
                            ->orWhereHas('aluno.pessoa', fn ($p) => $p->where('nome', 'like', '%'.$val.'%'));
                    });
                });
            } elseif ($field === 'status') {
                $query->whereHas('agendamentos', fn ($q) => $q->where('status', $val));
            } elseif ($field === 'data') {
                $query->whereDate('data', $val);
            } elseif ($typeWhere === 'like') {
                $query->where($field, 'like', '%'.$val.'%');
            } else {
                $query->where($field, $val);
            }
        }

        return $query;
    }

    public function store(Request $request)
    {
        // Sem tenant no contexto (superadmin em visao consolidada) o
        // insert nao tem empresa_id — bloqueia com orientacao em vez
        // de estourar erro de banco.
        if (app(\App\Support\EmpresaContext::class)->empresaId() === null) {
            return back()->with('error', 'Selecione uma empresa no seletor do topo antes de abrir horários de atendimento.');
        }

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
