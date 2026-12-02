<?php

use App\Models\Caixa;
use App\Models\PlanoConta;

test('codigo hierarquico e sugerido a partir do pai', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    $this->actingAs($user)->post(route('plano_contas.store'), ['nome' => 'Receitas', 'tipo' => 'receita']);
    $raiz = PlanoConta::withoutGlobalScopes()->first();
    expect($raiz->codigo)->toBe('1');

    $this->actingAs($user)->post(route('plano_contas.store'), ['nome' => 'Mensalidades', 'tipo' => 'receita', 'parent_id' => $raiz->id]);
    $this->actingAs($user)->post(route('plano_contas.store'), ['nome' => 'Taxas', 'tipo' => 'receita', 'parent_id' => $raiz->id]);

    $filhos = PlanoConta::withoutGlobalScopes()->where('parent_id', $raiz->id)->orderBy('codigo')->pluck('codigo');
    expect($filhos->toArray())->toBe(['1.1', '1.2']);
});

test('conta com filhos nao pode ser excluida e tipo vem do pai', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    $this->actingAs($user)->post(route('plano_contas.store'), ['nome' => 'Receitas', 'tipo' => 'receita']);
    $raiz = PlanoConta::withoutGlobalScopes()->first();
    $this->actingAs($user)->post(route('plano_contas.store'), ['nome' => 'Mensalidades', 'tipo' => 'despesa', 'parent_id' => $raiz->id]);

    $filha = PlanoConta::withoutGlobalScopes()->where('parent_id', $raiz->id)->first();
    expect($filha->tipo)->toBe('receita'); // herdou do pai

    $this->actingAs($user)->delete(route('plano_contas.destroy', $raiz));
    expect(PlanoConta::withoutGlobalScopes()->whereNull('deleted_at')->find($raiz->id))->not->toBeNull();
});

test('fluxo de caixa: abrir, movimentar e fechar com conferencia', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    $this->actingAs($user)->post(route('caixa.abrir'), ['saldo_inicial' => 100]);
    $caixa = Caixa::withoutGlobalScopes()->first();
    expect($caixa->status)->toBe('aberto');

    // segundo caixa nao abre enquanto este estiver aberto
    $this->actingAs($user)->post(route('caixa.abrir'), ['saldo_inicial' => 50]);
    expect(Caixa::withoutGlobalScopes()->where('status', 'aberto')->count())->toBe(1);

    $this->actingAs($user)->post(route('caixa.movimentar', $caixa), [
        'tipo' => 'entrada', 'valor' => 250, 'descricao' => 'Mensalidade em dinheiro',
    ]);
    $this->actingAs($user)->post(route('caixa.movimentar', $caixa), [
        'tipo' => 'saida', 'valor' => 80, 'descricao' => 'Sangria',
    ]);

    expect($caixa->fresh()->saldo_calculado)->toBe(270.0);

    // fecha informando saldo fisico com diferenca
    $this->actingAs($user)->post(route('caixa.fechar', $caixa), ['saldo_final_informado' => 265]);
    $caixa = $caixa->fresh();
    expect($caixa->status)->toBe('fechado')
        ->and($caixa->diferenca)->toBe(-5.0);

    // caixa fechado nao aceita movimentacao
    $this->actingAs($user)->post(route('caixa.movimentar', $caixa), [
        'tipo' => 'entrada', 'valor' => 10, 'descricao' => 'Tardia',
    ]);
    expect($caixa->movimentacoes()->count())->toBe(2);
});

test('saldo calculado sem movimentacoes e o inicial', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    $this->actingAs($user)->post(route('caixa.abrir'), ['saldo_inicial' => 300]);
    $caixa = Caixa::withoutGlobalScopes()->first();

    expect($caixa->saldo_calculado)->toBe(300.0);

    $this->actingAs($user)
        ->get(route('caixa.index'))
        ->assertOk()
        ->assertSee('300,00');
});

test('index de plano de contas filtra por nome, tipo e situacao', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    PlanoConta::create(['empresa_id' => $empresa->id, 'codigo' => '1', 'nome' => 'Mensalidades Receita', 'tipo' => 'receita', 'ativo' => true]);
    PlanoConta::create(['empresa_id' => $empresa->id, 'codigo' => '2', 'nome' => 'Salarios Despesa', 'tipo' => 'despesa', 'ativo' => true]);

    // sem filtro: ambas aparecem
    $this->actingAs($user)->get(route('plano_contas.index'))
        ->assertOk()
        ->assertSee('Mensalidades Receita')
        ->assertSee('Salarios Despesa');

    // nome parcial
    $this->actingAs($user)->get(route('plano_contas.filtro', ['nome_like' => 'Mensalidades']));
    $this->actingAs($user)->get(route('plano_contas.index'))
        ->assertOk()
        ->assertSee('Mensalidades Receita')
        ->assertDontSee('Salarios Despesa');

    // tipo despesa
    $this->actingAs($user)->get(route('plano_contas.removerFiltro'));
    $this->actingAs($user)->get(route('plano_contas.filtro', ['tipo_where' => 'despesa']));
    $this->actingAs($user)->get(route('plano_contas.index'))
        ->assertOk()
        ->assertDontSee('Mensalidades Receita')
        ->assertSee('Salarios Despesa');

    // situacao inativa: nenhuma das duas ativas aparece
    $this->actingAs($user)->get(route('plano_contas.removerFiltro'));
    $this->actingAs($user)->get(route('plano_contas.filtro', ['ativo_where' => '0']));
    $this->actingAs($user)->get(route('plano_contas.index'))
        ->assertOk()
        ->assertDontSee('Mensalidades Receita')
        ->assertDontSee('Salarios Despesa');
});

test('telas de criacao e edicao seguem o padrao de formulario separado', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    // create renderiza o formulario
    $this->actingAs($user)->get(route('plano_contas.create'))
        ->assertOk()
        ->assertSee('Nome da conta');

    // edit renderiza com os dados e trava hierarquia
    $conta = PlanoConta::create(['empresa_id' => $empresa->id, 'codigo' => '1', 'nome' => 'Receitas', 'tipo' => 'receita', 'ativo' => true]);
    $this->actingAs($user)->get(route('plano_contas.edit', $conta))
        ->assertOk()
        ->assertSee('Receitas')
        ->assertSee('Conta ativa');

    // update pelo formulario renomeia e volta ao index
    $this->actingAs($user)->put(route('plano_contas.update', $conta), ['nome' => 'Receitas Operacionais', 'ativo' => 1])
        ->assertRedirect(route('plano_contas.index'));
    expect($conta->fresh()->nome)->toBe('Receitas Operacionais');
});
