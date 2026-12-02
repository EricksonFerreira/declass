<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissoes de filtro da conciliacao + backfill do modulo para quem
 * ja tinha acesso ao financeiro (mensalidade.index) e nunca recebeu
 * conciliacao.* por causa da regra de nao re-sincronizar perfis.
 */
return new class extends Migration
{
    public function up(): void
    {
        $agora = now();

        foreach (['conciliacao.filtro', 'conciliacao.removerFiltro'] as $nova) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $nova, 'guard_name' => 'web'],
                ['grupo' => 'financeiro', 'created_at' => $agora, 'updated_at' => $agora]
            );
        }

        $permIds = DB::table('permissions')->where('name', 'like', 'conciliacao.%')->pluck('id', 'name');

        // 1. filtro/removerFiltro para quem ja tem conciliacao.index
        $indexId = $permIds['conciliacao.index'] ?? null;
        if ($indexId) {
            $rolesComIndex = DB::table('role_has_permissions')->where('permission_id', $indexId)->pluck('role_id');
            foreach (['conciliacao.filtro', 'conciliacao.removerFiltro'] as $nova) {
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
        //    (matriz padrao do seeder da conciliacao.* aos perfis financeiros)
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
