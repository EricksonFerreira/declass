<?php

use App\Models\Escola;
use App\Models\Pessoa;
use App\Services\EducacensoService;

require_once __DIR__.'/../Fase3/PortalTest.php';

test('exporta txt com registros de escola turma e matricula', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $ids['escola']->update(['codigo_inep' => '12345678', 'dependencia_administrativa' => 'privada']);
    $ids['aluno']->pessoa->update(['cpf' => '52998224725', 'sexo' => 'M', 'nome_mae' => 'Maria Silva', 'raca_cor' => 'branca']);

    $service = new EducacensoService;
    $txt = $service->gerarTxt($ids['escola']->fresh(), $ids['anoLetivo']->id);

    $linhas = array_filter(explode("\n", $txt));
    expect($linhas)->not->toBeEmpty();
    expect($linhas[0])->toStartWith('00|12345678|');

    $tipos = array_map(fn ($l) => explode('|', $l)[0], array_values($linhas));
    expect($tipos)->toContain('20')->toContain('60');

    // registro 60 carrega cpf e nome da mae do aluno
    $reg60 = collect($linhas)->first(fn ($l) => str_starts_with($l, '60|'));
    expect($reg60)->toContain('52998224725')->toContain('Maria Silva');
});

test('completude aponta campos obrigatorios ausentes', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $ids['escola']->update(['codigo_inep' => null]);

    $service = new EducacensoService;
    $faltas = $service->completude($ids['escola']->fresh(), $ids['anoLetivo']->id);

    expect(implode("\n", $faltas))->toContain('código INEP');
});

test('escola aceita gravar campos do censo', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = usuarioTenant($empresa, 'administrador');
    $escola = $ids['escola'];

    $this->actingAs($user)->put(route('escola.update', $escola), [
        'nome' => $escola->nome,
        'codigo_inep' => '87654321',
        'dependencia_administrativa' => 'privada',
        'categoria_escola_privada' => 'particular_sem_fins',
    ]);

    expect($escola->fresh()->codigo_inep)->toBe('87654321');
});

test('aluno aceita gravar dados do censo na ficha', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'administrador');
    $ids = setupPortal($empresa);
    $p = $ids['aluno']->pessoa;

    $this->actingAs($user)->put(route('aluno.update', $ids['aluno']), [
        'nome' => $p->nome,
        'raca_cor' => 'parda',
        'nome_mae' => 'Ana Souza',
        'nacionalidade' => 'Brasileira',
    ]);

    $p = $p->fresh();
    expect($p->raca_cor)->toBe('parda')
        ->and($p->nome_mae)->toBe('Ana Souza');
});

test('tela do censo carrega com completude', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');
    $ids = setupPortal($empresa);

    $this->actingAs($user)
        ->get(route('educacenso.index', ['escola_id' => $ids['escola']->id, 'ano_letivo_id' => $ids['anoLetivo']->id]))
        ->assertOk()
        ->assertSee('Educacenso');
});

test('raca invalida e rejeitada no cadastro do aluno', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'administrador');
    $ids = setupPortal($empresa);

    $this->actingAs($user)
        ->put(route('aluno.update', $ids['aluno']), [
            'nome' => $ids['aluno']->pessoa->nome,
            'raca_cor' => 'invalida',
        ])
        ->assertSessionHasErrors('raca_cor');
});
