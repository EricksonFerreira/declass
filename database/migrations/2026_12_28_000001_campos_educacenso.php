<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('escolas', function (Blueprint $table) {
            $table->string('codigo_inep', 8)->nullable()->after('cnpj');
            $table->string('dependencia_administrativa', 20)->nullable()->after('codigo_inep'); // federal/estadual/municipal/privada
            $table->string('categoria_escola_privada', 30)->nullable()->after('dependencia_administrativa'); // particular_com/sem_fins
        });

        Schema::table('pessoas', function (Blueprint $table) {
            $table->string('codigo_inep', 12)->nullable()->after('nome_social');
            $table->string('nacionalidade', 30)->nullable()->after('codigo_inep');
            $table->string('municipio_nascimento', 100)->nullable()->after('nacionalidade');
            $table->string('uf_nascimento', 2)->nullable()->after('municipio_nascimento');
            $table->string('nome_mae', 150)->nullable()->after('uf_nascimento');
            $table->string('raca_cor', 20)->nullable()->after('nome_mae'); // branca/preta/parda/amarela/indigena/nao_declarada
        });

        Schema::table('turmas', function (Blueprint $table) {
            $table->string('tipo_atendimento', 30)->nullable()->after('turno'); // escolarizacao/aee/atividade_complementar
        });
    }

    public function down(): void
    {
        Schema::table('escolas', function (Blueprint $table) {
            $table->dropColumn(['codigo_inep', 'dependencia_administrativa', 'categoria_escola_privada']);
        });
        Schema::table('pessoas', function (Blueprint $table) {
            $table->dropColumn(['codigo_inep', 'nacionalidade', 'municipio_nascimento', 'uf_nascimento', 'nome_mae', 'raca_cor']);
        });
        Schema::table('turmas', function (Blueprint $table) {
            $table->dropColumn(['tipo_atendimento']);
        });
    }
};
