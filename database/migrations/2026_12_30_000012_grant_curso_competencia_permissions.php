<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissoes novas dos modulos curso EAD e competencias (create/filtro/
 * removerFiltro) com backfill para quem ja tinha o index de cada modulo.
 */
return new class extends Migration
{
    public function up(): void
    {
        $agora = now();

        foreach (['curso', 'competencia'] as $modulo) {
            foreach (["{$modulo}.create", "{$modulo}.filtro", "{$modulo}.removerFiltro"] as $nova) {
                DB::table('permissions')->updateOrInsert(
                    ['name' => $nova, 'guard_name' => 'web'],
                    ['grupo' => 'academico', 'created_at' => $agora, 'updated_at' => $agora]
                );
            }

            $permIds = DB::table('permissions')->where('name', 'like', "{$modulo}.%")->pluck('id', 'name');
            $indexId = $permIds["{$modulo}.index"] ?? null;
            if (! $indexId) {
                continue;
            }

            $rolesComIndex = DB::table('role_has_permissions')->where('permission_id', $indexId)->pluck('role_id');
            foreach (["{$modulo}.create", "{$modulo}.filtro", "{$modulo}.removerFiltro"] as $nova) {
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
