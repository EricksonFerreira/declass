<?php

namespace App\Services;

use App\Models\Empresa;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cota de armazenamento por tenant. O contador em
 * empresas.storage_bytes_usados e incremental (upload soma,
 * exclusao subtrai) e o comando storage:recalcular-cotas corrige
 * drift varrendo o disco uma vez por noite.
 *
 * Regras de bloqueio: a partir de 80% a UI avisa; em 100% upload
 * novo e rejeitado com ValidationException (cai no fluxo normal de
 * erro de formulario — nenhum controller precisa tratar nada).
 */
class StorageQuotaService
{
    public const LIMITE_AVISO = 80.0;

    /** Rejeita o upload se a empresa ja estourou a cota. */
    public function verificarDisponivel(int $empresaId): void
    {
        $empresa = Empresa::withoutGlobalScopes()->find($empresaId);

        if (! $empresa) {
            return;
        }

        if ((float) $empresa->storage_cota_bytes <= 0) {
            return; // sem cota configurada = ilimitado
        }

        if ((float) $empresa->storage_bytes_usados >= (float) $empresa->storage_cota_bytes) {
            throw ValidationException::withMessages([
                'arquivo' => 'O limite de armazenamento da escola foi atingido '
                    .'('.$this->formatarBytes((float) $empresa->storage_bytes_usados).' de '
                    .$this->formatarBytes((float) $empresa->storage_cota_bytes).'). '
                    .'Exclua anexos antigos ou fale com o suporte para ampliar o plano antes de enviar novos arquivos.',
            ]);
        }
    }

    /** Soma bytes ao contador da empresa (apos upload gravado). */
    public function registrarUpload(int $empresaId, int $bytes): void
    {
        if ($bytes <= 0) {
            return;
        }

        DB::table('empresas')->where('id', $empresaId)->increment('storage_bytes_usados', $bytes);
    }

    /** Abate bytes do contador (apos exclusao), sem ficar negativo. */
    public function registrarExclusao(int $empresaId, int $bytes): void
    {
        if ($bytes <= 0) {
            return;
        }

        // CASE em vez de GREATEST — SQLite (testes) nao tem GREATEST.
        DB::table('empresas')->where('id', $empresaId)
            ->update(['storage_bytes_usados' => DB::raw('CASE WHEN storage_bytes_usados - '.(int) $bytes.' < 0 THEN 0 ELSE storage_bytes_usados - '.(int) $bytes.' END')]);
    }

    /** Percentual de uso (0-100+) para o widget do dashboard. */
    public function percentualUso(Empresa $empresa): float
    {
        if ((float) $empresa->storage_cota_bytes <= 0) {
            return 0.0;
        }

        return round(((float) $empresa->storage_bytes_usados / (float) $empresa->storage_cota_bytes) * 100, 1);
    }

    public function formatarBytes(float $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 1, ',', '.').' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        return number_format($bytes / 1024, 0, ',', '.').' KB';
    }
}
