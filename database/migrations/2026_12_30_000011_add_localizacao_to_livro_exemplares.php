<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Localizacao fisica por exemplar: copias do mesmo titulo podem
 * ficar em lugares diferentes (biblioteca, sala de leitura,
 * cantinho de sala). Backfill herda a localizacao do titulo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('livro_exemplares', function (Blueprint $table) {
            $table->string('localizacao', 60)->nullable()->after('conservacao');
        });

        // Subquery correlacionada — portavel entre MySQL e sqlite.
        DB::statement('
            UPDATE livro_exemplares
            SET localizacao = (SELECT localizacao FROM livros WHERE livros.id = livro_exemplares.livro_id)
            WHERE localizacao IS NULL
        ');
    }

    public function down(): void
    {
        Schema::table('livro_exemplares', function (Blueprint $table) {
            $table->dropColumn('localizacao');
        });
    }
};
