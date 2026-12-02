<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Mensalidade;
use App\Models\NfseEmissao;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Emissao de NFS-e das mensalidades. Como cada prefeitura tem
 * webservice proprio, o sistema trabalha com dois modos:
 *
 * - manual: a emissao entra na fila e a secretaria emite no portal
 *   da prefeitura, registrando numero/codigo de verificacao aqui;
 * - agregador: envio automatico via API de intermediador (Focus NFe,
 *   eNotas, NFE.io e similares — API REST padrao de "enviar RPS e
 *   consultar retorno"), configurado na tela de integracoes.
 *
 * Com nfse_emitir_automatico ligado, toda baixa de mensalidade
 * enfileira a emissao da nota.
 */
class NfseService
{
    /** Enfileira a emissao da nota de uma mensalidade recebida. */
    public function enfileirarParaMensalidade(Mensalidade $mensalidade): ?NfseEmissao
    {
        $empresa = Empresa::query()->find($mensalidade->empresa_id);

        if (! $empresa || $empresa->nfse_provedor === 'nenhum' || ! $empresa->nfse_provedor) {
            return null;
        }

        $existente = NfseEmissao::query()
            ->where('mensalidade_id', $mensalidade->id)
            ->whereIn('status', ['pendente', 'processando', 'emitida'])
            ->first();

        if ($existente) {
            return $existente;
        }

        $mensalidade->loadMissing(['matricula.aluno.pessoa', 'matricula.aluno.responsaveis.pessoa']);

        // Tomador da nota: responsavel financeiro do aluno (pivot tipo),
        // caindo para o principal e por fim para o proprio aluno.
        $responsaveis = $mensalidade->matricula?->aluno?->responsaveis ?? collect();
        $financeiro = $responsaveis->first(fn ($r) => $r->pivot?->tipo === 'financeiro')
            ?? $responsaveis->first(fn ($r) => $r->pivot?->principal)
            ?? $responsaveis->first();
        $responsavel = $financeiro?->pessoa;
        $aluno = $mensalidade->matricula?->aluno?->pessoa;
        $tomador = $responsavel ?? $aluno;

        $emissao = NfseEmissao::create([
            'mensalidade_id' => $mensalidade->id,
            'matricula_id' => $mensalidade->matricula_id,
            'status' => 'pendente',
            'valor' => $mensalidade->valor,
            'descricao' => 'Mensalidade escolar'.($mensalidade->competencia ? ' — '.$mensalidade->competencia : ''),
            'tomador_nome' => $tomador?->nome,
            'tomador_documento' => preg_replace('/\D/', '', (string) ($tomador?->cpf ?? '')),
            'tomador_email' => $tomador?->email,
            'competencia' => $mensalidade->competencia,
        ]);

        if ($empresa->nfse_provedor === 'agregador') {
            $this->enviarAoAgregador($emissao, $empresa);
        }

        return $emissao;
    }

    /** Envia a emissao pendente ao agregador configurado. */
    public function enviarAoAgregador(NfseEmissao $emissao, ?Empresa $empresa = null): bool
    {
        $empresa ??= Empresa::query()->find($emissao->empresa_id);

        if (! $empresa?->nfse_api_url || ! $empresa?->nfse_api_token) {
            $emissao->update(['status' => 'erro', 'erro_mensagem' => 'Agregador não configurado (URL/token ausentes).']);

            return false;
        }

        $emissao->update(['status' => 'processando', 'erro_mensagem' => null]);

        $referencia = 'nfse-'.$emissao->id;

        try {
            // Contrato REST generico compativel com os principais
            // agregadores: POST {url}/nfse com os dados do RPS; o
            // retorno traz numero/codigo de verificacao quando a
            // prefeitura autoriza, ou o agregador consulta depois.
            $resposta = Http::withToken($empresa->nfse_api_token)
                ->acceptJson()
                ->timeout(30)
                ->post(rtrim($empresa->nfse_api_url, '/').'/nfse', [
                    'referencia' => $referencia,
                    'prestador' => [
                        'inscricao_municipal' => $empresa->nfse_inscricao_municipal,
                    ],
                    'tomador' => [
                        'nome' => $emissao->tomador_nome,
                        'cpf_cnpj' => $emissao->tomador_documento,
                        'email' => $emissao->tomador_email,
                    ],
                    'servico' => [
                        'codigo' => $empresa->nfse_codigo_servico,
                        'descricao' => $emissao->descricao,
                        'valor' => (float) $emissao->valor,
                    ],
                ]);

            $dados = $resposta->json() ?? [];

            if ($resposta->successful()) {
                $autorizada = ! empty($dados['numero']) || ! empty($dados['numero_nfse']);

                $emissao->update([
                    'status' => $autorizada ? 'emitida' : 'processando',
                    'referencia_externa' => $referencia,
                    'numero_nfse' => $dados['numero'] ?? $dados['numero_nfse'] ?? null,
                    'codigo_verificacao' => $dados['codigo_verificacao'] ?? null,
                    'link_pdf' => $dados['link_pdf'] ?? $dados['pdf'] ?? null,
                    'emitida_em' => $autorizada ? now() : null,
                    'erro_mensagem' => null,
                ]);

                return true;
            }

            $emissao->update([
                'status' => 'erro',
                'erro_mensagem' => mb_substr((string) ($dados['mensagem'] ?? $dados['erro'] ?? $resposta->body()), 0, 1000),
            ]);
        } catch (\Throwable $e) {
            Log::warning('NFS-e: falha ao enviar ao agregador', ['emissao' => $emissao->id, 'erro' => $e->getMessage()]);
            $emissao->update(['status' => 'erro', 'erro_mensagem' => mb_substr($e->getMessage(), 0, 1000)]);
        }

        return false;
    }

    /** Registra manualmente os dados da nota emitida na prefeitura. */
    public function registrarEmissaoManual(NfseEmissao $emissao, string $numero, ?string $codigoVerificacao): void
    {
        $emissao->update([
            'status' => 'emitida',
            'numero_nfse' => $numero,
            'codigo_verificacao' => $codigoVerificacao,
            'emitida_em' => now(),
            'erro_mensagem' => null,
        ]);
    }
}
