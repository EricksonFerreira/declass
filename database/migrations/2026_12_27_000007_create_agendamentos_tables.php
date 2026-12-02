<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agendamento de atendimento pela coordenacao/secretaria: a equipe
 * abre horarios (slots) e a familia reserva pelo portal — acolhimento,
 * reuniao pedagogica, entrega de documentos etc.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agendamento_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('escola_id')->nullable()->constrained('escolas')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('data');
            $table->time('hora_inicio');
            $table->unsignedSmallInteger('duracao_min')->default(30);
            $table->unsignedSmallInteger('vagas')->default(1);
            $table->boolean('ativo')->default(true);
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['empresa_id', 'data', 'ativo']);
        });

        Schema::create('agendamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('slot_id')->constrained('agendamento_slots')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('aluno_id')->nullable()->constrained('alunos')->nullOnDelete();
            $table->string('assunto', 150);
            $table->string('status', 20)->default('agendado');
            $table->text('observacoes')->nullable();
            $table->integer('usuinc')->nullable();
            $table->dateTime('datainc')->nullable();
            $table->integer('usuatu')->nullable();
            $table->dateTime('datatu')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['empresa_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agendamentos');
        Schema::dropIfExists('agendamento_slots');
    }
};
