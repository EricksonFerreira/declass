<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Matricula;
use App\Services\BreadcrumbService;
use App\Services\ContratoService;
use Illuminate\Http\Request;

/**
 * Gestao dos contratos de matricula pela secretaria: gerar a partir
 * da matricula ativa, acompanhar assinatura, baixar PDF e cancelar.
 */
class ContratoController extends BaseController
{
    public function __construct(
        private BreadcrumbService $breadcrumbService,
        private ContratoService $contratoService,
    ) {
        $this->middleware('can:contrato.index')->only('index');
        $this->middleware('can:contrato.store')->only('store');
        $this->middleware('can:contrato.pdf')->only('pdf');
        $this->middleware('can:contrato.destroy')->only('cancelar');
    }

    /** Contratos com matricula, aluno e situacao de assinatura. */
    public function index()
    {
        $contratos = Contrato::query()
            ->with(['aluno.pessoa:id,nome', 'matricula.turma:id,nome', 'assinante:id,name'])
            ->orderByRaw("CASE status WHEN 'pendente' THEN 0 WHEN 'assinado' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->paginate(25);

        $matriculas = Matricula::query()
            ->with(['aluno.pessoa:id,nome', 'turma:id,nome'])
            ->where('status', 'ativa')
            ->orderBy('id')
            ->get()
            ->sortBy(fn ($m) => $m->aluno->pessoa->nome ?? '')
            ->values();

        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('Contratos de Matrícula', 'Secretaria');

        return view('contrato.index', compact('contratos', 'matriculas', 'breadcrumb'))
            ->with('titulo', 'Contratos de Matrícula');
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

    /** Cancela contrato pendente (ex.: matricula alterada). */
    public function cancelar(int $id)
    {
        $contrato = Contrato::query()->findOrFail($id);
        abort_if($contrato->status === 'assinado', 422, 'Contrato assinado não pode ser cancelado.');

        $contrato->update(['status' => 'cancelado']);

        return redirect()->route('contrato.index')->with('success', 'Contrato cancelado.');
    }
}
