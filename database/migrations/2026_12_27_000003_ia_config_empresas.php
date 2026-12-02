<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuracao de IA da empresa: endpoint OpenAI-compatible
 * (OpenAI, Anthropic via proxy, Ollama, OpenRouter...) com modelo
 * e chave — usada por recursos assistentes como o parecer descritivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->string('ia_endpoint', 200)->nullable()->after('rematricula_ano_letivo_id');
            $table->text('ia_api_key')->nullable()->after('ia_endpoint');
            $table->string('ia_modelo', 100)->nullable()->after('ia_api_key');
            $table->boolean('ia_ativa')->default(false)->after('ia_modelo');
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn(['ia_endpoint', 'ia_api_key', 'ia_modelo', 'ia_ativa']);
        });
    }
};
