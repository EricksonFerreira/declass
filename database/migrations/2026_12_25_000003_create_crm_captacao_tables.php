<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CRM de captacao de alunos: funil com etapas configuraveis,
 * leads (interessados) e timeline de interacoes/follow-up.
 * Etapas tem tipo: aberta (em andamento), ganho ou perdido.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_funil_etapas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('nome', 60);
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->string('cor', 7)->default('#3b82f6');
            $table->string('tipo', 10)->default('aberta');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_leads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('escola_id')->nullable()->index();
            $table->unsignedBigInteger('etapa_id')->index();
            $table->string('nome_responsavel');
            $table->string('email')->nullable();
            $table->string('telefone', 30)->nullable();
            $table->string('nome_aluno')->nullable();
            $table->string('serie_pretendida', 80)->nullable();
            $table->unsignedBigInteger('ano_letivo_id')->nullable();
            $table->string('origem', 40)->default('outros');
            $table->text('observacoes')->nullable();
            $table->unsignedBigInteger('responsavel_user_id')->nullable()->index();
            $table->unsignedBigInteger('matricula_id')->nullable();
            $table->string('perdido_motivo')->nullable();
            $table->timestamp('fechado_em')->nullable();
            $table->timestamp('datainc')->nullable();
            $table->unsignedBigInteger('usuinc')->nullable();
            $table->timestamp('datatu')->nullable();
            $table->unsignedBigInteger('usuatu')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('crm_lead_interacoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('lead_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tipo', 20)->default('nota');
            $table->text('descricao');
            $table->timestamp('proxima_acao_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_lead_interacoes');
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('crm_funil_etapas');
    }
};
