<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Controle de cheques recebidos pela escola: custodia, deposito,
 * liquidacao e devolucao — com vinculo opcional a conta a receber
 * que o cheque esta pagando.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cheques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('escola_id')->nullable()->constrained('escolas')->nullOnDelete();
            $table->foreignId('conta_receber_id')->nullable()->constrained('contas_receber')->nullOnDelete();
            $table->string('pagador', 150);
            $table->string('banco', 60)->nullable();
            $table->string('agencia', 20)->nullable();
            $table->string('conta', 30)->nullable();
            $table->string('numero_cheque', 30)->nullable();
            $table->decimal('valor', 12, 2);
            $table->date('data_emissao')->nullable();
            $table->date('data_vencimento');
            $table->string('status', 20)->default('em_custodia');
            $table->date('data_deposito')->nullable();
            $table->date('data_liquidacao')->nullable();
            $table->date('data_devolucao')->nullable();
            $table->text('observacoes')->nullable();
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['empresa_id', 'status']);
            $table->index(['empresa_id', 'data_vencimento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cheques');
    }
};
