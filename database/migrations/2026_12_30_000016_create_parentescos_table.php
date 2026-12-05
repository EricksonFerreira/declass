<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parentescos', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 60);
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        $agora = now();
        $nomes = [
            'Mãe', 'Pai', 'Madrasta', 'Padrasto', 'Avó', 'Avô',
            'Tio(a)', 'Irmão(ã)', 'Primo(a)', 'Padrinho', 'Madrinha',
            'Responsável legal', 'Tutor(a)', 'Outro',
        ];

        foreach ($nomes as $i => $nome) {
            DB::table('parentescos')->insert([
                'nome' => $nome,
                'ordem' => $i + 1,
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('parentescos');
    }
};
