<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissoes de filtro das solicitacoes de bolsa com backfill
 * para quem ja tinha o index do modulo.
 */
return new class extends Migration
{
    public function up(): void
    {
        $agora = now();

        foreach (['bolsa_solicitacao.filtro', 'bolsa_solicitacao.removerFiltro'] as $nova) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $nova, 'guard_name' => 'web'],
                ['grupo' => 'financeiro', 'created_at' => $agora, 'updated_at' => $agora]
            );
        }

        $permIds = DB::table('permissions')->where('name', 'like', 'bolsa_solicitacao.%')->pluck('id', 'name');
        $indexId = $permIds['bolsa_solicitacao.index'] ?? null;
        if ($indexId) {
            $rolesComIndex = DB::table('role_has_permissions')->where('permission_id', $indexId)->pluck('role_id');
            foreach (['bolsa_solicitacao.filtro', 'bolsa_solicitacao.removerFiltro'] as $nova) {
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

        $cacheKey = config('permission.cache.key');
        if (is_string($cacheKey) && $cacheKey !== '') {
            \Illuminate\Support\Facades\Cache::forget($cacheKey);
        }
    }

    public function down(): void
    {
        // Sem rollback destrutivo — permissoes concedidas nao se desfazem.
    }
};
