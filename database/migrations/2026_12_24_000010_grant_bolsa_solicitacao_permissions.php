<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissoes do workflow de bolsas: analise admin para quem ja
 * gerencia mensalidades; portal coberto pelo wildcard portal.*
 * nos perfis novos e pela copia de portal.financeiro nos existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $agora = now();
        $mapa = [
            'bolsa_solicitacao.index' => ['mensalidade.index', 'bolsa_solicitacao'],
            'bolsa_solicitacao.update' => ['mensalidade.edit', 'bolsa_solicitacao'],
            'portal.bolsas' => ['portal.financeiro', 'portal'],
            'portal.bolsas.store' => ['portal.financeiro', 'portal'],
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
