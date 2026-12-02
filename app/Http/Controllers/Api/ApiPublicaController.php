<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aluno;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\Turma;
use App\Services\BoletimService;
use Illuminate\Http\Request;

/**
 * API publica do tenant (read-only): alunos, turmas, enturmacao,
 * matriculas, boletins e mensalidades. Autenticacao por Bearer
 * token gerado em Configuracoes → API; o tenant vem do token.
 */
class ApiPublicaController extends Controller
{
    /** Alunos ativos com dados basicos — paginado. */
    public function alunos(Request $request)
    {
        $porPagina = min(100, max(1, (int) $request->input('per_page', 25)));

        $alunos = Aluno::query()
            ->with(['pessoa:id,nome,data_nascimento,cpf', 'escola:id,nome'])
            ->where('ativo', 'S')
            ->orderBy('id')
            ->paginate($porPagina);

        return response()->json([
            'data' => $alunos->map(fn ($a) => $this->alunoJson($a))->values(),
            'meta' => $this->metaJson($alunos),
        ]);
    }

    /** Detalhe de um aluno com matriculas. */
    public function aluno(int $id)
    {
        $aluno = Aluno::query()
            ->with(['pessoa', 'escola:id,nome', 'matriculas' => fn ($q) => $q->with(['turma:id,nome', 'anoLetivo:id,ano'])])
            ->findOrFail($id);

        return response()->json([
            'data' => array_merge($this->alunoJson($aluno), [
                'registro_academico' => $aluno->registro_academico,
                'data_ingresso' => $aluno->data_ingresso?->toDateString(),
                'matriculas' => $aluno->matriculas->map(fn ($m) => [
                    'id' => $m->id,
                    'status' => $m->status,
                    'turma' => $m->turma?->nome,
                    'ano_letivo' => $m->anoLetivo?->ano,
                    'numero_chamada' => $m->numero_chamada,
                ])->values(),
            ]),
        ]);
    }

    /** Turmas com escola, etapa e ano letivo. */
    public function turmas()
    {
        $turmas = Turma::query()
            ->with(['escola:id,nome', 'etapa:id,nome', 'anoLetivo:id,ano'])
            ->orderBy('nome')
            ->get();

        return response()->json([
            'data' => $turmas->map(fn ($t) => [
                'id' => $t->id,
                'nome' => $t->nome,
                'turno' => $t->turno,
                'escola' => $t->escola?->nome,
                'etapa' => $t->etapa?->nome,
                'ano_letivo' => $t->anoLetivo?->ano,
            ])->values(),
        ]);
    }

    /** Enturmacao: alunos ativos de uma turma com numero de chamada. */
    public function turmaAlunos(int $id)
    {
        $turma = Turma::query()->findOrFail($id);

        $matriculas = Matricula::query()
            ->with('aluno.pessoa:id,nome,data_nascimento')
            ->where('turma_id', $turma->id)
            ->where('status', 'ativa')
            ->orderBy('numero_chamada')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => [
                'turma' => ['id' => $turma->id, 'nome' => $turma->nome],
                'alunos' => $matriculas->map(fn ($m) => [
                    'matricula_id' => $m->id,
                    'aluno_id' => $m->aluno_id,
                    'nome' => $m->aluno?->pessoa?->nome,
                    'data_nascimento' => $m->aluno?->pessoa?->data_nascimento?->toDateString(),
                    'numero_chamada' => $m->numero_chamada,
                ])->values(),
            ],
        ]);
    }

    /** Matriculas com filtro opcional por status/ano letivo. */
    public function matriculas(Request $request)
    {
        $porPagina = min(100, max(1, (int) $request->input('per_page', 25)));

        $matriculas = Matricula::query()
            ->with(['aluno.pessoa:id,nome', 'turma:id,nome', 'anoLetivo:id,ano'])
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->integer('ano_letivo_id'), fn ($q, $v) => $q->where('ano_letivo_id', $v))
            ->orderByDesc('id')
            ->paginate($porPagina);

        return response()->json([
            'data' => $matriculas->map(fn ($m) => [
                'id' => $m->id,
                'aluno_id' => $m->aluno_id,
                'aluno' => $m->aluno?->pessoa?->nome,
                'turma' => $m->turma?->nome,
                'ano_letivo' => $m->anoLetivo?->ano,
                'status' => $m->status,
                'numero_chamada' => $m->numero_chamada,
            ])->values(),
            'meta' => $this->metaJson($matriculas),
        ]);
    }

    /** Boletim: medias por disciplina e frequencia do aluno. */
    public function boletim(int $alunoId, BoletimService $boletimService)
    {
        $aluno = Aluno::query()->with('pessoa:id,nome')->findOrFail($alunoId);
        $dados = $boletimService->dadosAluno($aluno);

        if (! $dados) {
            return response()->json(['message' => 'Aluno sem matricula ativa.'], 404);
        }

        return response()->json([
            'data' => [
                'aluno' => $aluno->pessoa?->nome,
                'turma' => $dados['turma']->nome,
                'ano_letivo' => $dados['turma']->anoLetivo?->ano,
                'disciplinas' => $dados['disciplinas']->map(fn ($d) => [
                    'id' => $d->id,
                    'nome' => $d->nome,
                    'media' => $dados['medias'][$d->id] ?? null,
                ])->values(),
                'frequencia' => $dados['frequencia'],
                'total_aulas' => $dados['total_aulas'],
            ],
        ]);
    }

    /** Mensalidades com filtro opcional por status e competencia. */
    public function mensalidades(Request $request)
    {
        $porPagina = min(100, max(1, (int) $request->input('per_page', 25)));

        $mensalidades = Mensalidade::query()
            ->with('matricula.aluno.pessoa:id,nome')
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('competencia'), fn ($q, $v) => $q->where('competencia', $v))
            ->orderByDesc('vencimento')
            ->paginate($porPagina);

        return response()->json([
            'data' => $mensalidades->map(fn ($m) => [
                'id' => $m->id,
                'aluno' => $m->matricula?->aluno?->pessoa?->nome,
                'competencia' => $m->competencia,
                'vencimento' => $m->vencimento?->toDateString(),
                'valor' => (float) $m->valor,
                'status' => $m->status,
                'data_pagamento' => $m->data_pagamento?->toDateString(),
                'forma_pagamento' => $m->forma_pagamento,
            ])->values(),
            'meta' => $this->metaJson($mensalidades),
        ]);
    }

    private function alunoJson(Aluno $a): array
    {
        return [
            'id' => $a->id,
            'nome' => $a->pessoa?->nome,
            'data_nascimento' => $a->pessoa?->data_nascimento?->toDateString(),
            'cpf' => $a->pessoa?->cpf,
            'escola' => $a->escola?->nome,
            'ativo' => $a->ativo,
        ];
    }

    private function metaJson($paginador): array
    {
        return [
            'pagina' => $paginador->currentPage(),
            'por_pagina' => $paginador->perPage(),
            'total' => $paginador->total(),
            'ultima_pagina' => $paginador->lastPage(),
        ];
    }
}
