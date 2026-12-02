<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Confirmacao de leitura de comunicados: uma linha por usuario
 * que confirmou o aviso, com data/hora — a escola ve quem leu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aviso_leituras', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('aviso_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->timestamp('lido_em');
            $table->timestamps();
            $table->unique(['aviso_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aviso_leituras');
    }
};
