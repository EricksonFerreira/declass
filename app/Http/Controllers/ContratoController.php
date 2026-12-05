<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\Contrato;
use App\Models\Escola;
use App\Models\Matricula;
use App\Services\BreadcrumbService;
use App\Services\ContratoService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Gestao dos contratos de matricula pela secretaria: gerar a partir
 * da matricula ativa, acompanhar assinatura, baixar PDF e cancelar.
 */
class ContratoController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        private BreadcrumbService $breadcrumbService,
        private ContratoService $contratoService,
    ) {
        $this->titulo = 'Contratos de Matrícula';
        $this->nomeFiltro = 'contrato';

        $this->middleware('can:contrato.index')->only('index');
        $this->middleware('can:contrato.store')->only('store');
        $this->middleware('can:contrato.pdf')->only('pdf');
        $this->middleware('can:contrato.destroy')->only('cancelar');
        $this->middleware('can:contrato.store')->only(['assinarAnexo', 'assinarDigital']);
        $this->middleware('can:contrato.pdf')->only('anexo');
        $this->middleware('can:contrato.filtro')->only('filtro');
        $this->middleware('can:contrato.removerFiltro')->only('removerFiltro');
    }

    /** Contratos com matricula, aluno e situacao de assinatura. */
    public function index(\Illuminate\Http\Request $request)
    {
        $this->configurarSessao();

        $statusFiltro = in_array($request->query('status'), ['pendente', 'assinado', 'cancelado'], true)
            ? $request->query('status')
            : null;

        $itensFiltered = session("$this->nomeFiltro.filtro", []);
        $filtros = collect($itensFiltered)
            ->mapWithKeys(fn ($f) => [$f['name'] => $f['valor']])
            ->all();

        $contratos = Contrato::query()
            ->with(['aluno.pessoa:id,nome', 'matricula.turma:id,nome,escola_id', 'assinante:id,name'])
            ->when($statusFiltro, fn ($q) => $q->where('status', $statusFiltro))
            ->when($filtros['aluno'] ?? null, fn ($q, $v) => $q->whereHas('aluno.pessoa', fn ($p) => $p->where('nome', 'like', '%'.$v.'%')))
            ->when($filtros['escola_id'] ?? null, fn ($q, $v) => $q->whereHas('matricula.turma', fn ($t) => $t->where('escola_id', $v)))
            ->when($filtros['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->orderByRaw("CASE status WHEN 'pendente' THEN 0 WHEN 'assinado' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->paginate(25)
            ->appends($statusFiltro ? ['status' => $statusFiltro] : []);

        $matriculas = Matricula::query()
            ->with(['aluno.pessoa:id,nome', 'turma:id,nome'])
            ->where('status', 'ativa')
            ->orderBy('id')
            ->get()
            ->sortBy(fn ($m) => $m->aluno->pessoa->nome ?? '')
            ->values();

        $totais = Contrato::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $aguardandoCount = (int) ($totais['pendente'] ?? 0);
        $assinadosCount = (int) ($totais['assinado'] ?? 0);
        $totalCount = (int) $totais->sum();

        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('Contratos de Matrícula', 'Secretaria');
        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        $nomeFiltro = $this->nomeFiltro;

        return view('contrato.index', compact(
            'contratos', 'matriculas', 'breadcrumb', 'aguardandoCount', 'assinadosCount', 'totalCount', 'statusFiltro',
            'filters', 'itensFiltered', 'additionalFilters', 'nomeFiltro'
        ))->with('titulo', $this->titulo);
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
        session()->put("$this->nomeFiltro.urlPadrao", 'contratos');
        session()->put("$this->nomeFiltro.rotaRedirect", 'contrato.index');
    }

    public function obterFiltrosPrincipais()
    {
        return [
            [
                'name' => 'aluno', 'label' => 'Aluno', 'type' => 'text',
                'typeWhere' => 'like', 'placeholder' => 'Nome do aluno',
            ],
            [
                'name' => 'escola_id', 'label' => 'Escola', 'type' => 'select',
                'typeWhere' => 'where',
                'options' => Escola::query()->orderBy('nome')->pluck('nome', 'id')->all(),
            ],
        ];
    }

    public function obterFiltrosSecundarios()
    {
        return [
            [
                'name' => 'status', 'label' => 'Situação', 'type' => 'select',
                'typeWhere' => 'where',
                'options' => [
                    'pendente' => 'Aguardando assinatura',
                    'assinado' => 'Assinado',
                    'cancelado' => 'Cancelado',
                ],
            ],
        ];
    }

    /** Gera contrato pendente para a matricula ativa escolhida. */
    public function store(Request $request)
    {
        $dados = $request->validate([
            'matricula_id' => ['required', 'integer', 'exists:matriculas,id'],
        ]);

        $matricula = Matricula::query()->findOrFail((int) $dados['matricula_id']);
        abort_if($matricula->status !== 'ativa', 422, 'Contrato só pode ser gerado para matrícula ativa.');

        $contrato = $this->contratoService->gerar($matricula);

        return redirect()->route('contrato.index')
            ->with('success', 'Contrato gerado — o responsável assina pelo portal da família. Código #'.$contrato->id.'.');
    }

    /** PDF do contrato com o quadro de evidencias da assinatura. */
    public function pdf(int $id)
    {
        $contrato = Contrato::query()
            ->with(['aluno.pessoa', 'matricula.turma.escola', 'matricula.turma.anoLetivo'])
            ->findOrFail($id);

        return app(\App\Services\PdfService::class)->download(
            'contrato.pdf',
            ['contrato' => $contrato, 'escola' => $contrato->matricula?->turma?->escola],
            'contrato-'.$contrato->id.'-'.\Illuminate\Support\Str::slug($contrato->aluno->pessoa->nome ?? 'aluno').'.pdf'
        );
    }

    /**
     * Assinatura coletada manualmente: a escola anexa o PDF assinado e o
     * contrato e marcado como assinado (metodo 'anexo').
     */
    public function assinarAnexo(\Illuminate\Http\Request $request, int $id)
    {
        $contrato = Contrato::query()->findOrFail($id);
        abort_if($contrato->status !== 'pendente', 422, 'Só é possível assinar contrato pendente.');

        $dados = $request->validate([
            'arquivo_assinado' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'arquivo_assinado.required' => 'Anexe o PDF assinado.',
            'arquivo_assinado.mimes' => 'O documento assinado precisa ser um PDF.',
        ]);

        $path = $request->file('arquivo_assinado')->store('contratos/assinados', 'public');

        $this->contratoService->assinarPorAnexo($contrato, $path, (int) auth()->id());

        return redirect()->route('contrato.index')
            ->with('success', 'Contrato #'.$contrato->id.' assinado por anexo.');
    }

    /**
     * Assinatura digital no proprio sistema: registra nome, CPF, IP e
     * user-agent do assinante com hash de verificacao (mesma evidencia
     * usada no portal da familia).
     */
    public function assinarDigital(\Illuminate\Http\Request $request, int $id)
    {
        $contrato = Contrato::query()->findOrFail($id);
        abort_if($contrato->status !== 'pendente', 422, 'Só é possível assinar contrato pendente.');

        $dados = $request->validate([
            'assinante_nome' => ['required', 'string', 'min:5', 'max:150'],
            'assinante_cpf' => ['required', 'string', 'min:11', 'max:14'],
        ], [
            'assinante_nome.required' => 'Informe o nome de quem assina.',
            'assinante_cpf.required' => 'Informe o CPF de quem assina.',
        ]);

        $this->contratoService->assinar(
            $contrato,
            (int) auth()->id(),
            $dados['assinante_nome'],
            preg_replace('/\D+/', '', $dados['assinante_cpf']),
            (string) $request->ip(),
            (string) $request->userAgent()
        );
        $contrato->update(['metodo_assinatura' => 'digital']);

        return redirect()->route('contrato.index')
            ->with('success', 'Contrato #'.$contrato->id.' assinado digitalmente.');
    }

    /** Baixa o PDF assinado anexado pela escola. */
    public function anexo(int $id)
    {
        $contrato = Contrato::query()->findOrFail($id);
        abort_unless(
            $contrato->arquivo_assinado_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($contrato->arquivo_assinado_path),
            404,
            'Nenhum anexo de assinatura neste contrato.'
        );

        return \Illuminate\Support\Facades\Storage::disk('public')->download(
            $contrato->arquivo_assinado_path,
            'contrato-'.$contrato->id.'-assinado.pdf'
        );
    }

    /** Cancela contrato pendente (ex.: matricula alterada). */
    public function cancelar(int $id)
    {
        $contrato = Contrato::query()->findOrFail($id);
        abort_if($contrato->status === 'assinado', 422, 'Contrato assinado não pode ser cancelado.');

        $contrato->update(['status' => 'cancelado']);

        return redirect()->route('contrato.index')->with('success', 'Contrato cancelado.');
    }
}
