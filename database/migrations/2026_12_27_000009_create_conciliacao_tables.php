<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Conciliacao bancaria: importacao de extrato (OFX ou CSV) com
 * lancamentos que o sistema tenta casar com contas a receber
 * pendentes por valor e proximidade de data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conciliacao_importacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('arquivo_nome', 200);
            $table->string('formato', 10);
            $table->unsignedInteger('total_lancamentos')->default(0);
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();

            $table->index(['empresa_id']);
        });

        Schema::create('conciliacao_lancamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('importacao_id')->constrained('conciliacao_importacoes')->cascadeOnDelete();
            $table->date('data');
            $table->string('descricao', 250)->nullable();
            $table->decimal('valor', 12, 2);
            $table->string('tipo', 10);
            $table->string('hash_lancamento', 64);
            $table->foreignId('conta_receber_id')->nullable()->constrained('contas_receber')->nullOnDelete();
            $table->foreignId('conta_sugerida_id')->nullable()->constrained('contas_receber')->nullOnDelete();
            $table->string('status', 20)->default('pendente');
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();

            $table->unique(['empresa_id', 'hash_lancamento']);
            $table->index(['empresa_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conciliacao_lancamentos');
        Schema::dropIfExists('conciliacao_importacoes');
    }
};
