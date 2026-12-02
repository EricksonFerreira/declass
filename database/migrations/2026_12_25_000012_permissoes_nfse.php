<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissoes do painel NFS-e para perfis administrativo/financeiro
 * de cada tenant — roles sao por empresa, concessao por tenant.
 */
return new class extends Migration
{
    private const PERMISSOES = [
        'nfse.index',
        'nfse.store',
    ];

    public function up(): void
    {
        $agora = now();

        foreach (self::PERMISSOES as $nome) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $nome,
                'guard_name' => 'web',
                'grupo' => 'Financeiro',
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);
        }

        $permissoes = DB::table('permissions')->whereIn('name', self::PERMISSOES)->pluck('id', 'name');

        foreach (DB::table('empresas')->pluck('id') as $empresaId) {
            $roles = DB::table('roles')
                ->where('empresa_id', $empresaId)
                ->whereIn('name', ['Administrador', 'Secretaria'])
                ->get();

            foreach ($roles as $role) {
                foreach ($permissoes as $permissaoId) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $permissaoId,
                        'role_id' => $role->id,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', self::PERMISSOES)->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
