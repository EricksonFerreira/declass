<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Taxa de matricula da empresa: quando configurada, toda matricula
 * nova gera automaticamente a cobranca da taxa (uma mensalidade
 * especial) — a familia paga "na hora" pelo portal (checkout).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->decimal('taxa_matricula_valor', 10, 2)->nullable()->after('ia_ativa');
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn('taxa_matricula_valor');
        });
    }
};
