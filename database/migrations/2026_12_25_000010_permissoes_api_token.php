<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissoes da API publica (gestao de tokens) para os perfis
 * administrativos de cada tenant — roles sao por empresa, entao
 * cada concessao e feita por tenant existente.
 */
return new class extends Migration
{
    private const PERMISSOES = [
        'api_token.index',
        'api_token.store',
        'api_token.destroy',
    ];

    public function up(): void
    {
        $agora = now();

        foreach (self::PERMISSOES as $nome) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $nome,
                'guard_name' => 'web',
                'grupo' => 'Configurações',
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
                foreach ($permissoes as $nome => $permissaoId) {
                    if ($role->name === 'Secretaria' && $nome !== 'api_token.index') {
                        continue;
                    }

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
