<?php

use App\Models\Escola;
use App\Support\EmpresaContext;
use App\Support\TenantRule;
use Illuminate\Support\Facades\Validator;

/**
 * TenantRule::exists — o padrao anterior Rule::exists()->where('empresa_id', $empresaId)
 * virava whereNull na visao consolidada do superadmin (contexto null) e
 * tornava TODO id "invalido". O filtro de tenant so vale quando ha
 * empresa resolvida no contexto.
 */
test('sem empresa no contexto valida apenas a existencia do registro', function () {
    app(EmpresaContext::class)->setEmpresaId(null);

    $empresa = tenant();
    $escola = Escola::create(['nome' => 'Escola Consolidada', 'empresa_id' => $empresa->id]);

    $valido = Validator::make(
        ['escola_id' => $escola->id],
        ['escola_id' => [TenantRule::exists('escolas')]]
    );
    expect($valido->passes())->toBeTrue();

    $inexistente = Validator::make(
        ['escola_id' => 999999],
        ['escola_id' => [TenantRule::exists('escolas')]]
    );
    expect($inexistente->fails())->toBeTrue();
});

test('com empresa no contexto rejeita id de outro tenant', function () {
    $empresaA = tenant();
    $empresaB = tenant();
    $escolaB = Escola::create(['nome' => 'Escola Tenant B', 'empresa_id' => $empresaB->id]);

    app(EmpresaContext::class)->setEmpresaId($empresaA->id);

    $deOutroTenant = Validator::make(
        ['escola_id' => $escolaB->id],
        ['escola_id' => [TenantRule::exists('escolas')]]
    );
    expect($deOutroTenant->fails())->toBeTrue();

    $escolaA = Escola::create(['nome' => 'Escola Tenant A', 'empresa_id' => $empresaA->id]);
    $doMesmoTenant = Validator::make(
        ['escola_id' => $escolaA->id],
        ['escola_id' => [TenantRule::exists('escolas')]]
    );
    expect($doMesmoTenant->passes())->toBeTrue();
});

test('superadmin com tenant selecionado cadastra feriado vinculado a escola', function () {
    $empresa = tenant();
    $escola = Escola::create(['nome' => 'Escola Feriado', 'empresa_id' => $empresa->id]);
    $admin = superadmin();

    $this->actingAs($admin)
        ->withSession(['empresa_context_id' => $empresa->id])
        ->post(route('feriado.store'), [
            'escola_id' => $escola->id,
            'nome' => 'Feriado Teste Consolidado',
            'data_inicio' => '2026-12-25',
            'suspende_aulas' => 'S',
        ])
        ->assertSessionDoesntHaveErrors()
        ->assertRedirect();

    $this->assertDatabaseHas('feriados', ['nome' => 'Feriado Teste Consolidado']);
});
