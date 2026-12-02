<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contratos de matricula com assinatura eletronica simples (MP 2.200-2/2001):
 * a secretaria gera o contrato, o responsavel assina no portal confirmando
 * nome + CPF; o sistema registra IP, user-agent, momento e um hash de
 * verificacao do conteudo assinado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contratos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('matricula_id')->index();
            $table->unsignedBigInteger('aluno_id')->index();
            $table->longText('conteudo');
            $table->string('status', 20)->default('pendente')->index();
            $table->unsignedBigInteger('gerado_por')->nullable();
            $table->unsignedBigInteger('assinante_user_id')->nullable();
            $table->string('assinante_nome')->nullable();
            $table->string('assinante_cpf', 14)->nullable();
            $table->string('assinante_ip', 45)->nullable();
            $table->string('assinante_user_agent')->nullable();
            $table->timestamp('assinado_em')->nullable();
            $table->string('hash_verificacao', 64)->nullable()->index();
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
        Schema::dropIfExists('contratos');
    }
};
