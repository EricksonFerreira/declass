<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Replica o acesso de boletim.index para as rotas do educacenso,
        // em todos os tenants (roles sao por empresa).
        $base = DB::table('role_has_permissions as rhp')
            ->join('permissions as p', 'p.id', '=', 'rhp.permission_id')
            ->where('p.name', 'boletim.index')
            ->select('rhp.role_id')
            ->get();

        foreach (['educacenso.index', 'educacenso.exportar'] as $permissao) {
            $permId = DB::table('permissions')->where('name', $permissao)->value('id');
            if (! $permId) {
                $permId = DB::table('permissions')->insertGetId([
                    'name' => $permissao,
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            foreach ($base as $row) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permId,
                    'role_id' => $row->role_id,
                ]);
            }
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', ['educacenso.index', 'educacenso.exportar'])->delete();
    }
};
