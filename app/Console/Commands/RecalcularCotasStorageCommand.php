<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Recalcula o uso real de storage de cada tenant varrendo os
 * discos (public e local) sob o prefixo empresas/{id}/ e corrige
 * o contador incremental — drift acontece por uploads legados,
 * falhas de transacao e caminhos fora do UploadStorage. Roda
 * toda noite pelo scheduler.
 */
class RecalcularCotasStorageCommand extends Command
{
    protected $signature = 'storage:recalcular-cotas';

    protected $description = 'Recalcula o uso de storage por tenant varrendo o disco e corrige empresas.storage_bytes_usados';

    public function handle(): int
    {
        $usoPorEmpresa = [];

        foreach (['public', null] as $disk) {
            $storage = Storage::disk($disk);

            foreach ($storage->directories() as $raiz) {
                if ($raiz !== 'empresas') {
                    continue;
                }

                foreach ($storage->directories('empresas') as $dirEmpresa) {
                    if (! preg_match('#^empresas/(\d+)$#', $dirEmpresa, $m)) {
                        continue;
                    }

                    $empresaId = (int) $m[1];

                    foreach ($storage->allFiles($dirEmpresa) as $path) {
                        $usoPorEmpresa[$empresaId] = ($usoPorEmpresa[$empresaId] ?? 0) + (int) $storage->size($path);
                    }
                }
            }
        }

        $corrigidas = 0;

        foreach (DB::table('empresas')->select('id', 'storage_bytes_usados')->get() as $empresa) {
            $real = $usoPorEmpresa[$empresa->id] ?? 0;
            unset($usoPorEmpresa[$empresa->id]);

            if ((int) $empresa->storage_bytes_usados !== $real) {
                DB::table('empresas')->where('id', $empresa->id)->update(['storage_bytes_usados' => $real]);
                $corrigidas++;
                $this->line("empresa {$empresa->id}: {$empresa->storage_bytes_usados} → {$real} bytes");
            }
        }

        // Pastas de tenant sem empresa correspondente no banco nao
        // entram em cota nenhuma — so reporta.
        foreach (array_keys($usoPorEmpresa) as $empresaIdOrfa) {
            $this->warn("empresas/{$empresaIdOrfa} existe no disco sem empresa no banco — verificar manualmente.");
        }

        $this->info("Cotas recalculadas — {$corrigidas} empresas corrigidas.");

        return self::SUCCESS;
    }
}
