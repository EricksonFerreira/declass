<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissoes de exportacao dos relatorios gerenciais (Excel/PDF):
 * concede a quem ja acessa a tela de cada relatorio.
 */
return new class extends Migration
{
    public function up(): void
    {
        $agora = now();
        $novas = [];
        foreach (['relatorio_inadimplencia', 'relatorio_frequencia', 'relatorio_aproveitamento', 'relatorio_transporte'] as $grupo) {
            foreach (['export_excel', 'export_pdf'] as $acao) {
                $novas["{$grupo}.{$acao}"] = ["{$grupo}.index", $grupo];
            }
        }

        foreach ($novas as $nova => [$base, $grupo]) {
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
        // Nao remove — permissao concedida pode ter sido ajustada a mao.
    }
};
