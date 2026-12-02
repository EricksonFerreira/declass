<?php

use App\Models\Mensalidade;
use Illuminate\Support\Carbon;

require_once __DIR__.'/../Fase3/PortalTest.php';

function setupBloqueio($empresa): array
{
    $ids = setupPortal($empresa);
    // mensalidade vencida ha 10 dias, pendente
    Mensalidade::create([
        'empresa_id' => $empresa->id, 'escola_id' => $ids['escola']->id,
        'matricula_id' => $ids['matricula']->id, 'competencia' => date('Y').'-01',
        'valor' => 500, 'vencimento' => Carbon::now()->subDays(10)->toDateString(), 'status' => 'pendente',
    ]);

    return $ids;
}

test('portal de notas bloqueia quando configurado e ha atraso', function () {
    $empresa = tenant(['bloqueio_inadimplencia' => ['notas'], 'bloqueio_tolerancia_dias' => 0]);
    $ids = setupBloqueio($empresa);

    $user = usuarioTenant($empresa, 'responsavel_legal');
    $ids['responsavel']->update(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('portal.notas'))
        ->assertOk()
        ->assertSee('temporariamente suspenso')
        ->assertSee('Ver mensalidades e pagar');
});

test('portal de notas libera quando nao ha bloqueio configurado', function () {
    $empresa = tenant();
    $ids = setupBloqueio($empresa);

    $user = usuarioTenant($empresa, 'responsavel_legal');
    $ids['responsavel']->update(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('portal.notas'))
        ->assertOk()
        ->assertSee('Matemática');
});

test('tolerancia em dias posterga o bloqueio', function () {
    // tolerancia de 15 dias: atraso de 10 ainda nao bloqueia
    $empresa = tenant(['bloqueio_inadimplencia' => ['notas'], 'bloqueio_tolerancia_dias' => 15]);
    $ids = setupBloqueio($empresa);

    $user = usuarioTenant($empresa, 'responsavel_legal');
    $ids['responsavel']->update(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('portal.notas'))
        ->assertOk()
        ->assertSee('Matemática');
});

test('quitacao libera o acesso mesmo com bloqueio configurado', function () {
    $empresa = tenant(['bloqueio_inadimplencia' => ['notas'], 'bloqueio_tolerancia_dias' => 0]);
    $ids = setupBloqueio($empresa);
    Mensalidade::query()->update(['status' => 'paga', 'data_pagamento' => now()->toDateString()]);

    $user = usuarioTenant($empresa, 'responsavel_legal');
    $ids['responsavel']->update(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('portal.notas'))
        ->assertOk()
        ->assertSee('Matemática');
});

test('bloqueio de um servico nao afeta os demais', function () {
    // so notas bloqueado: frequencia segue acessivel
    $empresa = tenant(['bloqueio_inadimplencia' => ['notas'], 'bloqueio_tolerancia_dias' => 0]);
    $ids = setupBloqueio($empresa);

    $user = usuarioTenant($empresa, 'responsavel_legal');
    $ids['responsavel']->update(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('portal.frequencia'))
        ->assertOk()
        ->assertDontSee('temporariamente suspenso');
});
