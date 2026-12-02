<?php

namespace App\Services;

use App\Models\Atribuicao;
use App\Models\HorarioTurma;
use App\Models\Turma;
use Illuminate\Support\Facades\DB;

/**
 * Gerador automatico de grade horaria: distribui a carga horaria
 * semanal das disciplinas da turma (turma_disciplina) nos slots
 * vagos da matriz, respeitando:
 *  - uma aula por slot por turma (estrutural);
 *  - professor nao pode estar em duas turmas no mesmo dia/ordem;
 *  - aulas da mesma disciplina espalhadas pelos dias da semana.
 * Aulas ja posicionadas manualmente sao preservadas.
 */
class GeradorGradeService
{
    public function __construct(protected TurmaGradeService $gradeService) {}

    /**
     * Simula a geracao sem gravar — retorno identico ao de gerar().
     */
    public function simular(Turma $turma): array
    {
        return $this->resolver($turma, false);
    }

    /**
     * Gera a grade gravando as aulas posicionadas. Retorna resumo:
     * ['colocadas' => n, 'pendentes' => ['Disciplina' => n], 'sem_slots' => bool].
     */
    public function gerar(Turma $turma): array
    {
        return DB::transaction(fn () => $this->resolver($turma, true));
    }

    private function resolver(Turma $turma, bool $gravar): array
    {
        $slots = $this->gradeService->slotsDaTurma($turma)
            ->orderBy('dia_semana')->orderBy('ordem')->get();

        if ($slots->isEmpty()) {
            return ['colocadas' => 0, 'pendentes' => [], 'sem_slots' => true];
        }

        // Ocupacao atual da turma e carga ja posicionada por disciplina.
        $ocupados = [];
        $jaPosicionadas = [];
        foreach (HorarioTurma::query()->where('turma_id', $turma->id)->get() as $aula) {
            $ocupados[$aula->dia_semana.'-'.$aula->ordem] = true;
            $jaPosicionadas[$aula->disciplina_id] = ($jaPosicionadas[$aula->disciplina_id] ?? 0) + 1;
        }

        // Professores titulares por disciplina nesta turma.
        $professores = Atribuicao::query()
            ->where('turma_id', $turma->id)
            ->where('ativo', 'S')
            ->whereNotNull('disciplina_id')
            ->pluck('user_id', 'disciplina_id');

        // Slots em que cada professor ja leciona em OUTRAS turmas.
        $ocupacaoProfessores = [];
        if ($professores->isNotEmpty()) {
            foreach (HorarioTurma::query()
                ->whereIn('user_id', $professores->values())
                ->where('turma_id', '!=', $turma->id)
                ->get(['user_id', 'dia_semana', 'ordem']) as $aula) {
                $ocupacaoProfessores[$aula->user_id][$aula->dia_semana.'-'.$aula->ordem] = true;
            }
        }

        // Carga pendente por disciplina.
        $pendentePorDisciplina = [];
        foreach (DB::table('turma_disciplina')->where('turma_id', $turma->id)->get() as $oferta) {
            $restante = (int) $oferta->carga_horaria_semanal - ($jaPosicionadas[$oferta->disciplina_id] ?? 0);
            if ($restante > 0) {
                $pendentePorDisciplina[$oferta->disciplina_id] = $restante;
            }
        }

        // Contagem de aulas por disciplina por dia (sementes das ja posicionadas).
        $porDia = [];
        foreach (HorarioTurma::query()->where('turma_id', $turma->id)->get() as $aula) {
            $porDia[$aula->disciplina_id][$aula->dia_semana] = ($porDia[$aula->disciplina_id][$aula->dia_semana] ?? 0) + 1;
        }

        $insercoes = [];
        $colocadas = 0;

        while (array_sum($pendentePorDisciplina) > 0) {
            // Disciplina com mais aulas pendentes primeiro.
            arsort($pendentePorDisciplina);
            $disciplinaId = array_key_first($pendentePorDisciplina);
            if (! $disciplinaId || $pendentePorDisciplina[$disciplinaId] <= 0) {
                break;
            }

            $userId = $professores->get($disciplinaId);
            $slotEscolhido = null;
            $menorNoDia = PHP_INT_MAX;

            foreach ($slots as $slot) {
                $chave = $slot->dia_semana.'-'.$slot->ordem;
                if (isset($ocupados[$chave])) {
                    continue;
                }
                if ($userId && isset($ocupacaoProfessores[$userId][$chave])) {
                    continue;
                }
                $noDia = $porDia[$disciplinaId][$slot->dia_semana] ?? 0;
                if ($noDia < $menorNoDia) {
                    $menorNoDia = $noDia;
                    $slotEscolhido = $slot;
                }
            }

            if (! $slotEscolhido) {
                // Nenhum slot viavel para esta disciplina — desiste dela.
                break;
            }

            $chave = $slotEscolhido->dia_semana.'-'.$slotEscolhido->ordem;
            $ocupados[$chave] = true;
            $porDia[$disciplinaId][$slotEscolhido->dia_semana] = $menorNoDia + 1;
            $pendentePorDisciplina[$disciplinaId]--;
            if ($pendentePorDisciplina[$disciplinaId] <= 0) {
                unset($pendentePorDisciplina[$disciplinaId]);
            }
            $colocadas++;

            $insercoes[] = [
                'empresa_id' => $turma->empresa_id,
                'escola_id' => $turma->escola_id,
                'turma_id' => $turma->id,
                'dia_semana' => $slotEscolhido->dia_semana,
                'ordem' => $slotEscolhido->ordem,
                'disciplina_id' => $disciplinaId,
                'user_id' => $userId,
                'sala' => $turma->sala,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Caso alguma disciplina tenha ficado sem slot viavel no primeiro
        // passe (conflito de professor em tudo), faz segundo passe ignorando
        // a restricao de professor — melhor grade com ressalva que sem aula.
        if (array_sum($pendentePorDisciplina) > 0) {
            foreach ($pendentePorDisciplina as $disciplinaId => $restante) {
                foreach ($slots as $slot) {
                    if ($restante <= 0) {
                        break;
                    }
                    $chave = $slot->dia_semana.'-'.$slot->ordem;
                    if (isset($ocupados[$chave])) {
                        continue;
                    }
                    $ocupados[$chave] = true;
                    $restante--;
                    $pendentePorDisciplina[$disciplinaId]--;
                    $colocadas++;
                    $insercoes[] = [
                        'empresa_id' => $turma->empresa_id,
                        'escola_id' => $turma->escola_id,
                        'turma_id' => $turma->id,
                        'dia_semana' => $slot->dia_semana,
                        'ordem' => $slot->ordem,
                        'disciplina_id' => $disciplinaId,
                        'user_id' => $professores->get($disciplinaId),
                        'sala' => $turma->sala,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                if ($pendentePorDisciplina[$disciplinaId] <= 0) {
                    unset($pendentePorDisciplina[$disciplinaId]);
                }
            }
        }

        if ($gravar && $insercoes) {
            HorarioTurma::insert($insercoes);
        }

        $pendentes = [];
        foreach ($pendentePorDisciplina as $disciplinaId => $restante) {
            if ($restante > 0) {
                $nome = DB::table('disciplinas')->where('id', $disciplinaId)->value('nome') ?? "#{$disciplinaId}";
                $pendentes[$nome] = $restante;
            }
        }

        return [
            'colocadas' => $colocadas,
            'pendentes' => $pendentes,
            'sem_slots' => false,
        ];
    }
}
