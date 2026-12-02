<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->string('whatsapp_provedor', 20)->default('manual')->after('nfse_emitir_automatico');
            $table->string('evolution_api_url', 200)->nullable()->after('whatsapp_provedor');
            $table->string('evolution_api_key', 200)->nullable()->after('evolution_api_url');
            $table->string('evolution_instancia', 100)->nullable()->after('evolution_api_key');
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_provedor', 'evolution_api_url', 'evolution_api_key', 'evolution_instancia']);
        });
    }
};
