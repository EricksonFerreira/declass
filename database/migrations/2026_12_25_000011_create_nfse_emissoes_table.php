<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fila de emissao de NFS-e: cada mensalidade/conta recebida pode
 * gerar uma emissao de nota de servico. O envio em si passa por um
 * adapter configuravel (manual ou agregador de API — cada prefeitura
 * tem webservice proprio, entao a integracao direta e inviavel sem
 * intermediador como Focus NFe, eNotas, NFE.io etc.).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfse_emissoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('mensalidade_id')->nullable()->index();
            $table->unsignedBigInteger('matricula_id')->nullable();
            $table->string('status', 20)->default('pendente')->index(); // pendente, processando, emitida, cancelada, erro
            $table->decimal('valor', 10, 2);
            $table->string('descricao', 300);
            $table->string('tomador_nome', 150)->nullable();
            $table->string('tomador_documento', 20)->nullable();
            $table->string('tomador_email', 150)->nullable();
            $table->string('competencia', 7)->nullable();
            $table->string('numero_nfse', 30)->nullable();
            $table->string('codigo_verificacao', 60)->nullable();
            $table->string('link_pdf', 500)->nullable();
            $table->string('referencia_externa', 80)->nullable();
            $table->text('erro_mensagem')->nullable();
            $table->timestamp('emitida_em')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::table('empresas', function (Blueprint $table) {
            if (! Schema::hasColumn('empresas', 'nfse_provedor')) {
                $table->string('nfse_provedor', 20)->default('nenhum')->after('gateway_pagamento'); // nenhum, manual, agregador
            }
            if (! Schema::hasColumn('empresas', 'nfse_api_url')) {
                $table->string('nfse_api_url', 200)->nullable()->after('nfse_provedor');
            }
            if (! Schema::hasColumn('empresas', 'nfse_api_token')) {
                $table->string('nfse_api_token', 200)->nullable()->after('nfse_api_url');
            }
            if (! Schema::hasColumn('empresas', 'nfse_inscricao_municipal')) {
                $table->string('nfse_inscricao_municipal', 30)->nullable()->after('nfse_api_token');
            }
            if (! Schema::hasColumn('empresas', 'nfse_codigo_servico')) {
                $table->string('nfse_codigo_servico', 20)->nullable()->after('nfse_inscricao_municipal');
            }
            if (! Schema::hasColumn('empresas', 'nfse_emitir_automatico')) {
                $table->boolean('nfse_emitir_automatico')->default(false)->after('nfse_codigo_servico');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nfse_emissoes');

        Schema::table('empresas', function (Blueprint $table) {
            foreach (['nfse_provedor', 'nfse_api_url', 'nfse_api_token', 'nfse_inscricao_municipal', 'nfse_codigo_servico', 'nfse_emitir_automatico'] as $coluna) {
                if (Schema::hasColumn('empresas', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
