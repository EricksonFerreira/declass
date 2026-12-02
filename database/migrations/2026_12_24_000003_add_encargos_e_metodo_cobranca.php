<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->decimal('cobranca_multa_percentual', 5, 2)->nullable()->after('gateway_webhook_token');
            $table->decimal('cobranca_juros_mes_percentual', 5, 2)->nullable()->after('cobranca_multa_percentual');
        });

        Schema::table('mensalidades', function (Blueprint $table) {
            $table->string('metodo_cobranca', 20)->nullable()->after('gateway');
            $table->text('pix_qr_base64')->nullable()->after('pix_copia_cola');
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn(['cobranca_multa_percentual', 'cobranca_juros_mes_percentual']);
        });

        Schema::table('mensalidades', function (Blueprint $table) {
            $table->dropColumn(['metodo_cobranca', 'pix_qr_base64']);
        });
    }
};
