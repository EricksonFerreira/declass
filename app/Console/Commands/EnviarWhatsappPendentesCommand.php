<?php

namespace App\Console\Commands;

use App\Models\Empresa;
use App\Models\WhatsappMensagem;
use App\Services\WhatsappService;
use Illuminate\Console\Command;

/**
 * Dispara as mensagens de WhatsApp pendentes das empresas com
 * envio automatico configurado (Evolution API). Empresas no modo
 * manual continuam com a fila de envio assistido intacta.
 */
class EnviarWhatsappPendentesCommand extends Command
{
    protected $signature = 'whatsapp:enviar-pendentes {--limite=50}';

    protected $description = 'Envia mensagens de WhatsApp pendentes via Evolution API (empresas com provedor automático)';

    public function handle(WhatsappService $service): int
    {
        $empresas = Empresa::withoutGlobalScopes()
            ->where('whatsapp_provedor', 'evolution')
            ->whereNotNull('evolution_api_url')
            ->whereNotNull('evolution_api_key')
            ->whereNotNull('evolution_instancia')
            ->get();

        if ($empresas->isEmpty()) {
            $this->info('Nenhuma empresa com envio automático configurado.');

            return self::SUCCESS;
        }

        $enviadas = 0;
        $falhas = 0;

        foreach ($empresas as $empresa) {
            if (! $service->envioAutomaticoAtivo($empresa)) {
                continue;
            }

            $pendentes = WhatsappMensagem::withoutGlobalScopes()
                ->where('empresa_id', $empresa->id)
                ->where('status', 'pendente')
                ->orderBy('id')
                ->limit((int) $this->option('limite'))
                ->get();

            foreach ($pendentes as $mensagem) {
                $service->enviarAutomatico($mensagem, $empresa) ? $enviadas++ : $falhas++;
            }
        }

        $this->info("WhatsApp: {$enviadas} enviada(s), {$falhas} falha(s).");

        return self::SUCCESS;
    }
}
