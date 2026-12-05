<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Rule::exists com filtro de tenant do contexto.
 *
 * O padrao anterior — Rule::exists(...)->where('empresa_id', $empresaId)
 * — quebrava na visao consolidada do superadmin: com empresaId null o
 * where vira whereNull('empresa_id') e TODO id passa a ser "invalido",
 * pois nenhum registro tem empresa_id nulo. Aqui o filtro so e aplicado
 * quando ha empresa resolvida (tenant ou superadmin com tenant no
 * contexto); na visao consolidada valida apenas a existencia, coerente
 * com os global scopes que tambem nao filtram nada nessa visao.
 */
class TenantRule
{
    public static function exists(string $table, string $column = 'id'): Exists
    {
        $rule = Rule::exists($table, $column);

        $empresaId = app(EmpresaContext::class)->empresaId() ?? auth()->user()?->empresa_id;

        if ($empresaId && SchemaCache::hasColumn($table, 'empresa_id')) {
            $rule->where('empresa_id', $empresaId);
        }

        return $rule;
    }
}
