<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Item 12 — EAD/AVA: cursos com aulas em video (embed), atribuicao
 * por turma e progresso do aluno aula a aula.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('nome', 150);
            $table->text('descricao')->nullable();
            $table->boolean('ativo')->default(true);
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['empresa_id', 'ativo']);
        });

        Schema::create('curso_aulas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->string('titulo', 150);
            $table->text('descricao')->nullable();
            $table->string('video_url', 300)->nullable();
            $table->unsignedSmallInteger('ordem')->default(1);
            $table->unsignedSmallInteger('duracao_min')->nullable();
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['curso_id', 'ordem']);
        });

        Schema::create('curso_turma', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->foreignId('turma_id')->constrained('turmas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['curso_id', 'turma_id']);
        });

        Schema::create('curso_progresso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('curso_aula_id')->constrained('curso_aulas')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->dateTime('concluida_em');
            $table->timestamps();

            $table->unique(['curso_aula_id', 'aluno_id'], 'curso_progresso_unico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curso_progresso');
        Schema::dropIfExists('curso_turma');
        Schema::dropIfExists('curso_aulas');
        Schema::dropIfExists('cursos');
    }
};
