<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Canal WhatsApp da regua de cobranca: como o envio automatico exige
 * a API oficial (credenciais Meta pagas pela escola), as mensagens
 * entram numa fila — a secretaria dispara pelo wa.me com um clique
 * e o sistema marca como enviada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reguas_cobranca', function (Blueprint $table) {
            $table->boolean('canal_whatsapp')->default(false)->after('canal_email');
        });

        Schema::create('whatsapp_mensagens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('mensalidade_id')->nullable()->index();
            $table->unsignedBigInteger('regua_cobranca_id')->nullable();
            $table->string('origem', 30)->default('regua');
            $table->string('destinatario_nome');
            $table->string('telefone', 30);
            $table->text('mensagem');
            $table->string('status', 20)->default('pendente')->index();
            $table->timestamp('enviado_em')->nullable();
            $table->unsignedBigInteger('enviado_por')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_mensagens');
        Schema::table('reguas_cobranca', function (Blueprint $table) {
            $table->dropColumn('canal_whatsapp');
        });
    }
};
