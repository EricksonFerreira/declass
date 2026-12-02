<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissoes da conciliacao bancaria: concede a quem ja acessa
 * contas a receber.
 */
return new class extends Migration
{
    public function up(): void
    {
        $agora = now();
        $novas = ['conciliacao.index', 'conciliacao.importar', 'conciliacao.conciliar', 'conciliacao.ignorar'];

        foreach ($novas as $nova) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $nova, 'guard_name' => 'web'],
                ['grupo' => 'financeiro', 'created_at' => $agora, 'updated_at' => $agora]
            );

            $baseId = DB::table('permissions')->where('name', 'conta_receber.index')->value('id');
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

    public function down(): void
    {
        // Nao remove — permissao concedida pode ter sido ajustada a mao.
    }
};
