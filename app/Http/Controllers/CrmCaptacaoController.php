<?php

namespace App\Http\Controllers;

use App\Models\CrmFunilEtapa;
use App\Models\CrmLead;
use App\Models\CrmLeadInteracao;
use App\Models\Escola;
use App\Services\BreadcrumbService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRM de captacao de alunos: kanban do funil com leads,
 * movimentacao entre etapas, timeline de interacoes com
 * follow-up e gestao das etapas.
 */
class CrmCaptacaoController extends BaseController
{
    public function __construct(
        private BreadcrumbService $breadcrumbService,
    ) {
        $this->middleware('can:crm.index')->only('index');
        $this->middleware('can:crm.store')->only(['store', 'interacao']);
        $this->middleware('can:crm.update')->only(['update', 'mover']);
        $this->middleware('can:crm.show')->only('show');
    }

    /** Kanban do funil: colunas por etapa com cards de leads. */
    public function index(Request $request)
    {
        $this->seeedarEtapasSeVazio();

        $etapas = CrmFunilEtapa::query()
            ->where('ativo', true)
            ->orderBy('ordem')
            ->with(['leads' => fn ($q) => $q
                ->whereNull('deleted_at')
                ->with(['escola:id,nome', 'responsavelUser:id,name'])
                ->orderByDesc('id')
                ->limit(60),
            ])
            ->get();

        $stats = [
            'ativos' => CrmLead::query()->whereHas('etapa', fn ($q) => $q->where('tipo', 'aberta'))->count(),
            'ganhos_mes' => CrmLead::query()->whereHas('etapa', fn ($q) => $q->where('tipo', 'ganho'))
                ->whereMonth('fechado_em', now()->month)->whereYear('fechado_em', now()->year)->count(),
            'perdidos_mes' => CrmLead::query()->whereHas('etapa', fn ($q) => $q->where('tipo', 'perdido'))
                ->whereMonth('fechado_em', now()->month)->whereYear('fechado_em', now()->year)->count(),
        ];

        // follow-ups vencendo: proximas acoes de interacoes ate amanha
        $followups = CrmLeadInteracao::query()
            ->with(['lead:id,nome_responsavel,nome_aluno,etapa_id', 'lead.etapa:id,nome,cor'])
            ->whereNotNull('proxima_acao_em')
            ->where('proxima_acao_em', '<=', now()->addDay()->endOfDay())
            ->whereHas('lead.etapa', fn ($q) => $q->where('tipo', 'aberta'))
            ->orderBy('proxima_acao_em')
            ->limit(10)
            ->get();

        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('Captação de Alunos', 'Captação');

        return view('crm.index', [
            'titulo' => 'Captação de Alunos',
            'breadcrumb' => $breadcrumb,
            'etapas' => $etapas,
            'stats' => $stats,
            'followups' => $followups,
            'escolas' => Escola::query()->orderBy('nome')->get(['id', 'nome']),
            'origens' => CrmLead::ORIGENS,
        ]);
    }

    /** Cadastra um lead novo na primeira etapa aberta do funil. */
    public function store(Request $request)
    {
        $dados = $this->validarLead($request);

        $etapaInicial = CrmFunilEtapa::query()
            ->where('ativo', true)->where('tipo', 'aberta')
            ->orderBy('ordem')->first();
        abort_if(! $etapaInicial, 422, 'Configure as etapas do funil antes de cadastrar leads.');

        CrmLead::create(array_merge($dados, ['etapa_id' => $etapaInicial->id]));

        return redirect()->route('crm.index')->with('success', 'Lead cadastrado no funil.');
    }

    /** Edita os dados cadastrais do lead (mantem a etapa atual). */
    public function update(Request $request, int $id)
    {
        $lead = CrmLead::query()->findOrFail($id);
        $lead->update($this->validarLead($request));

        return redirect()->route('crm.show', $lead->id)->with('success', 'Lead atualizado.');
    }

    /** Move o lead de etapa; etapa de perda exige motivo. */
    public function mover(Request $request, int $id)
    {
        $dados = $request->validate([
            'etapa_id' => ['required', 'integer', 'exists:crm_funil_etapas,id'],
            'perdido_motivo' => ['nullable', 'string', 'max:255'],
        ]);

        $lead = CrmLead::query()->findOrFail($id);
        $etapa = CrmFunilEtapa::query()->findOrFail((int) $dados['etapa_id']);

        if ($etapa->tipo === 'perdido' && empty($dados['perdido_motivo'])) {
            return back()->withErrors(['perdido_motivo' => 'Informe o motivo da perda.'])->withInput();
        }

        $lead->update([
            'etapa_id' => $etapa->id,
            'perdido_motivo' => $etapa->tipo === 'perdido' ? $dados['perdido_motivo'] : null,
            'fechado_em' => $etapa->tipo === 'aberta' ? null : now(),
        ]);

        return redirect()->route('crm.index')->with('success', 'Lead movido para '.$etapa->nome.'.');
    }

    /** Detalhe do lead: dados, timeline de interacoes e follow-up. */
    public function show(int $id)
    {
        $lead = CrmLead::query()
            ->with(['etapa', 'escola', 'anoLetivo', 'responsavelUser:id,name', 'interacoes.user:id,name'])
            ->findOrFail($id);

        $etapas = CrmFunilEtapa::query()->where('ativo', true)->orderBy('ordem')->get();
        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbShow(
            'Captação', 'crm.index', $lead->nome_responsavel
        );

        return view('crm.show', [
            'titulo' => 'Lead — '.$lead->nome_responsavel,
            'breadcrumb' => $breadcrumb,
            'lead' => $lead,
            'etapas' => $etapas,
            'escolas' => Escola::query()->orderBy('nome')->get(['id', 'nome']),
            'origens' => CrmLead::ORIGENS,
            'tiposInteracao' => CrmLeadInteracao::TIPOS,
        ]);
    }

    /** Registra interacao na timeline com follow-up opcional. */
    public function interacao(Request $request, int $id)
    {
        $lead = CrmLead::query()->findOrFail($id);

        $dados = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(CrmLeadInteracao::TIPOS))],
            'descricao' => ['required', 'string', 'max:4000'],
            'proxima_acao_em' => ['nullable', 'date'],
        ]);

        CrmLeadInteracao::create(array_merge($dados, [
            'lead_id' => $lead->id,
            'user_id' => auth()->id(),
        ]));

        return redirect()->route('crm.show', $lead->id)->with('success', 'Interação registrada.');
    }

    /** Cria uma etapa nova no funil. */
    public function storeEtapa(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:60'],
            'cor' => ['required', 'string', 'max:7'],
            'tipo' => ['required', Rule::in(['aberta', 'ganho', 'perdido'])],
        ]);

        $ordem = (int) CrmFunilEtapa::query()->max('ordem') + 1;
        CrmFunilEtapa::create(array_merge($dados, ['ordem' => $ordem]));

        return redirect()->route('crm.index')->with('success', 'Etapa criada.');
    }

    /** Remove etapa sem leads; etapa em uso nao pode ser removida. */
    public function destroyEtapa(int $id)
    {
        $etapa = CrmFunilEtapa::query()->withCount('leads')->findOrFail($id);

        if ($etapa->leads_count > 0) {
            return back()->withErrors(['etapa' => 'Etapa em uso por leads — mova-os antes de remover.']);
        }

        $etapa->delete();

        return redirect()->route('crm.index')->with('success', 'Etapa removida.');
    }

    private function validarLead(Request $request): array
    {
        return $request->validate([
            'nome_responsavel' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'nome_aluno' => ['nullable', 'string', 'max:255'],
            'serie_pretendida' => ['nullable', 'string', 'max:80'],
            'escola_id' => ['nullable', 'integer', 'exists:escolas,id'],
            'ano_letivo_id' => ['nullable', 'integer', 'exists:anos_letivos,id'],
            'origem' => ['required', Rule::in(array_keys(CrmLead::ORIGENS))],
            'observacoes' => ['nullable', 'string', 'max:4000'],
        ]);
    }

    /** Semeia as etapas padrao quando o tenant ainda nao tem nenhuma. */
    private function seeedarEtapasSeVazio(): void
    {
        if (CrmFunilEtapa::query()->exists()) {
            return;
        }

        foreach (CrmFunilEtapa::ETAPAS_PADRAO as $etapa) {
            CrmFunilEtapa::create($etapa);
        }
    }
}
