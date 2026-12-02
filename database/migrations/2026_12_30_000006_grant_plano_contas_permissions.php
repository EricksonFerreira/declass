<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissoes novas do plano de contas (create/edit/filtro/removerFiltro)
 * + backfill do modulo inteiro para quem ja tinha acesso ao financeiro
 * (mensalidade.index) e nunca recebeu plano_contas.* porque a matriz
 * do seeder nao re-sincroniza perfis existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $agora = now();

        foreach (['plano_contas.create', 'plano_contas.edit', 'plano_contas.filtro', 'plano_contas.removerFiltro'] as $nova) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $nova, 'guard_name' => 'web'],
                ['grupo' => 'financeiro', 'created_at' => $agora, 'updated_at' => $agora]
            );
        }

        $permIds = DB::table('permissions')->where('name', 'like', 'plano_contas.%')->pluck('id', 'name');

        // 1. filtro/removerFiltro para quem ja tem plano_contas.index
        $indexId = $permIds['plano_contas.index'] ?? null;
        if ($indexId) {
            $rolesComIndex = DB::table('role_has_permissions')->where('permission_id', $indexId)->pluck('role_id');
            foreach (['plano_contas.filtro', 'plano_contas.removerFiltro'] as $nova) {
                $novaId = $permIds[$nova] ?? null;
                if (! $novaId) {
                    continue;
                }
                foreach ($rolesComIndex as $roleId) {
                    DB::table('role_has_permissions')->updateOrInsert(
                        ['permission_id' => $novaId, 'role_id' => $roleId],
                        []
                    );
                }
            }
        }

        // 2. backfill: roles com mensalidade.index recebem o modulo inteiro
        $mensIndexId = DB::table('permissions')->where('name', 'mensalidade.index')->value('id');
        if ($mensIndexId && $indexId) {
            $rolesFinanceiras = DB::table('role_has_permissions')->where('permission_id', $mensIndexId)->pluck('role_id')->unique();
            foreach ($rolesFinanceiras as $roleId) {
                foreach ($permIds as $permId) {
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

    public function down(): void {}
};
