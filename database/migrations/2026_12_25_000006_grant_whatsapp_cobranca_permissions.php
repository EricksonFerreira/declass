<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Permissoes da fila de cobrancas WhatsApp: quem gerencia a regua. */
return new class extends Migration
{
    public function up(): void
    {
        $agora = now();
        $mapa = [
            'whatsapp_cobranca.index' => ['regua_cobranca.index', 'financeiro'],
            'whatsapp_cobranca.update' => ['regua_cobranca.index', 'financeiro'],
        ];

        foreach ($mapa as $nova => [$base, $grupo]) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $nova, 'guard_name' => 'web'],
                ['grupo' => $grupo, 'created_at' => $agora, 'updated_at' => $agora]
            );

            $baseId = DB::table('permissions')->where('name', $base)->value('id');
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
    }
};
