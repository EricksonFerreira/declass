<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Services\IaService;

/**
 * Parecer descritivo do aluno gerado por IA (OpenAI-compatible):
 * consolida notas por disciplina, frequencia e dados da matricula
 * num prompt pedagogico e devolve o texto para o professor revisar,
 * editar e copiar — a IA redige, o professor assina.
 */
class ParecerIaController extends Controller
{
    public function __construct(private IaService $ia) {}

    public function show(Aluno $aluno)
    {
        return view('avaliacao.parecer', $this->dados($aluno) + ['parecer' => null]);
    }

    public function gerar(Aluno $aluno)
    {
        $dados = $this->dados($aluno);
        $parecer = null;

        if ($dados['iaDisponivel'] && $dados['matricula']) {
            $parecer = $this->ia->completar([
                ['role' => 'system', 'content' => 'Voce e um professor experiente escrevendo o parecer descritivo trimestral/semestral de um aluno da educacao basica brasileira. Escreva em portugues, tom profissional e acolhedor, 2 a 4 paragrafos, sem inventar fatos: baseie-se apenas nos dados fornecidos. Nao use termos que rotulem o aluno.'],
                ['role' => 'user', 'content' => $this->montarPrompt($aluno, $dados)],
            ], null, 900);
        }

        return view('avaliacao.parecer', $dados + ['parecer' => $parecer]);
    }

    /** Consolida os dados academicos do aluno para a tela e o prompt. */
    private function dados(Aluno $aluno): array
    {
        $matricula = $aluno->matriculas()
            ->with(['turma.etapa', 'turma.anoLetivo'])
            ->whereHas('turma.anoLetivo', fn ($q) => $q->whereIn('status', ['letivo', 'planejamento']))
            ->latest('id')
            ->first();

        $resumoDisciplinas = [];
        if ($matricula) {
            $resumoDisciplinas = \App\Models\Nota::query()
                ->selectRaw('avaliacoes.disciplina_id, disciplinas.nome as disciplina, COUNT(notas.id) as quantidade, AVG(notas.nota / avaliacoes.nota_maxima * 10) as media')
                ->join('avaliacoes', 'avaliacoes.id', '=', 'notas.avaliacao_id')
                ->join('disciplinas', 'disciplinas.id', '=', 'avaliacoes.disciplina_id')
                ->where('notas.matricula_id', $matricula->id)
                ->groupBy('avaliacoes.disciplina_id', 'disciplinas.nome')
                ->orderBy('disciplinas.nome')
                ->get()
                ->map(fn ($r) => [
                    'disciplina' => $r->disciplina,
                    'media' => round((float) $r->media, 1),
                    'avaliacoes' => (int) $r->quantidade,
                ])
                ->all();
        }

        return [
            'titulo' => 'Parecer descritivo — '.$aluno->pessoa->nome,
            'aluno' => $aluno,
            'matricula' => $matricula,
            'resumoDisciplinas' => $resumoDisciplinas,
            'iaDisponivel' => $this->ia->empresaComIa() !== null,
        ];
    }

    /** Texto factual enviado a IA — so dados reais, nada inventado. */
    private function montarPrompt(Aluno $aluno, array $dados): string
    {
        $linhas = ["Aluno: {$aluno->pessoa->nome}."];
        $matricula = $dados['matricula'];
        $linhas[] = 'Turma: '.$matricula->turma->nome.' — '.$matricula->turma->etapa->nome.' ('.$matricula->turma->anoLetivo->ano.').';

        if ($dados['resumoDisciplinas'] !== []) {
            $linhas[] = 'Desempenho por disciplina (media de 0 a 10):';
            foreach ($dados['resumoDisciplinas'] as $r) {
                $linhas[] = "- {$r['disciplina']}: media {$r['media']} em {$r['avaliacoes']} avaliacoes.";
            }
        } else {
            $linhas[] = 'Ainda nao ha avaliacoes lancadas neste ano letivo.';
        }

        $linhas[] = 'Escreva o parecer descritivo deste aluno para o boletim, destacando pontos fortes e aspectos a desenvolver com base nas medias.';

        return implode("\n", $linhas);
    }
}
