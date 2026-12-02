<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bloqueio de servicos do portal por inadimplencia: a empresa escolhe
 * quais areas o aluno/responsavel em atraso perde acesso (notas,
 * tarefas, materiais, frequencia) e a tolerancia em dias apos o
 * vencimento antes de bloquear. Financeiro nunca e bloqueado —
 * a familia precisa conseguir ver e pagar a pendencia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->json('bloqueio_inadimplencia')->nullable()->after('cobranca_juros_mes_percentual');
            $table->unsignedSmallInteger('bloqueio_tolerancia_dias')->default(0)->after('bloqueio_inadimplencia');
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn(['bloqueio_inadimplencia', 'bloqueio_tolerancia_dias']);
        });
    }
};
