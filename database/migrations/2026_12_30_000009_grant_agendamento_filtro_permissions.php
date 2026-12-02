<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Permissoes de filtro do agendamento: copia de quem ja tem agendamento.index. */
return new class extends Migration
{
    public function up(): void
    {
        $agora = now();
        $baseId = DB::table('permissions')->where('name', 'agendamento.index')->value('id');

        foreach (['agendamento.filtro', 'agendamento.removerFiltro'] as $nova) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $nova, 'guard_name' => 'web'],
                ['grupo' => 'secretaria', 'created_at' => $agora, 'updated_at' => $agora]
            );

            $novaId = DB::table('permissions')->where('name', $nova)->value('id');

            if ($baseId && $novaId) {
                foreach (DB::table('role_has_permissions')->where('permission_id', $baseId)->pluck('role_id') as $roleId) {
                    DB::table('role_has_permissions')->updateOrInsert(
                        ['permission_id' => $novaId, 'role_id' => $roleId],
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
