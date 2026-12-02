<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Renegociacao de dividas: agrupa mensalidades em aberto do aluno
 * (canceladas como origem) em um novo parcelamento (novas mensalidades),
 * com desconto/acrescimo e numero de parcelas flexivel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('renegociacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('matricula_id')->constrained('matriculas')->cascadeOnDelete();
            $table->decimal('valor_original', 10, 2);
            $table->decimal('desconto', 10, 2)->default(0);
            $table->decimal('acrescimo', 10, 2)->default(0);
            $table->decimal('valor_total', 10, 2);
            $table->unsignedSmallInteger('parcelas');
            $table->date('primeiro_vencimento');
            $table->text('observacao')->nullable();
            $table->string('status', 20)->default('ativa');
            $table->unsignedBigInteger('usuinc')->nullable();
            $table->timestamp('datainc')->nullable();
            $table->unsignedBigInteger('usuatu')->nullable();
            $table->timestamp('datatu')->nullable();
            $table->timestamps();

            $table->index(['empresa_id', 'status']);
        });

        Schema::create('renegociacao_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('renegociacao_id')->constrained('renegociacoes')->cascadeOnDelete();
            $table->foreignId('mensalidade_id')->constrained('mensalidades')->cascadeOnDelete();
            $table->string('tipo', 10);
            $table->decimal('valor', 10, 2);
            $table->timestamps();

            $table->unique(['renegociacao_id', 'mensalidade_id', 'tipo'], 'renegociacao_item_unico');
        });

        $this->grantPermissoes();
    }

    public function down(): void
    {
        Schema::dropIfExists('renegociacao_itens');
        Schema::dropIfExists('renegociacoes');
    }

    private function grantPermissoes(): void
    {
        $agora = now();
        $novas = [
            'renegociacao.index', 'renegociacao.create', 'renegociacao.store',
            'renegociacao.cancelar',
        ];

        foreach ($novas as $nome) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $nome, 'guard_name' => 'web'],
                ['grupo' => 'renegociacao', 'created_at' => $agora, 'updated_at' => $agora]
            );
        }

        $permissaoBase = DB::table('permissions')->where('name', 'mensalidade.cobranca')->value('id');
        if ($permissaoBase) {
            $roleIds = DB::table('role_has_permissions')->where('permission_id', $permissaoBase)->pluck('role_id');
            $novasIds = DB::table('permissions')->whereIn('name', $novas)->pluck('id');

            foreach ($roleIds as $roleId) {
                foreach ($novasIds as $permId) {
                    DB::table('role_has_permissions')->updateOrInsert(
                        ['permission_id' => $permId, 'role_id' => $roleId],
                        []
                    );
                }
            }
        }

        $cacheKey = config('permission.cache.key');
        if (is_string($cacheKey) && $cacheKey !== '') {
            cache()->forget($cacheKey);
        }
    }
};
