<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cota de armazenamento por tenant: contador incremental de bytes
 * usados (corrigido por recalculo noturno contra o disco), limite
 * por empresa e flag da politica de retencao de entregas antigas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            if (! Schema::hasColumn('empresas', 'storage_bytes_usados')) {
                $table->bigInteger('storage_bytes_usados')->default(0)->after('nfse_emitir_automatico');
            }
            if (! Schema::hasColumn('empresas', 'storage_cota_bytes')) {
                $table->bigInteger('storage_cota_bytes')->default(10737418240)->after('storage_bytes_usados'); // 10 GB
            }
            if (! Schema::hasColumn('empresas', 'retencao_entregas')) {
                $table->boolean('retencao_entregas')->default(true)->after('storage_cota_bytes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            foreach (['storage_bytes_usados', 'storage_cota_bytes', 'retencao_entregas'] as $coluna) {
                if (Schema::hasColumn('empresas', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
