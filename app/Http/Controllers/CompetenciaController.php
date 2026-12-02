<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\Competencia;
use App\Models\CompetenciaAvaliacao;
use Illuminate\Http\Request;

/**
 * Avaliacao por competencias (BNCC): catalogo da empresa, marcacao
 * dos niveis por aluno e relatorio descritivo individual.
 */
class CompetenciaController extends Controller
{
    /** Catalogo de competencias da empresa. */
    public function index()
    {
        return view('competencia.index', [
            'titulo' => 'Competências e habilidades',
            'competencias' => Competencia::query()->with(['disciplina', 'etapa'])->orderBy('codigo')->orderBy('descricao')->paginate(30),
            'disciplinas' => \App\Models\Disciplina::query()->orderBy('nome')->get(['id', 'nome']),
            'etapas' => \App\Models\Etapa::query()->orderBy('nome')->get(['id', 'nome']),
            'niveis' => CompetenciaAvaliacao::NIVEIS,
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'codigo' => 'nullable|string|max:20',
            'descricao' => 'required|string|max:400',
            'disciplina_id' => 'nullable|exists:disciplinas,id',
            'etapa_id' => 'nullable|exists:etapas,id',
        ]);

        Competencia::create($dados);

        return back()->with('success', 'Competência cadastrada.');
    }

    public function destroy(Competencia $competencia)
    {
        if (CompetenciaAvaliacao::withoutGlobalScopes()->where('competencia_id', $competencia->id)->exists()) {
            return back()->with('error', 'Competência já avaliada em alunos — inative em vez de excluir.');
        }

        $competencia->delete();

        return back()->with('success', 'Competência removida.');
    }

    /** Tela de marcacao dos niveis do aluno por periodo. */
    public function avaliar(Request $request, Aluno $aluno)
    {
        $matricula = $aluno->matriculas()->with('turma.etapa')->latest('id')->first();
        abort_unless($matricula, 404);

        $periodos = \App\Models\PeriodoLetivo::query()
            ->where('ano_letivo_id', $matricula->ano_letivo_id)
            ->orderBy('ordem')
            ->get(['id', 'nome']);

        $periodoId = (int) $request->input('periodo_letivo_id') ?: (int) ($periodos->first()->id ?? 0);

        // competencias da etapa do aluno + as sem etapa definida (gerais)
        $competencias = Competencia::query()
            ->with('disciplina')
            ->where('ativo', true)
            ->where(function ($q) use ($matricula) {
                $q->whereNull('etapa_id')
                    ->orWhere('etapa_id', $matricula->turma->etapa_id);
            })
            ->orderBy('codigo')
            ->orderBy('descricao')
            ->get();

        $avaliacoes = CompetenciaAvaliacao::query()
            ->where('matricula_id', $matricula->id)
            ->where('periodo_letivo_id', $periodoId)
            ->get()
            ->keyBy('competencia_id');

        return view('competencia.avaliar', [
            'titulo' => 'Avaliação por competências — '.$aluno->pessoa->nome,
            'aluno' => $aluno,
            'matricula' => $matricula,
            'periodos' => $periodos,
            'periodoId' => $periodoId,
            'competencias' => $competencias,
            'avaliacoes' => $avaliacoes,
            'niveis' => CompetenciaAvaliacao::NIVEIS,
        ]);
    }

    /** Grava as marcacoes do aluno — uma por competencia/periodo. */
    public function salvarAvaliacao(Request $request, Aluno $aluno)
    {
        $dados = $request->validate([
            'periodo_letivo_id' => 'required|exists:periodos_letivos,id',
            'niveis' => 'required|array',
            'niveis.*' => 'nullable|in:'.implode(',', array_keys(CompetenciaAvaliacao::NIVEIS)),
            'observacoes' => 'nullable|array',
            'observacoes.*' => 'nullable|string|max:2000',
        ]);

        $matricula = $aluno->matriculas()->latest('id')->first();
        abort_unless($matricula, 404);

        foreach ($dados['niveis'] as $competenciaId => $nivel) {
            if (! $nivel) {
                continue;
            }

            CompetenciaAvaliacao::withoutGlobalScopes()->updateOrCreate(
                [
                    'competencia_id' => (int) $competenciaId,
                    'matricula_id' => $matricula->id,
                    'periodo_letivo_id' => (int) $dados['periodo_letivo_id'],
                ],
                [
                    'empresa_id' => $matricula->empresa_id,
                    'nivel' => $nivel,
                    'observacao' => $dados['observacoes'][$competenciaId] ?? null,
                ]
            );
        }

        return redirect()->route('competencia.avaliar', ['aluno' => $aluno, 'periodo_letivo_id' => $dados['periodo_letivo_id']])
            ->with('success', 'Avaliações de competências gravadas.');
    }

    /** Relatorio descritivo individual do aluno por periodo. */
    public function relatorio(Request $request, Aluno $aluno)
    {
        $matricula = $aluno->matriculas()->with(['turma.etapa', 'turma.anoLetivo'])->latest('id')->first();
        abort_unless($matricula, 404);

        $periodoId = (int) $request->input('periodo_letivo_id');

        $avaliacoes = CompetenciaAvaliacao::query()
            ->with(['competencia.disciplina'])
            ->where('matricula_id', $matricula->id)
            ->when($periodoId, fn ($q) => $q->where('periodo_letivo_id', $periodoId))
            ->where('nivel', '!=', 'nao_avaliado')
            ->get()
            ->sortBy('competencia.codigo')
            ->groupBy('competencia.disciplina.nome');

        $periodos = \App\Models\PeriodoLetivo::query()
            ->where('ano_letivo_id', $matricula->ano_letivo_id)
            ->orderBy('ordem')
            ->get(['id', 'nome']);

        return view('competencia.relatorio', [
            'titulo' => 'Relatório descritivo — '.$aluno->pessoa->nome,
            'aluno' => $aluno,
            'matricula' => $matricula,
            'avaliacoesPorDisciplina' => $avaliacoes,
            'periodos' => $periodos,
            'periodoId' => $periodoId,
            'periodoNome' => $periodos->firstWhere('id', $periodoId)?->nome ?? 'Todos os períodos',
        ]);
    }
}
