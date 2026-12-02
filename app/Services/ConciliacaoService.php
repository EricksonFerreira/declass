<?php

namespace App\Services;

use App\Models\ConciliacaoImportacao;
use App\Models\ConciliacaoLancamento;
use App\Models\ContaReceber;

/**
 * Conciliacao bancaria: interpreta extratos OFX e CSV, deduplica
 * lancamentos por hash e sugere o casamento com contas a receber
 * pendentes pelo valor exato e proximidade da data de vencimento.
 */
class ConciliacaoService
{
    /**
     * Interpreta o conteudo do extrato e grava os lancamentos novos
     * (deduplicados). Retorna a importacao com a contagem.
     */
    public function importar(string $conteudo, string $nomeArquivo, int $empresaId): ConciliacaoImportacao
    {
        $formato = $this->detectarFormato($conteudo, $nomeArquivo);
        $lancamentos = $formato === 'ofx'
            ? $this->parseOfx($conteudo)
            : $this->parseCsv($conteudo);

        $importacao = ConciliacaoImportacao::create([
            'empresa_id' => $empresaId,
            'arquivo_nome' => $nomeArquivo,
            'formato' => $formato,
            'total_lancamentos' => 0,
        ]);

        $gravados = 0;
        foreach ($lancamentos as $lanc) {
            $hash = sha1($lanc['data'].$lanc['valor'].$lanc['tipo'].mb_substr((string) $lanc['descricao'], 0, 80));

            $criado = ConciliacaoLancamento::firstOrCreate(
                ['empresa_id' => $empresaId, 'hash_lancamento' => $hash],
                array_merge($lanc, ['importacao_id' => $importacao->id, 'status' => 'pendente'])
            );

            if ($criado->wasRecentlyCreated) {
                $gravados++;
                $this->sugerirCasamento($criado, $empresaId);
            }
        }

        $importacao->update(['total_lancamentos' => $gravados]);

        return $importacao;
    }

    /**
     * Sugestao de casamento para creditos: conta a receber pendente
     * com valor exato e vencimento a ate 5 dias da data do lancamento.
     */
    public function sugerirCasamento(ConciliacaoLancamento $lancamento, int $empresaId): void
    {
        if ($lancamento->tipo !== 'credito' || $lancamento->status !== 'pendente') {
            return;
        }

        $candidatas = ContaReceber::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->where('status', 'prevista')
            ->where('valor', $lancamento->valor)
            ->whereBetween('data_vencimento', [
                $lancamento->data->copy()->subDays(5)->toDateString(),
                $lancamento->data->copy()->addDays(5)->toDateString(),
            ])
            // nao sugerir conta ja conciliada por outro lancamento
            ->whereNotIn('id', ConciliacaoLancamento::withoutGlobalScopes()
                ->where('empresa_id', $empresaId)
                ->where('status', 'conciliado')
                ->whereNotNull('conta_receber_id')
                ->pluck('conta_receber_id'))
            ->orderBy('data_vencimento')
            ->get();

        if ($candidatas->count() >= 1) {
            $lancamento->update(['conta_sugerida_id' => $candidatas->first()->id]);
        }
    }

    /**
     * Confirma o casamento: baixa a conta a receber e marca o
     * lancamento como conciliado.
     */
    public function conciliar(ConciliacaoLancamento $lancamento, ContaReceber $conta): void
    {
        if ($lancamento->status !== 'pendente') {
            throw new \DomainException('Lançamento já foi processado.');
        }

        if ($conta->status === 'prevista') {
            $conta->update([
                'status' => 'recebida',
                'data_recebimento' => $lancamento->data->toDateString(),
                'forma_recebimento' => 'transferencia',
            ]);
        }

        $lancamento->update([
            'status' => 'conciliado',
            'conta_receber_id' => $conta->id,
        ]);
    }

    /** OFX (SGML ou XML): blocos STMTTRN com TRNTYPE/DTPOSTED/TRNAMT/MEMO. */
    private function parseOfx(string $conteudo): array
    {
        $lancamentos = [];
        preg_match_all('/<STMTTRN>(.*?)<\/STMTTRN>/is', $conteudo, $blocos);

        // arquivo SGML (sem fechamento de tag): captura ate o proximo marcador
        if (empty($blocos[1])) {
            preg_match_all('/<STMTTRN>(.*?)(?=<STMTTRN>|<\/BANKTRANLIST>)/is', $conteudo, $blocos);
        }

        foreach ($blocos[1] ?? [] as $bloco) {
            $tipo = $this->extrairTag($bloco, 'TRNTYPE');
            $valor = (float) $this->extrairTag($bloco, 'TRNAMT');
            $dataBruta = $this->extrairTag($bloco, 'DTPOSTED');
            $memo = $this->extrairTag($bloco, 'MEMO') ?: $this->extrairTag($bloco, 'NAME');

            if (! $dataBruta || $valor == 0.0) {
                continue;
            }

            $data = \DateTime::createFromFormat('Ymd', substr($dataBruta, 0, 8));
            if (! $data) {
                continue;
            }

            $lancamentos[] = [
                'data' => $data->format('Y-m-d'),
                'descricao' => trim((string) $memo) ?: null,
                'valor' => abs($valor),
                'tipo' => $valor >= 0 ? 'credito' : 'debito',
            ];
        }

        return $lancamentos;
    }

    /** CSV simples: data;descricao;valor (separador ; ou ,) — valor negativo = debito. */
    private function parseCsv(string $conteudo): array
    {
        $lancamentos = [];
        $linhas = preg_split('/\r\n|\r|\n/', trim($conteudo));

        foreach ($linhas as $i => $linha) {
            $linha = trim($linha);
            if ($linha === '') {
                continue;
            }

            $separador = substr_count($linha, ';') >= 2 ? ';' : ',';
            $partes = array_map('trim', explode($separador, $linha));

            if (count($partes) < 3) {
                continue;
            }

            // pula cabecalho
            if ($i === 0 && ! preg_match('/\d/', $partes[0])) {
                continue;
            }

            $data = $this->normalizarData($partes[0]);
            $valor = (float) str_replace(['.', ','], ['', '.'], preg_replace('/[^\d.,-]/', '', $partes[2]));
            // valor com milhar brasileiro "1.234,56": coberto acima; formato americano simples:
            if (! str_contains($partes[2], ',')) {
                $valor = (float) preg_replace('/[^\d.-]/', '', $partes[2]);
            }

            if (! $data || $valor == 0.0) {
                continue;
            }

            $lancamentos[] = [
                'data' => $data,
                'descricao' => $partes[1] ?: null,
                'valor' => abs($valor),
                'tipo' => $valor >= 0 ? 'credito' : 'debito',
            ];
        }

        return $lancamentos;
    }

    private function normalizarData(string $bruta): ?string
    {
        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $formato) {
            $data = \DateTime::createFromFormat($formato, trim($bruta));
            if ($data) {
                return $data->format('Y-m-d');
            }
        }

        return null;
    }

    private function extrairTag(string $bloco, string $tag): ?string
    {
        if (preg_match("/<{$tag}>([^<\\r\\n]+)/i", $bloco, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    private function detectarFormato(string $conteudo, string $nomeArquivo): string
    {
        if (str_contains($conteudo, '<OFX') || str_contains($conteudo, 'OFXHEADER') || str_ends_with(mb_strtolower($nomeArquivo), '.ofx')) {
            return 'ofx';
        }

        return 'csv';
    }
}
