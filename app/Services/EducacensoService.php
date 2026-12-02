<?php

namespace App\Services;

use App\Models\Aluno;
use App\Models\AnoLetivo;
use App\Models\Escola;
use App\Models\Turma;
use Illuminate\Support\Collection;

/**
 * Gera o arquivo de exportação para o Censo Escolar (INEP) nos registros
 * principais: 00 (escola), 20 (turmas) e 60 (matrículas), pipe-delimitado,
 * mais o relatório de completude apontando campos obrigatórios ausentes.
 */
class EducacensoService
{
    /** Campos obrigatórios do censo checados por entidade. */
    public function completude(Escola $escola, int $anoLetivoId): array
    {
        $faltas = [];

        if (empty($escola->codigo_inep)) {
            $faltas[] = 'Escola: código INEP não informado';
        }
        if (empty($escola->dependencia_administrativa)) {
            $faltas[] = 'Escola: dependência administrativa não informada';
        }

        $turmas = $this->turmas($escola, $anoLetivoId);
        foreach ($turmas as $turma) {
            foreach ($this->matriculasAtivas($turma) as $aluno) {
                $p = $aluno->pessoa;
                $faltando = [];
                if (empty($p->cpf) && empty($p->codigo_inep)) {
                    $faltando[] = 'CPF ou código INEP';
                }
                if (empty($p->data_nascimento)) {
                    $faltando[] = 'data de nascimento';
                }
                if (empty($p->sexo)) {
                    $faltando[] = 'sexo';
                }
                if (empty($p->nome_mae)) {
                    $faltando[] = 'nome da mãe';
                }
                if (empty($p->raca_cor)) {
                    $faltando[] = 'raça/cor';
                }
                if ($faltando) {
                    $faltas[] = "{$p->nome} ({$turma->nome}): ".implode(', ', $faltando);
                }
            }
        }

        return $faltas;
    }

    /** Monta o TXT pipe-delimitado com registros 00/20/60. */
    public function gerarTxt(Escola $escola, int $anoLetivoId): string
    {
        $linhas = [];
        $linhas[] = $this->registroEscola($escola);

        foreach ($this->turmas($escola, $anoLetivoId) as $turma) {
            $linhas[] = $this->registroTurma($escola, $turma);
            foreach ($this->matriculasAtivas($turma) as $aluno) {
                $linhas[] = $this->registroMatricula($turma, $aluno);
            }
        }

        return implode("\n", $linhas)."\n";
    }

    private function registroEscola(Escola $escola): string
    {
        return implode('|', [
            '00',
            preg_replace('/\D/', '', (string) $escola->codigo_inep),
            mb_substr($escola->nome ?? '', 0, 100),
            preg_replace('/\D/', '', (string) $escola->cnpj),
            $this->mapDependencia($escola->dependencia_administrativa),
            $escola->endereco ?? '',
            $escola->cidade ?? '',
            $escola->estado ?? '',
        ]);
    }

    private function registroTurma(Escola $escola, Turma $turma): string
    {
        return implode('|', [
            '20',
            preg_replace('/\D/', '', (string) $escola->codigo_inep),
            $turma->id,
            mb_substr($turma->nome ?? '', 0, 80),
            $this->mapTurno($turma->turno),
            $turma->etapa->nome ?? '',
            $turma->capacidade_maxima ?? '',
        ]);
    }

    private function registroMatricula(Turma $turma, Aluno $aluno): string
    {
        $p = $aluno->pessoa;

        return implode('|', [
            '60',
            $turma->id,
            preg_replace('/\D/', '', (string) ($p->codigo_inep ?: '')),
            mb_substr($p->nome ?? '', 0, 100),
            preg_replace('/\D/', '', (string) $p->cpf),
            $p->data_nascimento ? date('dmY', strtotime((string) $p->data_nascimento)) : '',
            $this->mapSexo($p->sexo),
            $this->mapRaca($p->raca_cor),
            mb_substr((string) $p->nome_mae, 0, 100),
            $aluno->registro_academico ?? '',
        ]);
    }

    private function turmas(Escola $escola, int $anoLetivoId): Collection
    {
        return Turma::withoutGlobalScopes()
            ->with('etapa')
            ->where('escola_id', $escola->id)
            ->where('ano_letivo_id', $anoLetivoId)
            ->where('ativo', 'S')
            ->orderBy('nome')
            ->get();
    }

    private function matriculasAtivas(Turma $turma): Collection
    {
        return Aluno::withoutGlobalScopes()
            ->with('pessoa')
            ->whereHas('matriculas', function ($q) use ($turma) {
                $q->withoutGlobalScopes()
                    ->where('turma_id', $turma->id)
                    ->whereIn('status', ['ativa', 'cursando']);
            })
            ->where('ativo', 'S')
            ->orderBy('id')
            ->get();
    }

    private function mapDependencia(?string $valor): string
    {
        return ['federal' => '1', 'estadual' => '2', 'municipal' => '3', 'privada' => '4'][$valor] ?? '';
    }

    private function mapTurno(?string $valor): string
    {
        return ['matutino' => '1', 'vespertino' => '2', 'noturno' => '3', 'integral' => '4'][$valor] ?? '';
    }

    private function mapSexo(?string $valor): string
    {
        return ['m' => '1', 'masculino' => '1', 'f' => '2', 'feminino' => '2'][mb_strtolower((string) $valor)] ?? '';
    }

    private function mapRaca(?string $valor): string
    {
        return [
            'nao_declarada' => '0', 'branca' => '1', 'preta' => '2',
            'parda' => '3', 'amarela' => '4', 'indigena' => '5',
        ][$valor] ?? '';
    }

    /** Anos letivos disponíveis para o seletor da tela. */
    public function anosLetivos(int $empresaId): Collection
    {
        return AnoLetivo::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->orderByDesc('ano')
            ->get();
    }
}
