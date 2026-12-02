<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\CursoAula;
use Illuminate\Http\Request;

/**
 * EAD/AVA — gestao de cursos pela equipe: cadastro, trilha de
 * aulas (video embed), atribuicao a turmas e acompanhamento do
 * progresso dos alunos.
 */
class CursoController extends Controller
{
    public function index()
    {
        return view('curso.index', [
            'titulo' => 'Cursos EAD',
            'cursos' => Curso::query()->withCount('aulas')->with('turmas')->orderBy('nome')->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome' => 'required|string|max:150',
            'descricao' => 'nullable|string|max:2000',
        ]);

        Curso::create($dados);

        return back()->with('success', 'Curso criado — adicione as aulas da trilha.');
    }

    public function show(Curso $curso)
    {
        return view('curso.show', [
            'titulo' => $curso->nome,
            'curso' => $curso->load(['aulas', 'turmas']),
            'turmasDisponiveis' => \App\Models\Turma::query()
                ->with(['anoLetivo', 'etapa'])
                ->whereHas('anoLetivo', fn ($q) => $q->whereIn('status', ['letivo', 'planejamento']))
                ->orderBy('nome')
                ->get(['id', 'nome', 'ano_letivo_id', 'etapa_id']),
        ]);
    }

    public function destroy(Curso $curso)
    {
        $curso->delete();

        return redirect()->route('curso.index')->with('success', 'Curso removido.');
    }

    public function storeAula(Request $request, Curso $curso)
    {
        $dados = $request->validate([
            'titulo' => 'required|string|max:150',
            'video_url' => 'nullable|url|max:300',
            'descricao' => 'nullable|string|max:2000',
            'duracao_min' => 'nullable|integer|min:1|max:600',
        ]);

        $dados['ordem'] = (int) $curso->aulas()->max('ordem') + 1;

        $curso->aulas()->create($dados);

        return back()->with('success', 'Aula adicionada à trilha.');
    }

    public function destroyAula(CursoAula $aula)
    {
        $aula->delete();

        return back()->with('success', 'Aula removida.');
    }

    /** Atribui/remove turmas do curso — alunos delas passam a ver no portal. */
    public function sincronizarTurmas(Request $request, Curso $curso)
    {
        $dados = $request->validate([
            'turmas' => 'nullable|array',
            'turmas.*' => 'exists:turmas,id',
        ]);

        $curso->turmas()->sync($dados['turmas'] ?? []);

        return back()->with('success', 'Turmas atualizadas — alunos já veem o curso no portal.');
    }
}
