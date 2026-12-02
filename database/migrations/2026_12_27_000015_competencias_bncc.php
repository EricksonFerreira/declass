<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B14 — Avaliacao por competencias/habilidades (BNCC): catalogo
 * por empresa vinculado a disciplina/etapa e avaliacao do aluno
 * por periodo com nivel de desenvolvimento — base do relatorio
 * descritivo individual.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('disciplina_id')->nullable()->constrained('disciplinas')->nullOnDelete();
            $table->foreignId('etapa_id')->nullable()->constrained('etapas')->nullOnDelete();
            $table->string('codigo', 20)->nullable();
            $table->string('descricao', 400);
            $table->boolean('ativo')->default(true);
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['empresa_id', 'disciplina_id']);
        });

        Schema::create('competencia_avaliacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('competencia_id')->constrained('competencias')->cascadeOnDelete();
            $table->foreignId('matricula_id')->constrained('matriculas')->cascadeOnDelete();
            $table->foreignId('periodo_letivo_id')->nullable()->constrained('periodos_letivos')->nullOnDelete();
            $table->string('nivel', 30);
            $table->text('observacao')->nullable();
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();

            $table->unique(['competencia_id', 'matricula_id', 'periodo_letivo_id'], 'comp_aval_unico');
            $table->index(['empresa_id', 'matricula_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competencia_avaliacoes');
        Schema::dropIfExists('competencias');
    }
};
