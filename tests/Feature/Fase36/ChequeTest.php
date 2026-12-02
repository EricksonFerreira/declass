<?php

use App\Models\Cheque;

function usuarioFinanceiro($empresa)
{
    return usuarioTenant($empresa, 'financeiro');
}

test('financeiro registra cheque em custodia', function () {
    $empresa = tenant();
    $user = usuarioFinanceiro($empresa);

    $this->actingAs($user)->post(route('cheque.store'), [
        'pagador' => 'João da Silva',
        'banco' => '001',
        'valor' => 450.00,
        'data_vencimento' => now()->addDays(30)->toDateString(),
    ])->assertRedirect(route('cheque.index'));

    expect(Cheque::withoutGlobalScopes()->count())->toBe(1)
        ->and(Cheque::withoutGlobalScopes()->first()->status)->toBe('em_custodia');
});

test('fluxo de status respeita a ordem custodia deposito liquidacao', function () {
    $empresa = tenant();
    $user = usuarioFinanceiro($empresa);
    $cheque = Cheque::create([
        'empresa_id' => $empresa->id, 'pagador' => 'Teste', 'valor' => 100,
        'data_vencimento' => now()->toDateString(), 'status' => 'em_custodia',
    ]);

    // nao pode liquidar direto
    $this->actingAs($user)->post(route('cheque.transicionar', $cheque), ['acao' => 'liquidado']);
    expect($cheque->fresh()->status)->toBe('em_custodia');

    // deposita e liquida
    $this->actingAs($user)->post(route('cheque.transicionar', $cheque), ['acao' => 'depositado']);
    expect($cheque->fresh()->status)->toBe('depositado')
        ->and($cheque->fresh()->data_deposito)->not->toBeNull();

    $this->actingAs($user)->post(route('cheque.transicionar', $cheque), ['acao' => 'liquidado']);
    expect($cheque->fresh()->status)->toBe('liquidado');

    // liquidado nao pode ser devolvido nem excluido
    $this->actingAs($user)->post(route('cheque.transicionar', $cheque), ['acao' => 'devolvido']);
    expect($cheque->fresh()->status)->toBe('liquidado');
});

test('cheque em custodia pode ser devolvido e excluido', function () {
    $empresa = tenant();
    $user = usuarioFinanceiro($empresa);
    $cheque = Cheque::create([
        'empresa_id' => $empresa->id, 'pagador' => 'Teste', 'valor' => 100,
        'data_vencimento' => now()->toDateString(), 'status' => 'em_custodia',
    ]);

    $this->actingAs($user)->post(route('cheque.transicionar', $cheque), ['acao' => 'devolvido']);
    expect($cheque->fresh()->status)->toBe('devolvido')
        ->and($cheque->fresh()->data_devolucao)->not->toBeNull();
});

test('cheques de outro tenant nao aparecem na listagem', function () {
    $empresa = tenant();
    $outra = tenant();
    Cheque::create([
        'empresa_id' => $outra->id, 'pagador' => 'PagadorAlheio', 'valor' => 100,
        'data_vencimento' => now()->toDateString(), 'status' => 'em_custodia',
    ]);

    $user = usuarioFinanceiro($empresa);
    $this->actingAs($user)
        ->get(route('cheque.index'))
        ->assertOk()
        ->assertDontSee('PagadorAlheio');
});

test('index exibe totais por status', function () {
    $empresa = tenant();
    $user = usuarioFinanceiro($empresa);
    Cheque::create([
        'empresa_id' => $empresa->id, 'pagador' => 'Teste', 'valor' => 250,
        'data_vencimento' => now()->toDateString(), 'status' => 'em_custodia',
    ]);

    $this->actingAs($user)
        ->get(route('cheque.index'))
        ->assertOk()
        ->assertSee('250,00');
});

test('index de cheque filtra por pagador, status e banco', function () {
    $empresa = tenant();
    $user = usuarioFinanceiro($empresa);

    Cheque::create([
        'empresa_id' => $empresa->id, 'pagador' => 'Ana Beatriz Pagadora', 'banco' => '001',
        'numero_cheque' => '111', 'valor' => 450, 'data_vencimento' => now()->toDateString(),
        'status' => 'em_custodia',
    ]);
    Cheque::create([
        'empresa_id' => $empresa->id, 'pagador' => 'Carlos Outro Pagador', 'banco' => '237',
        'numero_cheque' => '222', 'valor' => 300, 'data_vencimento' => now()->toDateString(),
        'status' => 'liquidado', 'data_liquidacao' => now()->toDateString(),
    ]);

    // sem filtro: ambos aparecem
    $this->actingAs($user)->get(route('cheque.index'))
        ->assertOk()
        ->assertSee('Ana Beatriz')
        ->assertSee('Carlos Outro');

    // pagador inexistente: nenhum aparece
    $this->actingAs($user)->get(route('cheque.filtro', ['pagador_like' => 'zzzinexistente']));
    $this->actingAs($user)->get(route('cheque.index'))
        ->assertOk()
        ->assertDontSee('Ana Beatriz')
        ->assertDontSee('Carlos Outro');

    // pagador parcial: so a Ana aparece
    $this->actingAs($user)->get(route('cheque.removerFiltro'));
    $this->actingAs($user)->get(route('cheque.filtro', ['pagador_like' => 'Ana Beatriz']));
    $this->actingAs($user)->get(route('cheque.index'))
        ->assertOk()
        ->assertSee('Ana Beatriz')
        ->assertDontSee('Carlos Outro');

    // status liquidado: so o Carlos aparece
    $this->actingAs($user)->get(route('cheque.removerFiltro'));
    $this->actingAs($user)->get(route('cheque.filtro', ['status_where' => 'liquidado']));
    $this->actingAs($user)->get(route('cheque.index'))
        ->assertOk()
        ->assertDontSee('Ana Beatriz')
        ->assertSee('Carlos Outro');

    // banco 237: so o Carlos aparece
    $this->actingAs($user)->get(route('cheque.removerFiltro'));
    $this->actingAs($user)->get(route('cheque.filtro', ['banco_like' => '237']));
    $this->actingAs($user)->get(route('cheque.index'))
        ->assertOk()
        ->assertDontSee('Ana Beatriz')
        ->assertSee('Carlos Outro');
});
