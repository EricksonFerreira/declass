<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Regua de cobranca configuravel por empresa: regras de lembrete
 * (dias antes/depois do vencimento) com canais in-app e e-mail,
 * e log de envios por mensalidade (um envio unico por regra).
 *
 * Tambem concede as permissoes regua_cobranca.* as roles que ja
 * geram cobrancas (mensalidade.cobranca) e semeia regras padrao
 * nas empresas existentes — replicando o comportamento anterior
 * (lembrete 3 dias antes + ao vencer), agora tambem por e-mail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reguas_cobranca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            // Negativo = dias antes do vencimento; 0 = no dia; positivo = dias apos.
            $table->smallInteger('dias');
            $table->boolean('canal_app')->default(true);
            $table->boolean('canal_email')->default(true);
            $table->boolean('ativo')->default(true);
            $table->unsignedBigInteger('usuinc')->nullable();
            $table->timestamp('datainc')->nullable();
            $table->unsignedBigInteger('usuatu')->nullable();
            $table->timestamp('datatu')->nullable();
            $table->timestamps();

            $table->index(['empresa_id', 'ativo']);
        });

        Schema::create('regua_cobranca_envios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('regua_cobranca_id')->constrained('reguas_cobranca')->cascadeOnDelete();
            $table->foreignId('mensalidade_id')->constrained('mensalidades')->cascadeOnDelete();
            $table->string('canais', 20)->default('app');
            $table->timestamp('enviado_em');
            $table->timestamps();

            $table->unique(['regua_cobranca_id', 'mensalidade_id'], 'regua_envio_unico');
        });

        $this->grantPermissoes();
        $this->semearRegrasPadrao();
    }

    public function down(): void
    {
        Schema::dropIfExists('regua_cobranca_envios');
        Schema::dropIfExists('reguas_cobranca');
    }

    private function grantPermissoes(): void
    {
        $agora = now();
        $novas = [
            'regua_cobranca.index', 'regua_cobranca.store',
            'regua_cobranca.update', 'regua_cobranca.destroy',
        ];

        foreach ($novas as $nome) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $nome, 'guard_name' => 'web'],
                ['grupo' => 'regua_cobranca', 'created_at' => $agora, 'updated_at' => $agora]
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

    private function semearRegrasPadrao(): void
    {
        $agora = now();

        foreach (DB::table('empresas')->pluck('id') as $empresaId) {
            foreach ([-3, 1, 7] as $dias) {
                DB::table('reguas_cobranca')->insert([
                    'empresa_id' => $empresaId,
                    'dias' => $dias,
                    'canal_app' => true,
                    'canal_email' => true,
                    'ativo' => true,
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ]);
            }
        }
    }
};
