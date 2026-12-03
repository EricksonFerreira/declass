<?php

use App\Models\Competencia;
use App\Models\CompetenciaAvaliacao;
use App\Models\PeriodoLetivo;

require_once __DIR__.'/../Fase3/PortalTest.php';

function setupCompetencia($empresa): array
{
    $ids = setupPortal($empresa);

    $periodo = PeriodoLetivo::create([
        'empresa_id' => $empresa->id,
        'escola_id' => $ids['escola']->id,
        'ano_letivo_id' => $ids['anoLetivo']->id,
        'nome' => '1º bimestre',
        'ordem' => 1,
        'data_inicio' => now()->startOfYear()->toDateString(),
        'data_fim' => now()->startOfYear()->addMonths(2)->toDateString(),
    ]);

    $competencia = Competencia::create([
        'empresa_id' => $empresa->id,
        'codigo' => 'EF01MA01',
        'descricao' => 'Utilizar números naturais em situações do cotidiano',
        'etapa_id' => $ids['etapa']->id,
        'ativo' => true,
    ]);

    return array_merge($ids, compact('periodo', 'competencia'));
}

test('catalogo cadastra competencia vinculada a etapa', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    $ids = setupPortal($empresa);

    $this->actingAs($user)->post(route('competencia.store'), [
        'codigo' => 'EF01LP01',
        'descricao' => 'Reconhecer letras do alfabeto',
        'etapa_id' => $ids['etapa']->id,
    ])->assertRedirect();

    expect(Competencia::withoutGlobalScopes()->count())->toBe(1);
});

test('professor marca niveis por competencia no periodo', function () {
    $empresa = tenant();
    $ids = setupCompetencia($empresa);
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    $this->actingAs($user)->post(route('competencia.avaliar.salvar', $ids['aluno']), [
        'periodo_letivo_id' => $ids['periodo']->id,
        'niveis' => [$ids['competencia']->id => 'atingido'],
        'observacoes' => [$ids['competencia']->id => 'Domina bem o conteúdo'],
    ])->assertRedirect();

    $avaliacao = CompetenciaAvaliacao::withoutGlobalScopes()->first();
    expect($avaliacao)->not->toBeNull()
        ->and($avaliacao->nivel)->toBe('atingido')
        ->and($avaliacao->matricula_id)->toBe($ids['matricula']->id);
});

test('avaliacao e unica por competencia e periodo — salvar atualiza', function () {
    $empresa = tenant();
    $ids = setupCompetencia($empresa);
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    foreach (['em_desenvolvimento', 'atingido'] as $nivel) {
        $this->actingAs($user)->post(route('competencia.avaliar.salvar', $ids['aluno']), [
            'periodo_letivo_id' => $ids['periodo']->id,
            'niveis' => [$ids['competencia']->id => $nivel],
        ]);
    }

    expect(CompetenciaAvaliacao::withoutGlobalScopes()->count())->toBe(1)
        ->and(CompetenciaAvaliacao::withoutGlobalScopes()->first()->nivel)->toBe('atingido');
});

test('relatorio descritivo lista avaliacoes com niveis', function () {
    $empresa = tenant();
    $ids = setupCompetencia($empresa);
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    CompetenciaAvaliacao::create([
        'empresa_id' => $empresa->id,
        'competencia_id' => $ids['competencia']->id,
        'matricula_id' => $ids['matricula']->id,
        'periodo_letivo_id' => $ids['periodo']->id,
        'nivel' => 'atingido',
    ]);

    $this->actingAs($user)
        ->get(route('competencia.relatorio', $ids['aluno']))
        ->assertOk()
        ->assertSee('EF01MA01')
        ->assertSee('Atingido')
        ->assertSee('Maria Silva');
});

test('competencia avaliada nao pode ser excluida', function () {
    $empresa = tenant();
    $ids = setupCompetencia($empresa);
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    CompetenciaAvaliacao::create([
        'empresa_id' => $empresa->id,
        'competencia_id' => $ids['competencia']->id,
        'matricula_id' => $ids['matricula']->id,
        'periodo_letivo_id' => $ids['periodo']->id,
        'nivel' => 'atingido',
    ]);

    $this->actingAs($user)->delete(route('competencia.destroy', $ids['competencia']));
    expect(Competencia::withoutGlobalScopes()->whereNull('deleted_at')->find($ids['competencia']->id))->not->toBeNull();
});

test('filtro de competencia por descricao e disciplina funciona', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    Competencia::create(['empresa_id' => $empresa->id, 'codigo' => 'EF01MA01', 'descricao' => 'Resolver problemas de adição', 'ativo' => true]);
    Competencia::create(['empresa_id' => $empresa->id, 'codigo' => 'EF01LP01', 'descricao' => 'Ler textos simples', 'ativo' => true]);

    $this->actingAs($user)->get(route('competencia.filtro', ['descricao_like' => 'adição']));
    $this->actingAs($user)->get(route('competencia.index'))
        ->assertSee('Resolver problemas de adição')
        ->assertDontSee('Ler textos simples');

    $this->actingAs($user)->get(route('competencia.removerFiltro', ['atributo' => 'descricao']));
    $this->actingAs($user)->get(route('competencia.filtro', ['codigo_like' => 'LP01']));
    $this->actingAs($user)->get(route('competencia.index'))
        ->assertSee('Ler textos simples')
        ->assertDontSee('Resolver problemas de adição');
});

test('tela de criacao de competencia renderiza e cadastro volta ao index', function () {
    $empresa = tenant();
    setupPortal($empresa);
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    $this->actingAs($user)->get(route('competencia.create'))->assertOk();

    $this->actingAs($user)->post(route('competencia.store'), [
        'codigo' => 'EF02CI01',
        'descricao' => 'Observar o ambiente',
    ])->assertRedirect(route('competencia.index'));
});
