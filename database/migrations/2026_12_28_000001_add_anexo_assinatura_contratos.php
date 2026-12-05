<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            if (! Schema::hasColumn('contratos', 'metodo_assinatura')) {
                $table->string('metodo_assinatura', 20)->nullable()->after('status'); // digital | anexo
            }
            if (! Schema::hasColumn('contratos', 'arquivo_assinado_path')) {
                $table->string('arquivo_assinado_path')->nullable()->after('hash_verificacao');
            }
            if (! Schema::hasColumn('contratos', 'ano_letivo_id')) {
                $table->unsignedBigInteger('ano_letivo_id')->nullable()->after('matricula_id');
                $table->index('ano_letivo_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropColumn(['metodo_assinatura', 'arquivo_assinado_path', 'ano_letivo_id']);
        });
    }
};
