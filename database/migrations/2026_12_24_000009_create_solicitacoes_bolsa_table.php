<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pedidos de desconto/bolsa feitos pelo responsavel no portal:
 * a secretaria analisa, aprova (aplicando o desconto na matricula
 * ativa) ou nega com justificativa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitacoes_bolsa', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('aluno_id')->index();
            $table->unsignedBigInteger('responsavel_id')->nullable()->index();
            $table->string('tipo', 20)->default('percentual');
            $table->decimal('valor_pedido', 8, 2)->nullable();
            $table->text('motivo');
            $table->string('status', 20)->default('pendente')->index();
            $table->text('resposta')->nullable();
            $table->decimal('percentual_aplicado', 5, 2)->nullable();
            $table->decimal('valor_aplicado', 8, 2)->nullable();
            $table->unsignedBigInteger('respondida_por')->nullable();
            $table->timestamp('respondida_em')->nullable();
            $table->timestamp('datainc')->nullable();
            $table->unsignedBigInteger('usuinc')->nullable();
            $table->timestamp('datatu')->nullable();
            $table->unsignedBigInteger('usuatu')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitacoes_bolsa');
    }
};
