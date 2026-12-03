<?php

use App\Models\ReguaCobranca;

require_once __DIR__.'/../Fase18/FinanceiroCompletoTest.php';

test('criar regra em tela isolada e duplicidade de dias e recusada', function () {
    $empresa = tenant();
    setupFinanceiroF18($empresa);
    $user = usuarioTenant($empresa, 'financeiro');

    // tela de criacao isolada renderiza
    $this->actingAs($user)->get(route('regua_cobranca.create'))->assertOk();

    // store valido redireciona ao index
    $this->actingAs($user)->post(route('regua_cobranca.store'), [
        'dias' => -5,
        'canal_app' => '1',
    ])->assertRedirect(route('regua_cobranca.index'));

    expect(ReguaCobranca::withoutGlobalScopes()->where('dias', -5)->exists())->toBeTrue();

    // mesmo momento recusado com erro amigavel
    $this->actingAs($user)->post(route('regua_cobranca.store'), [
        'dias' => -5,
        'canal_app' => '1',
    ])->assertSessionHas('error');

    // sem canal nenhum recusado
    $this->actingAs($user)->post(route('regua_cobranca.store'), [
        'dias' => 10,
    ])->assertSessionHas('error');
});

test('filtro da regua por momento canal e situacao funciona', function () {
    $empresa = tenant();
    setupFinanceiroF18($empresa);
    $user = usuarioTenant($empresa, 'financeiro');

    ReguaCobranca::withoutGlobalScopes()->create(['empresa_id' => $empresa->id, 'dias' => -3, 'canal_app' => true, 'canal_email' => true, 'ativo' => true]);
    ReguaCobranca::withoutGlobalScopes()->create(['empresa_id' => $empresa->id, 'dias' => 7, 'canal_whatsapp' => true, 'ativo' => false]);

    // momento: apos o vencimento — so a de +7
    $this->actingAs($user)->get(route('regua_cobranca.filtro', ['momento_where' => 'apos']));
    $this->actingAs($user)->get(route('regua_cobranca.index'))
        ->assertSee('7 dia(s) após')
        ->assertDontSee('3 dia(s) antes');

    // canal whatsapp — so a segunda regra usa
    $this->actingAs($user)->get(route('regua_cobranca.removerFiltro', ['atributo' => 'momento']));
    $this->actingAs($user)->get(route('regua_cobranca.filtro', ['canal_where' => 'whatsapp']));
    $this->actingAs($user)->get(route('regua_cobranca.index'))
        ->assertSee('7 dia(s) após')
        ->assertDontSee('3 dia(s) antes');

    // situacao ativa — so a primeira
    $this->actingAs($user)->get(route('regua_cobranca.removerFiltro', ['atributo' => 'canal']));
    $this->actingAs($user)->get(route('regua_cobranca.filtro', ['ativo_where' => '1']));
    $this->actingAs($user)->get(route('regua_cobranca.index'))
        ->assertSee('3 dia(s) antes')
        ->assertDontSee('7 dia(s) após');
});

test('edicao em tela propria e label de canais inclui whatsapp', function () {
    $empresa = tenant();
    setupFinanceiroF18($empresa);
    $user = usuarioTenant($empresa, 'financeiro');

    $regra = ReguaCobranca::withoutGlobalScopes()->create(['empresa_id' => $empresa->id, 'dias' => 0, 'canal_app' => true, 'canal_whatsapp' => true, 'ativo' => true]);

    $this->actingAs($user)->get(route('regua_cobranca.edit', $regra->id))->assertOk();

    expect($regra->canais_label)->toBe('Portal + WhatsApp');
});
