<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tokens da API publica do tenant: acesso programatico read-only
 * aos dados da escola (boletins, alunos, turmas, matriculas,
 * mensalidades) via Authorization Bearer. O token em si nunca e
 * persistido — so o hash SHA-256.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nome', 80);
            $table->string('token_hash', 64)->unique();
            $table->string('prefixo', 12);
            $table->boolean('ativo')->default(true)->index();
            $table->timestamp('ultimo_uso_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
    }
};
