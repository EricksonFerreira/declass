<?php

use App\Models\Aluno;
use App\Models\EmprestimoLivro;
use App\Models\Escola;
use App\Models\Livro;
use App\Models\Pessoa;
use App\Support\EmpresaContext;

function setupBiblioteca($empresa): array
{
    app(EmpresaContext::class)->setEmpresaId($empresa->id);

    $escola = Escola::create(['nome' => 'Escola Central', 'empresa_id' => $empresa->id]);

    $pessoa = Pessoa::create(['nome' => 'Maria Silva', 'empresa_id' => $empresa->id]);
    $aluno = Aluno::create([
        'pessoa_id' => $pessoa->id, 'escola_id' => $escola->id,
        'registro_academico' => 'RA-0001', 'empresa_id' => $empresa->id,
    ]);

    return compact('escola', 'aluno');
}

function livroDemo(array $ids, array $overrides = []): Livro
{
    return Livro::create(array_merge([
        'empresa_id' => $ids['empresa']->id,
        'escola_id' => $ids['escola']->id,
        'titulo' => 'Livro teste',
        'autor' => 'Autor Teste',
        'categoria' => 'literatura',
        'exemplares' => 2,
        'ativo' => 'S',
    ], $overrides));
}

function emprestimoDemo(array $ids, Livro $livro, array $overrides = []): EmprestimoLivro
{
    // Espelha o fluxo real: o emprestimo consome uma copia fisica.
    $exemplar = $livro->exemplaresDisponiveis()->orderBy('id')->first();

    $emprestimo = EmprestimoLivro::create(array_merge([
        'empresa_id' => $ids['empresa']->id,
        'livro_id' => $livro->id,
        'exemplar_id' => $exemplar?->id,
        'aluno_id' => $ids['aluno']->id,
        'data_emprestimo' => now()->subDays(10)->toDateString(),
        'data_devolucao_prevista' => now()->addDays(5)->toDateString(),
        'status' => 'ativo',
    ], $overrides));

    if ($exemplar && ($overrides['status'] ?? 'ativo') === 'ativo') {
        $exemplar->update(['situacao' => 'emprestado']);
    }

    return $emprestimo;
}

test('bibliotecario cadastra livro e ele aparece no acervo', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;

    $user = usuarioTenant($empresa, 'bibliotecario');

    $this->actingAs($user)->post(route('livro.store'), [
        'escola_id' => $ids['escola']->id,
        'titulo' => 'O Alquimista',
        'autor' => 'Paulo Coelho',
        'categoria' => 'literatura',
        'exemplares' => 3,
        'ativo' => 'S',
    ])->assertRedirect();

    $this->assertDatabaseHas('livros', ['titulo' => 'O Alquimista', 'exemplares' => 3]);

    $this->actingAs($user)
        ->get(route('livro.index'))
        ->assertOk()
        ->assertSee('O Alquimista');
});

test('emprestimo respeita exemplares disponiveis', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    $livro = livroDemo($ids, ['exemplares' => 1]);

    $user = usuarioTenant($empresa, 'bibliotecario');

    $payload = [
        'aluno_id' => $ids['aluno']->id,
        'livro_id' => $livro->id,
        'data_emprestimo' => now()->toDateString(),
        'data_devolucao_prevista' => now()->addDays(15)->toDateString(),
    ];

    $this->actingAs($user)->post(route('emprestimo.store'), $payload)->assertRedirect();
    $this->assertDatabaseHas('emprestimos_livros', ['livro_id' => $livro->id, 'status' => 'ativo']);

    // Segundo exemplar nao existe: mesmo livro, outro aluno -> erro
    $pessoa2 = Pessoa::create(['nome' => 'João Souza', 'empresa_id' => $empresa->id]);
    $aluno2 = Aluno::create([
        'pessoa_id' => $pessoa2->id, 'escola_id' => $ids['escola']->id,
        'registro_academico' => 'RA-0002', 'empresa_id' => $empresa->id,
    ]);

    $this->actingAs($user)->post(route('emprestimo.store'), $payload + ['aluno_id' => $aluno2->id])
        ->assertSessionHasErrors('livro_id');
});

test('aluno nao pode pegar o mesmo livro duas vezes', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    $livro = livroDemo($ids, ['exemplares' => 5]);

    $user = usuarioTenant($empresa, 'bibliotecario');

    $payload = [
        'aluno_id' => $ids['aluno']->id,
        'livro_id' => $livro->id,
        'data_emprestimo' => now()->toDateString(),
        'data_devolucao_prevista' => now()->addDays(15)->toDateString(),
    ];

    $this->actingAs($user)->post(route('emprestimo.store'), $payload)->assertRedirect();
    $this->actingAs($user)->post(route('emprestimo.store'), $payload)
        ->assertSessionHasErrors('livro_id');
});

test('devolver baixa o emprestimo e bloqueia segunda baixa', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    $livro = livroDemo($ids);
    $emp = emprestimoDemo($ids, $livro);

    $user = usuarioTenant($empresa, 'bibliotecario');

    $this->actingAs($user)
        ->post(route('emprestimo.devolver', $emp->id))
        ->assertRedirect();

    $emp->refresh();
    expect($emp->status)->toBe('devolvido')
        ->and($emp->data_devolucao)->not->toBeNull();

    // Livro volta a ficar disponivel
    expect($livro->fresh()->disponiveis())->toBe(2);

    // Segunda baixa falha
    $this->actingAs($user)
        ->post(route('emprestimo.devolver', $emp->id))
        ->assertStatus(422);
});

test('emprestimo devolvido nao pode ser excluido', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    $livro = livroDemo($ids);
    $emp = emprestimoDemo($ids, $livro, ['status' => 'devolvido', 'data_devolucao' => now()->toDateString()]);

    $user = usuarioTenant($empresa, 'bibliotecario');

    $this->actingAs($user)
        ->delete(route('emprestimo.destroy', $emp->id))
        ->assertForbidden();

    $this->assertDatabaseHas('emprestimos_livros', ['id' => $emp->id]);
});

test('filtro por situacao separa atrasados', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    $livro = livroDemo($ids, ['exemplares' => 10]);

    $noPrazo = emprestimoDemo($ids, $livro, ['data_devolucao_prevista' => now()->addDays(10)->toDateString()]);
    $atrasado = emprestimoDemo($ids, $livro, [
        'data_devolucao_prevista' => now()->subDays(3)->toDateString(),
    ]);

    $user = usuarioTenant($empresa, 'bibliotecario');

    // Aplica o filtro "atrasado" via sessao (mesmo formato do criarFiltros)
    $this->actingAs($user)->get(route('emprestimo.filtro', ['situacao' => 'atrasado']));

    $this->actingAs($user)
        ->get(route('emprestimo.index'))
        ->assertOk()
        ->assertSee($ids['aluno']->pessoa->nome)
        ->assertSee('Atrasado');
});

test('livro e emprestimo de outro tenant nao aparecem', function () {
    $empresaA = tenant();
    $idsA = setupBiblioteca($empresaA);
    $idsA['empresa'] = $empresaA;
    livroDemo($idsA, ['titulo' => 'Livro do tenant A']);

    $empresaB = tenant(['nome' => 'Escola B', 'slug' => 'escola-b']);
    setupBiblioteca($empresaB);

    $userB = usuarioTenant($empresaB, 'bibliotecario');

    $this->actingAs($userB)
        ->get(route('livro.index'))
        ->assertOk()
        ->assertDontSee('Livro do tenant A');
});

test('professor consulta acervo mas nao registra emprestimo', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    livroDemo($ids, ['titulo' => 'Livro visivel']);

    $prof = usuarioTenant($empresa, 'professor');

    $this->actingAs($prof)
        ->get(route('livro.index'))
        ->assertOk()
        ->assertSee('Livro visivel');

    $this->actingAs($prof)
        ->get(route('livro.create'))
        ->assertForbidden();

    $this->actingAs($prof)
        ->get(route('emprestimo.create'))
        ->assertForbidden();
});

test('portal mostra emprestimos apenas dos alunos vinculados', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    $livro = livroDemo($ids, ['titulo' => 'Capitães da Areia']);
    emprestimoDemo($ids, $livro, [
        'data_devolucao_prevista' => now()->subDays(3)->toDateString(),
    ]);

    // aluno de outro responsavel tem emprestimo que nao deve vazar
    $pessoa2 = Pessoa::create(['nome' => 'Outro Aluno', 'empresa_id' => $empresa->id]);
    $aluno2 = Aluno::create([
        'pessoa_id' => $pessoa2->id, 'escola_id' => $ids['escola']->id,
        'registro_academico' => 'RA-0002', 'empresa_id' => $empresa->id,
    ]);
    $livro2 = livroDemo($ids, ['titulo' => 'Livro Secreto B']);
    EmprestimoLivro::create([
        'empresa_id' => $empresa->id, 'livro_id' => $livro2->id,
        'aluno_id' => $aluno2->id, 'data_emprestimo' => now()->subDay()->toDateString(),
        'data_devolucao_prevista' => now()->addDays(10)->toDateString(),
        'status' => 'ativo',
    ]);

    // vincula o primeiro aluno a conta do responsavel
    $responsavel = usuarioTenant($empresa, 'responsavel_legal');
    $ids['aluno']->update(['user_id' => $responsavel->id]);

    $this->actingAs($responsavel)
        ->get(route('portal.emprestimos'))
        ->assertOk()
        ->assertSee('Capitães da Areia')
        ->assertSee('Atrasado')
        ->assertDontSee('Livro Secreto B');

    // conta sem aluno vinculado -> 403
    $semVinculo = usuarioTenant($empresa, 'responsavel_legal');
    $this->actingAs($semVinculo)
        ->get(route('portal.emprestimos'))
        ->assertForbidden();
});

test('criar livro gera exemplares com tombos sequenciais', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;

    $livro = livroDemo($ids, ['exemplares' => 3]);

    $copias = $livro->exemplares()->orderBy('tombo')->get();
    expect($copias)->toHaveCount(3)
        ->and($copias->pluck('situacao')->unique()->all())->toBe(['disponivel'])
        ->and($copias->pluck('tombo')->unique()->count())->toBe(3);

    // proximo livro continua a sequencia de tombo da empresa
    $livro2 = livroDemo($ids, ['exemplares' => 1, 'titulo' => 'Outro']);
    $todos = \App\Models\LivroExemplar::withoutGlobalScopes()->pluck('tombo')->unique();
    expect($todos->count())->toBe(4);
});

test('emprestimo pelo store consome exemplar fisico e devolucao libera', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    $livro = livroDemo($ids, ['exemplares' => 1]);
    $user = usuarioTenant($empresa, 'bibliotecario');

    $this->actingAs($user)->post(route('emprestimo.store'), [
        'aluno_id' => $ids['aluno']->id,
        'livro_id' => $livro->id,
        'data_emprestimo' => now()->toDateString(),
        'data_devolucao_prevista' => now()->addDays(15)->toDateString(),
    ])->assertRedirect();

    $copia = $livro->exemplares()->first();
    expect($copia->fresh()->situacao)->toBe('emprestado')
        ->and($livro->fresh()->disponiveis())->toBe(0);

    // sem copias livres: novo emprestimo e recusado
    $outro = setupBiblioteca($empresa);
    $this->actingAs($user)->post(route('emprestimo.store'), [
        'aluno_id' => $outro['aluno']->id,
        'livro_id' => $livro->id,
        'data_emprestimo' => now()->toDateString(),
        'data_devolucao_prevista' => now()->addDays(15)->toDateString(),
    ])->assertSessionHasErrors();

    // devolucao libera a copia
    $emprestimo = EmprestimoLivro::withoutGlobalScopes()->first();
    $this->actingAs($user)->post(route('emprestimo.devolver', $emprestimo->id));
    expect($copia->fresh()->situacao)->toBe('disponivel');
});

test('entrada de exemplar com tombo manual valida unicidade', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    $livro = livroDemo($ids, ['exemplares' => 1]);
    $user = usuarioTenant($empresa, 'bibliotecario');
    $tomboExistente = $livro->exemplares()->first()->tombo;

    // tombo duplicado e recusado
    $this->actingAs($user)->post(route('livro.exemplares.store', $livro->id), [
        'tombo' => $tomboExistente,
        'origem' => 'compra',
        'conservacao' => 'bom',
    ])->assertSessionHasErrors('tombo');

    // tombo automatico sequencial e aceito
    $this->actingAs($user)->post(route('livro.exemplares.store', $livro->id), [
        'origem' => 'doacao',
        'conservacao' => 'novo',
    ])->assertSessionHas('success');

    expect($livro->exemplares()->count())->toBe(2)
        ->and($livro->fresh()->exemplares)->toBe(2);
});

test('baixa de exemplar exige motivo e bloqueia quando emprestado', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    $livro = livroDemo($ids, ['exemplares' => 2]);
    $user = usuarioTenant($empresa, 'bibliotecario');

    $copiaEmprestada = $livro->exemplaresDisponiveis()->first();
    emprestimoDemo($ids, $livro);

    // exemplar emprestado nao pode ser baixado
    $this->actingAs($user)->post(route('livro.exemplar.baixar', $copiaEmprestada->id), [
        'motivo_baixa' => 'Extraviado conforme ata 01/2026',
    ])->assertSessionHas('error');

    // sem motivo nao baixa
    $copiaLivre = $livro->exemplaresDisponiveis()->first();
    $this->actingAs($user)->post(route('livro.exemplar.baixar', $copiaLivre->id), [
        'motivo_baixa' => '',
    ])->assertSessionHasErrors('motivo_baixa');

    // com motivo baixa e desconta do acervo
    $this->actingAs($user)->post(route('livro.exemplar.baixar', $copiaLivre->id), [
        'motivo_baixa' => 'Dano irreversivel - miolo solto, ata 02/2026',
    ])->assertSessionHas('success');

    expect($copiaLivre->fresh()->situacao)->toBe('baixado')
        ->and($livro->fresh()->exemplares)->toBe(1);
});

test('index de livros mostra historico e exemplares no detalhe', function () {
    $empresa = tenant();
    $ids = setupBiblioteca($empresa);
    $ids['empresa'] = $empresa;
    $livro = livroDemo($ids);
    emprestimoDemo($ids, $livro);
    $user = usuarioTenant($empresa, 'bibliotecario');

    $this->actingAs($user)->get(route('livro.index'))
        ->assertOk()
        ->assertSee('livMHistorico')
        ->assertSee('livMExemplares');
});
