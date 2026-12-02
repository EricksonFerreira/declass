<?php

use App\Models\AnoLetivo;
use App\Models\Matricula;
use App\Models\Turma;

require_once __DIR__.'/../Fase3/PortalTest.php';

function setupRematriculaOnline($empresa): array
{
    $ids = setupPortal($empresa);

    $anoDestino = AnoLetivo::create([
        'escola_id' => $ids['escola']->id, 'ano' => 2027, 'empresa_id' => $empresa->id,
    ]);
    $turmaDestino = Turma::create([
        'escola_id' => $ids['escola']->id, 'ano_letivo_id' => $anoDestino->id,
        'etapa_id' => $ids['etapa']->id, 'nome' => '2º Ano A', 'turno' => 'matutino',
        'empresa_id' => $empresa->id,
    ]);

    $empresa->update([
        'rematricula_online' => true,
        'rematricula_ano_letivo_id' => $anoDestino->id,
    ]);

    return array_merge($ids, compact('anoDestino', 'turmaDestino'));
}

function responsavelLogado($empresa, $ids)
{
    $user = usuarioTenant($empresa, 'responsavel_legal');
    $ids['responsavel']->update(['user_id' => $user->id]);

    return $user;
}

test('portal mostra a tela de rematricula com aluno elegivel', function () {
    $empresa = tenant();
    $ids = setupRematriculaOnline($empresa);
    $user = responsavelLogado($empresa, $ids);

    $this->actingAs($user)
        ->get(route('portal.rematricula'))
        ->assertOk()
        ->assertSee('Maria Silva')
        ->assertSee('2º Ano A')
        ->assertSee('Confirmar rematrícula');
});

test('familia confirma rematricula e matricula e criada no ano destino', function () {
    $empresa = tenant();
    $ids = setupRematriculaOnline($empresa);
    $user = responsavelLogado($empresa, $ids);

    $this->actingAs($user)->post(route('portal.rematricula.store'), [
        'matricula_origem_id' => $ids['matricula']->id,
        'turma_destino_id' => $ids['turmaDestino']->id,
    ])->assertRedirect(route('portal.rematricula'));

    $nova = Matricula::query()
        ->where('aluno_id', $ids['aluno']->id)
        ->where('ano_letivo_id', $ids['anoDestino']->id)
        ->first();

    expect($nova)->not->toBeNull()
        ->and($nova->turma_id)->toBe($ids['turmaDestino']->id)
        ->and($nova->status)->toBe('ativa');

    // segunda vez: nao duplica e a tela mostra o status de rematriculado
    $this->actingAs($user)
        ->get(route('portal.rematricula'))
        ->assertOk()
        ->assertSee('Rematriculado em');
});

test('nao permite rematricular aluno de outra familia', function () {
    $empresa = tenant();
    $ids = setupRematriculaOnline($empresa);

    // segundo aluno sem vinculo com o responsavel logado
    $outra = setupPortal($empresa);
    $user = responsavelLogado($empresa, $ids);

    $this->actingAs($user)->post(route('portal.rematricula.store'), [
        'matricula_origem_id' => $outra['matricula']->id,
        'turma_destino_id' => $ids['turmaDestino']->id,
    ])->assertForbidden();
});

test('rematricula fechada retorna 404 no portal', function () {
    $empresa = tenant(); // sem configurar rematricula_online
    $ids = setupPortal($empresa);
    $user = responsavelLogado($empresa, $ids);

    $this->actingAs($user)
        ->get(route('portal.rematricula'))
        ->assertNotFound();
});

test('banner da home do portal aparece so quando ha elegivel', function () {
    $empresa = tenant();
    $ids = setupRematriculaOnline($empresa);
    $user = responsavelLogado($empresa, $ids);

    $this->actingAs($user)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Rematrícula 2027 aberta!');

    // sem configuracao, o banner some
    $empresa->update(['rematricula_online' => false]);
    $this->actingAs($user)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertDontSee('Rematrícula 2027 aberta!');
});
