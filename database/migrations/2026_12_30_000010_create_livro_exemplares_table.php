<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Exemplares fisicos dos livros (boas praticas de biblioteca —
 * Biblivre/Pergamum): cada copia fisica tem numero de tombo unico
 * por empresa, situacao propria, origem e estado de conservacao.
 * O emprestimo passa a apontar para o exemplar. Backfill: gera as
 * copias dos livros existentes conforme o contador legado e liga
 * os emprestimos ativos a exemplares reais.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('livro_exemplares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('livro_id')->constrained('livros')->cascadeOnDelete();
            $table->string('tombo', 30);
            $table->string('situacao', 15)->default('disponivel');
            $table->string('origem', 15)->default('compra');
            $table->string('conservacao', 10)->default('bom');
            $table->date('data_aquisicao')->nullable();
            $table->text('observacoes')->nullable();
            $table->text('motivo_baixa')->nullable();
            $table->unsignedBigInteger('usuinc')->nullable();
            $table->timestamp('datainc')->nullable();
            $table->unsignedBigInteger('usuatu')->nullable();
            $table->timestamp('datatu')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['empresa_id', 'tombo']);
            $table->index(['empresa_id', 'livro_id', 'situacao']);
        });

        Schema::table('emprestimos_livros', function (Blueprint $table) {
            $table->foreignId('exemplar_id')->nullable()->after('livro_id')
                ->constrained('livro_exemplares')->nullOnDelete();
            $table->index(['empresa_id', 'exemplar_id', 'status'], 'emprestimos_exemplar_status_idx');
        });

        // Backfill: uma copia fisica por unidade do contador legado,
        // com tombo sequencial de 6 digitos por empresa.
        $livros = DB::table('livros')->orderBy('empresa_id')->orderBy('id')->get();
        $sequenciaPorEmpresa = [];
        $exemplarPorLivro = [];
        $agora = now();

        foreach ($livros as $livro) {
            $empresaId = $livro->empresa_id;
            $sequenciaPorEmpresa[$empresaId] = $sequenciaPorEmpresa[$empresaId] ?? 0;
            $quantidade = max(1, (int) $livro->exemplares);

            for ($i = 0; $i < $quantidade; $i++) {
                $sequenciaPorEmpresa[$empresaId]++;
                $exemplarId = DB::table('livro_exemplares')->insertGetId([
                    'empresa_id' => $empresaId,
                    'livro_id' => $livro->id,
                    'tombo' => str_pad((string) $sequenciaPorEmpresa[$empresaId], 6, '0', STR_PAD_LEFT),
                    'situacao' => 'disponivel',
                    'origem' => 'compra',
                    'conservacao' => 'bom',
                    'data_aquisicao' => $livro->created_at,
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ]);
                $exemplarPorLivro[$livro->id][] = $exemplarId;
            }
        }

        // Liga os emprestimos ATIVOS a exemplares reais do mesmo
        // livro (cria copias extras se o legado emprestou alem do
        // contador) e marca esses exemplares como emprestados.
        // Devolvidos ficam sem exemplar — o passado legado nao
        // sabe qual copia fisica circulou.
        $ativos = DB::table('emprestimos_livros')->where('status', 'ativo')->orderBy('livro_id')->orderBy('id')->get();
        foreach ($ativos as $emprestimo) {
            $copias = $exemplarPorLivro[$emprestimo->livro_id] ?? [];
            $livroId = $emprestimo->livro_id;

            $exemplarLivre = null;
            foreach ($copias as $copiaId) {
                $ocupada = DB::table('emprestimos_livros')
                    ->where('exemplar_id', $copiaId)->where('status', 'ativo')->exists();
                if (! $ocupada && DB::table('livro_exemplares')->where('id', $copiaId)->value('situacao') === 'disponivel') {
                    $exemplarLivre = $copiaId;
                    break;
                }
            }

            if (! $exemplarLivre) {
                $empresaId = DB::table('livros')->where('id', $livroId)->value('empresa_id');
                $sequenciaPorEmpresa[$empresaId] = ($sequenciaPorEmpresa[$empresaId] ?? 0) + 1;
                $exemplarLivre = DB::table('livro_exemplares')->insertGetId([
                    'empresa_id' => $empresaId,
                    'livro_id' => $livroId,
                    'tombo' => str_pad((string) $sequenciaPorEmpresa[$empresaId], 6, '0', STR_PAD_LEFT),
                    'situacao' => 'disponivel',
                    'origem' => 'compra',
                    'conservacao' => 'bom',
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ]);
                $exemplarPorLivro[$livroId][] = $exemplarLivre;
            }

            DB::table('emprestimos_livros')->where('id', $emprestimo->id)->update(['exemplar_id' => $exemplarLivre]);
            DB::table('livro_exemplares')->where('id', $exemplarLivre)->update(['situacao' => 'emprestado']);
        }

        // Sincroniza o contador legado com a realidade das copias.
        foreach ($exemplarPorLivro as $livroId => $copias) {
            DB::table('livros')->where('id', $livroId)->update(['exemplares' => count($copias)]);
        }
    }

    public function down(): void
    {
        Schema::table('emprestimos_livros', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exemplar_id');
        });
        Schema::dropIfExists('livro_exemplares');
    }
};
