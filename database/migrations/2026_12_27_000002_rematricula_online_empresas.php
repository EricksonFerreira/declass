<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rematricula online self-service: a secretaria abre um ano letivo
 * de destino e as familias rematriculam os alunos pelo portal,
 * escolhendo a turma — usa a mesma regra da rematricula em lote.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->boolean('rematricula_online')->default(false)->after('bloqueio_tolerancia_dias');
            $table->unsignedBigInteger('rematricula_ano_letivo_id')->nullable()->after('rematricula_online');
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn(['rematricula_online', 'rematricula_ano_letivo_id']);
        });
    }
};
