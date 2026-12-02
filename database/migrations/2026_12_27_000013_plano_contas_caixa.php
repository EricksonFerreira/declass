<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B16 — Plano de contas multinivel (arvore por parent_id com codigo
 * hierarquico 1, 1.1, 1.1.1) e controle de caixa (abertura/fechamento
 * com saldo inicial, movimentacoes manuais e conferencia final).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plano_contas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('plano_contas')->nullOnDelete();
            $table->string('codigo', 30);
            $table->string('nome', 120);
            $table->string('tipo', 10);
            $table->boolean('ativo')->default(true);
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['empresa_id', 'codigo']);
            $table->index(['empresa_id', 'tipo']);
        });

        Schema::table('contas_receber', function (Blueprint $table) {
            $table->foreignId('plano_conta_id')->nullable()->after('categoria')->constrained('plano_contas')->nullOnDelete();
        });

        Schema::table('despesas', function (Blueprint $table) {
            $table->foreignId('plano_conta_id')->nullable()->after('id')->constrained('plano_contas')->nullOnDelete();
        });

        Schema::create('caixas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('escola_id')->nullable()->constrained('escolas')->nullOnDelete();
            $table->foreignId('user_abertura_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('data_abertura');
            $table->decimal('saldo_inicial', 12, 2)->default(0);
            $table->foreignId('user_fechamento_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('data_fechamento')->nullable();
            $table->decimal('saldo_final_informado', 12, 2)->nullable();
            $table->string('status', 10)->default('aberto');
            $table->text('observacoes')->nullable();
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();

            $table->index(['empresa_id', 'status']);
        });

        Schema::create('caixa_movimentacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('caixa_id')->constrained('caixas')->cascadeOnDelete();
            $table->string('tipo', 10);
            $table->decimal('valor', 12, 2);
            $table->string('descricao', 200);
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();

            $table->index(['caixa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caixa_movimentacoes');
        Schema::dropIfExists('caixas');
        Schema::table('despesas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plano_conta_id');
        });
        Schema::table('contas_receber', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plano_conta_id');
        });
        Schema::dropIfExists('plano_contas');
    }
};
