<?php

namespace App\Services;

use App\Models\Mensalidade;
use App\Models\Renegociacao;
use App\Services\Pagamentos\GatewayPagamentoManager;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Renegociacao de dividas: cancela as mensalidades em aberto
 * escolhidas (origem) e gera um novo parcelamento (novas) com
 * desconto/acrescimo. Cobrancas de gateway das origens sao
 * canceladas no provedor em melhor esforco apos o commit.
 */
class RenegociacaoService
{
    /**
     * Mensalidades elegiveis do aluno: pendentes, de qualquer
     * matricula dele, da mais antiga a mais recente.
     */
    public function abertasDoAluno(int $alunoId)
    {
        return Mensalidade::query()
            ->where('status', 'pendente')
            ->whereHas('matricula', fn ($q) => $q->where('aluno_id', $alunoId))
            ->with(['matricula.turma'])
            ->orderBy('vencimento')
            ->get();
    }

    /**
     * Executa o acordo. $dados: mensalidade_ids[], desconto, acrescimo,
     * parcelas, primeiro_vencimento (Y-m-d), observacao.
     */
    public function renegociar(int $alunoId, array $dados): Renegociacao
    {
        $origens = Mensalidade::query()
            ->whereIn('id', $dados['mensalidade_ids'])
            ->where('status', 'pendente')
            ->whereHas('matricula', fn ($q) => $q->where('aluno_id', $alunoId))
            ->lockForUpdate()
            ->get();

        if ($origens->isEmpty()) {
            throw new DomainException('Nenhuma mensalidade em aberto selecionada.');
        }
        if ($origens->count() !== count(array_unique($dados['mensalidade_ids']))) {
            throw new DomainException('Há mensalidades inválidas, já pagas ou de outro aluno na seleção.');
        }

        // As parcelas novas nascem na matricula mais recente do aluno
        // (mesmo encerrada — e o vinculo vigente na epoca do acordo).
        $matricula = \App\Models\Matricula::query()
            ->where('aluno_id', $alunoId)
            ->orderByDesc('id')
            ->first();
        abort_if(! $matricula, 422, 'Aluno sem matrícula para vincular o acordo.');

        $valorOriginal = round($origens->sum('valor'), 2);
        $desconto = round((float) ($dados['desconto'] ?? 0), 2);
        $acrescimo = round((float) ($dados['acrescimo'] ?? 0), 2);
        $total = round($valorOriginal - $desconto + $acrescimo, 2);
        $parcelas = (int) $dados['parcelas'];

        if ($desconto < 0 || $acrescimo < 0) {
            throw new DomainException('Desconto e acréscimo não podem ser negativos.');
        }
        if ($total <= 0) {
            throw new DomainException('O valor total do acordo precisa ser maior que zero.');
        }
        if ($parcelas < 1 || $parcelas > 36) {
            throw new DomainException('O número de parcelas precisa estar entre 1 e 36.');
        }

        $renegociacao = DB::transaction(function () use ($origens, $matricula, $valorOriginal, $desconto, $acrescimo, $total, $parcelas, $dados) {
            $renegociacao = Renegociacao::create([
                'matricula_id' => $matricula->id,
                'valor_original' => $valorOriginal,
                'desconto' => $desconto,
                'acrescimo' => $acrescimo,
                'valor_total' => $total,
                'parcelas' => $parcelas,
                'primeiro_vencimento' => $dados['primeiro_vencimento'],
                'observacao' => $dados['observacao'] ?? null,
                'status' => 'ativa',
            ]);

            // Origens: canceladas com referencia ao acordo.
            foreach ($origens as $origem) {
                $origem->update([
                    'status' => 'cancelada',
                    'observacoes' => trim(($origem->observacoes ? $origem->observacoes.' ' : '')
                        ."[Cancelada na renegociação #{$renegociacao->id}]"),
                ]);

                $renegociacao->itens()->create([
                    'mensalidade_id' => $origem->id,
                    'tipo' => 'origem',
                    'valor' => $origem->valor,
                ]);
            }

            // Parcelas novas: rateio com centavos residuais na primeira.
            $valorParcela = round($total / $parcelas, 2);
            $primeiroVencimento = Carbon::parse($dados['primeiro_vencimento']);

            for ($i = 0; $i < $parcelas; $i++) {
                $vencimento = $primeiroVencimento->copy()->addMonthsNoOverflow($i);
                $valor = $i === 0
                    ? round($total - $valorParcela * ($parcelas - 1), 2)
                    : $valorParcela;

                $nova = Mensalidade::create([
                    'escola_id' => $origens->first()->escola_id,
                    'matricula_id' => $matricula->id,
                    'plano_mensalidade_id' => $matricula->plano_mensalidade_id,
                    'competencia' => $vencimento->format('Y-m'),
                    'valor' => $valor,
                    'vencimento' => $vencimento->toDateString(),
                    'status' => 'pendente',
                    'observacoes' => 'Parcela '.($i + 1)."/{$parcelas} do acordo #{$renegociacao->id}",
                ]);

                $renegociacao->itens()->create([
                    'mensalidade_id' => $nova->id,
                    'tipo' => 'nova',
                    'valor' => $valor,
                ]);
            }

            return $renegociacao;
        });

        // Cobrancas de gateway das origens: cancelamento em melhor
        // esforco depois do commit — se o boleto antigo for pago,
        // a sincronizacao ignora mensalidade cancelada.
        $this->cancelarCobrancasGateway($origens->pluck('id')->all());

        return $renegociacao;
    }

    /**
     * Desfaz o acordo: cancela as parcelas novas nao pagas e
     * devolve as origens para pendente. So e possivel se nenhuma
     * parcela nova tiver sido paga.
     */
    public function cancelar(Renegociacao $renegociacao): void
    {
        abort_if($renegociacao->status === 'cancelada', 422, 'Este acordo já está cancelado.');

        $novas = $renegociacao->itensNovos()->with('mensalidade')->get();
        $pagas = $novas->filter(fn ($item) => $item->mensalidade?->status === 'paga');
        abort_if($pagas->isNotEmpty(), 422, 'Não é possível cancelar: já há parcela do acordo paga.');

        $origemIds = [];

        DB::transaction(function () use ($renegociacao, $novas, &$origemIds) {
            foreach ($novas as $item) {
                $item->mensalidade?->update([
                    'status' => 'cancelada',
                    'observacoes' => trim(($item->mensalidade->observacoes ? $item->mensalidade->observacoes.' ' : '')
                        ."[Acordo #{$renegociacao->id} cancelado]"),
                ]);
            }

            foreach ($renegociacao->itensOrigem()->with('mensalidade')->get() as $item) {
                if ($item->mensalidade && $item->mensalidade->status === 'cancelada') {
                    // Limpa os dados de gateway: a cobranca original foi
                    // cancelada no provedor quando o acordo nasceu.
                    $item->mensalidade->update([
                        'status' => 'pendente',
                        'gateway' => null,
                        'metodo_cobranca' => null,
                        'gateway_payment_id' => null,
                        'gateway_status' => null,
                        'boleto_url' => null,
                        'linha_digitavel' => null,
                        'pix_copia_cola' => null,
                        'pix_qr_base64' => null,
                        'gateway_synced_at' => null,
                    ]);
                    $origemIds[] = $item->mensalidade->id;
                }
            }

            $renegociacao->update(['status' => 'cancelada']);
        });
    }

    /** Cancelamento best-effort das cobrancas de gateway das origens. */
    private function cancelarCobrancasGateway(array $mensalidadeIds): void
    {
        $mensalidades = Mensalidade::query()
            ->whereIn('id', $mensalidadeIds)
            ->whereNotNull('gateway_payment_id')
            ->get();

        foreach ($mensalidades as $mensalidade) {
            try {
                if ($mensalidade->gateway_status === 'recebida') {
                    continue;
                }
                app(GatewayPagamentoManager::class)->for($mensalidade->empresa)
                    ->cancelar($mensalidade->gateway_payment_id);
            } catch (\Throwable $e) {
                Log::warning("Renegociação: falha ao cancelar cobrança {$mensalidade->gateway_payment_id} no gateway: {$e->getMessage()}");
            }
        }
    }
}
