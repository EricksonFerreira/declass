<?php

namespace App\Services;

use App\Models\AnoLetivo;
use App\Models\Empresa;
use App\Models\Matricula;
use App\Models\Turma;
use Illuminate\Support\Collection;

/**
 * Rematricula online self-service: reune os dados dos alunos da
 * familia elegiveis para o ano letivo de destino aberto pela
 * secretaria (empresa.rematricula_online + rematricula_ano_letivo_id)
 * e delega a criacao ao RematriculaService — mesma regra do lote.
 */
class RematriculaOnlineService
{
    public function __construct(
        protected RematriculaService $rematriculaService,
    ) {}

    /**
     * Empresa do contexto com a configuracao de rematricula, ou
     * null quando a rematricula online esta fechada.
     */
    public function empresaComRematriculaAberta(): ?Empresa
    {
        $empresa = Empresa::withoutGlobalScopes()->find(
            app(\App\Support\EmpresaContext::class)->empresaId()
        );

        if (! $empresa || ! $empresa->rematricula_online || ! $empresa->rematricula_ano_letivo_id) {
            return null;
        }

        return $empresa;
    }

    /**
     * Para cada aluno da familia: a matricula ativa atual, se ja
     * esta rematriculado no ano destino e as turmas disponiveis.
     * Alunos sem matricula ativa ou ja rematriculados nao entram
     * como elegiveis, mas voltam no mapa com seu status para a tela.
     *
     * @return array{ano_destino: AnoLetivo, itens: array<int, array>, turmas: Collection}
     */
    public function situacao(Collection $alunos, Empresa $empresa): array
    {
        $anoDestino = AnoLetivo::withoutGlobalScopes()->findOrFail($empresa->rematricula_ano_letivo_id);

        $matriculasAtuais = Matricula::query()
            ->whereIn('aluno_id', $alunos->pluck('id'))
            ->where('status', 'ativa')
            ->where('ano_letivo_id', '!=', $anoDestino->id)
            ->with(['turma.etapa', 'turma.anoLetivo'])
            ->get()
            ->keyBy('aluno_id');

        $matriculasDestino = Matricula::query()
            ->whereIn('aluno_id', $alunos->pluck('id'))
            ->where('ano_letivo_id', $anoDestino->id)
            ->with('turma')
            ->get()
            ->keyBy('aluno_id');

        $turmas = Turma::query()
            ->where('ano_letivo_id', $anoDestino->id)
            ->with('etapa:id,nome', 'escola:id,nome')
            ->withCount(['matriculas as vagas_usadas' => fn ($q) => $q->where('status', 'ativa')])
            ->orderBy('nome')
            ->get();

        $itens = [];
        foreach ($alunos as $aluno) {
            $nome = $aluno->pessoa->nome ?? $aluno->nome;
            $atual = $matriculasAtuais->get($aluno->id);
            $destino = $matriculasDestino->get($aluno->id);

            $itens[] = [
                'aluno_id' => $aluno->id,
                'nome' => $nome,
                'matricula_atual' => $atual,
                'turma_atual_label' => $atual?->turma
                    ? $atual->turma->nome.($atual->turma->anoLetivo ? ' — '.$atual->turma->anoLetivo->ano : '')
                    : null,
                'matricula_destino' => $destino,
                'turma_destino_label' => $destino?->turma?->nome,
                'elegivel' => $atual !== null && $destino === null,
                'matricula_origem_id' => $atual?->id,
            ];
        }

        return ['ano_destino' => $anoDestino, 'itens' => $itens, 'turmas' => $turmas];
    }

    /**
     * Rematricula um aluno: mesma validacao do lote (origem ativa,
     * turma no ano destino, sem duplicidade).
     *
     * @return array{criadas: int, ignoradas: array<int, string>}
     */
    public function rematricularAluno(int $matriculaOrigemId, int $turmaDestinoId, Empresa $empresa): array
    {
        return $this->rematriculaService->rematricular(
            [$matriculaOrigemId => $turmaDestinoId],
            (int) $empresa->rematricula_ano_letivo_id,
            (int) $empresa->id
        );
    }
}
