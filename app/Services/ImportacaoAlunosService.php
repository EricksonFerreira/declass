<?php

namespace App\Services;

use App\Models\Aluno;
use App\Models\Pessoa;
use App\Models\Responsavel;
use Illuminate\Support\Facades\DB;

/**
 * Importacao em massa de alunos e responsaveis via CSV.
 * Formato esperado (separador ; ou ,): nome_aluno, data_nascimento,
 * nome_responsavel, cpf_responsavel, telefone_responsavel,
 * email_responsavel, parentesco. O responsavel e deduplicado pelo
 * CPF — varios irmaos no arquivo compartilham o mesmo responsavel.
 */
class ImportacaoAlunosService
{
    public const COLUNAS = [
        'nome_aluno', 'data_nascimento', 'nome_responsavel',
        'cpf_responsavel', 'telefone_responsavel', 'email_responsavel', 'parentesco',
    ];

    /**
     * Interpreta o CSV e devolve as linhas normalizadas com erros
     * de validacao por linha — usado tanto no preview quanto na
     * confirmacao (o arquivo e reprocessado, estado zero entre passos).
     *
     * @return array<int, array{linha: int, dados: array, erros: array<int, string>}>
     */
    public function analisar(string $conteudo): array
    {
        $linhas = preg_split('/\r\n|\r|\n/', trim($conteudo));
        $resultado = [];

        foreach ($linhas as $i => $linha) {
            $linha = trim($linha);
            if ($linha === '') {
                continue;
            }

            $separador = substr_count($linha, ';') >= substr_count($linha, ',') ? ';' : ',';
            $partes = array_map(fn ($p) => trim(trim($p), '"'), explode($separador, $linha));

            // pula o cabecalho quando a primeira linha nao tem data numerica
            if ($i === 0 && preg_match('/[a-zA-Z]/', $partes[0] ?? '') && ! preg_match('/\d{2}\/\d{2}\/\d{4}/', $partes[1] ?? '')) {
                continue;
            }

            $dados = [
                'nome_aluno' => $partes[0] ?? '',
                'data_nascimento' => $partes[1] ?? '',
                'nome_responsavel' => $partes[2] ?? '',
                'cpf_responsavel' => preg_replace('/\D/', '', $partes[3] ?? ''),
                'telefone_responsavel' => $partes[4] ?? '',
                'email_responsavel' => $partes[5] ?? '',
                'parentesco' => $partes[6] ?? '',
            ];

            $erros = [];
            if (mb_strlen($dados['nome_aluno']) < 3) {
                $erros[] = 'nome do aluno ausente ou muito curto';
            }

            $nascimento = \DateTime::createFromFormat('d/m/Y', $dados['data_nascimento'])
                ?: \DateTime::createFromFormat('Y-m-d', $dados['data_nascimento']);
            if (! $nascimento) {
                $erros[] = 'data de nascimento inválida (use dd/mm/aaaa)';
            } else {
                $dados['data_nascimento_iso'] = $nascimento->format('Y-m-d');
            }

            if (mb_strlen($dados['nome_responsavel']) < 3) {
                $erros[] = 'nome do responsável ausente';
            }

            if ($dados['cpf_responsavel'] !== '' && strlen($dados['cpf_responsavel']) !== 11) {
                $erros[] = 'CPF do responsável incompleto';
            }

            $resultado[] = ['linha' => $i + 1, 'dados' => $dados, 'erros' => $erros];
        }

        return $resultado;
    }

    /**
     * Importa as linhas validas. Retorna contagens para o resumo.
     * Linhas com erro sao ignoradas silenciosamente (ja sinalizadas
     * no preview). Duplicados: aluno com mesmo nome+nascimento no
     * tenant e pulado; responsavel com mesmo CPF e reutilizado.
     *
     * @return array{importados: int, pulados: int, responsaveis_criados: int}
     */
    public function importar(array $linhasAnalisadas, int $empresaId): array
    {
        $importados = 0;
        $pulados = 0;
        $responsaveisCriados = 0;
        $cacheResponsaveis = [];

        foreach ($linhasAnalisadas as $item) {
            if ($item['erros'] !== []) {
                continue;
            }

            $dados = $item['dados'];

            $jaExiste = Aluno::withoutGlobalScopes()
                ->where('empresa_id', $empresaId)
                ->whereHas('pessoa', fn ($q) => $q
                    ->where('nome', $dados['nome_aluno'])
                    ->whereDate('data_nascimento', $dados['data_nascimento_iso']))
                ->exists();

            if ($jaExiste) {
                $pulados++;

                continue;
            }

            DB::transaction(function () use ($dados, $empresaId, &$importados, &$responsaveisCriados, &$cacheResponsaveis) {
                $pessoaAluno = Pessoa::create([
                    'empresa_id' => $empresaId,
                    'nome' => $dados['nome_aluno'],
                    'data_nascimento' => $dados['data_nascimento_iso'],
                ]);

                $aluno = Aluno::create([
                    'empresa_id' => $empresaId,
                    'pessoa_id' => $pessoaAluno->id,
                ]);

                // responsavel deduplicado pelo CPF dentro do arquivo e do tenant
                $cpf = $dados['cpf_responsavel'];
                $responsavel = $cpf !== '' && isset($cacheResponsaveis[$cpf])
                    ? $cacheResponsaveis[$cpf]
                    : null;

                if (! $responsavel && $cpf !== '') {
                    $responsavel = Responsavel::withoutGlobalScopes()
                        ->where('empresa_id', $empresaId)
                        ->whereHas('pessoa', fn ($q) => $q->where('cpf', $cpf))
                        ->first();
                }

                if (! $responsavel) {
                    $pessoaResp = Pessoa::create([
                        'empresa_id' => $empresaId,
                        'nome' => $dados['nome_responsavel'],
                        'cpf' => $cpf !== '' ? $cpf : null,
                        'telefone' => $dados['telefone_responsavel'] ?: null,
                        'email' => $dados['email_responsavel'] ?: null,
                    ]);

                    $responsavel = Responsavel::create([
                        'empresa_id' => $empresaId,
                        'pessoa_id' => $pessoaResp->id,
                    ]);
                    $responsaveisCriados++;
                }

                if ($cpf !== '') {
                    $cacheResponsaveis[$cpf] = $responsavel;
                }

                $aluno->responsaveis()->syncWithoutDetaching([
                    $responsavel->id => [
                        'tipo' => $dados['parentesco'] ?: 'responsavel',
                        'principal' => true,
                    ],
                ]);

                $importados++;
            });
        }

        return [
            'importados' => $importados,
            'pulados' => $pulados,
            'responsaveis_criados' => $responsaveisCriados,
        ];
    }
}
