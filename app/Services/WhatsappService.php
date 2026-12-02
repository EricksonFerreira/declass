<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\WhatsappMensagem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Envio automatico de WhatsApp via Evolution API (self-hosted,
 * padrao de mercado para WhatsApp Business nao-oficial). Quando a
 * empresa nao tem provedor automatico configurado, as mensagens
 * seguem na fila de envio assistido (wa.me) como antes.
 */
class WhatsappService
{
    /** A empresa tem envio automatico configurado e completo? */
    public function envioAutomaticoAtivo(Empresa $empresa): bool
    {
        return $empresa->whatsapp_provedor === 'evolution'
            && ! empty($empresa->evolution_api_url)
            && ! empty($empresa->evolution_api_key)
            && ! empty($empresa->evolution_instancia);
    }

    /**
     * Envia uma mensagem pendente pela Evolution API.
     * Retorna true em sucesso; em falha grava erro na mensagem.
     */
    public function enviarAutomatico(WhatsappMensagem $mensagem, Empresa $empresa): bool
    {
        $url = rtrim((string) $empresa->evolution_api_url, '/')
            .'/message/sendText/'.rawurlencode((string) $empresa->evolution_instancia);

        try {
            $resposta = Http::timeout(15)
                ->withHeaders(['apikey' => $empresa->evolution_api_key])
                ->post($url, [
                    'number' => $this->numeroInternacional($mensagem->telefone),
                    'text' => $mensagem->mensagem,
                ]);
        } catch (\Throwable $e) {
            Log::warning('whatsapp.evolution.falha_conexao', ['mensagem_id' => $mensagem->id, 'erro' => $e->getMessage()]);
            $this->marcarErro($mensagem, 'falha de conexão com a API');

            return false;
        }

        if ($resposta->successful()) {
            $mensagem->update([
                'status' => 'enviada',
                'enviado_em' => now(),
                'enviado_por' => null, // envio automatico — sem usuario
            ]);

            return true;
        }

        Log::warning('whatsapp.evolution.erro_api', [
            'mensagem_id' => $mensagem->id,
            'status' => $resposta->status(),
            'corpo' => mb_substr($resposta->body(), 0, 300),
        ]);
        $this->marcarErro($mensagem, "API respondeu {$resposta->status()}");

        return false;
    }

    /** Telefone só-digitos para o formato internacional da Evolution (55…). */
    public function numeroInternacional(string $telefone): string
    {
        $digitos = preg_replace('/\D+/', '', $telefone);

        return str_starts_with($digitos, '55') ? $digitos : '55'.$digitos;
    }

    private function marcarErro(WhatsappMensagem $mensagem, string $motivo): void
    {
        // Ate 3 tentativas a mensagem continua pendente (reprocessada no
        // proximo ciclo); depois disso vira erro definitivo visivel na central.
        $tentativas = (int) $mensagem->tentativas + 1;
        $mensagem->update([
            'tentativas' => $tentativas,
            'status' => $tentativas >= 3 ? 'erro' : 'pendente',
        ]);
    }
}
