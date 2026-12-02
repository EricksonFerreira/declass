<?php

use App\Models\Agendamento;
use App\Models\AgendamentoSlot;

require_once __DIR__.'/../Fase3/PortalTest.php';

function responsavelComVinculo($empresa, $ids)
{
    $user = usuarioTenant($empresa, 'responsavel_legal');
    $ids['responsavel']->update(['user_id' => $user->id]);

    return $user;
}

function slotFuturo($empresa, array $attrs = []): AgendamentoSlot
{
    return AgendamentoSlot::create(array_merge([
        'empresa_id' => $empresa->id,
        'user_id' => usuarioTenant($empresa, 'coordenador_pedagogico')->id,
        'data' => now()->addDays(5)->toDateString(),
        'hora_inicio' => '14:00',
        'duracao_min' => 30,
        'vagas' => 1,
        'ativo' => true,
    ], $attrs));
}

test('coordenacao abre horario de atendimento', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    $this->actingAs($user)->post(route('agendamento.slots.store'), [
        'data' => now()->addDays(3)->toDateString(),
        'hora_inicio' => '09:30',
        'duracao_min' => 30,
        'vagas' => 2,
    ])->assertRedirect();

    expect(AgendamentoSlot::withoutGlobalScopes()->count())->toBe(1);
});

test('familia agenda horario disponivel e vaga e consumida', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = responsavelComVinculo($empresa, $ids);
    $slot = slotFuturo($empresa);

    $this->actingAs($user)->post(route('portal.agendamentos.store'), [
        'slot_id' => $slot->id,
        'aluno_id' => $ids['aluno']->id,
        'assunto' => 'Desempenho escolar',
    ])->assertRedirect(route('portal.agendamentos'));

    expect(Agendamento::withoutGlobalScopes()->count())->toBe(1)
        ->and($slot->fresh()->vagas_disponiveis)->toBe(0);

    // slot cheio: segunda reserva e recusada
    $outro = responsavelComVinculo($empresa, $ids);
    $this->actingAs($outro)->post(route('portal.agendamentos.store'), [
        'slot_id' => $slot->id,
        'assunto' => 'Outro assunto',
    ]);
    expect(Agendamento::withoutGlobalScopes()->count())->toBe(1);
});

test('cancelamento da familia libera a vaga', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = responsavelComVinculo($empresa, $ids);
    $slot = slotFuturo($empresa);

    $this->actingAs($user)->post(route('portal.agendamentos.store'), [
        'slot_id' => $slot->id, 'assunto' => 'Teste',
    ]);

    $agendamento = Agendamento::withoutGlobalScopes()->first();
    $this->actingAs($user)->post(route('portal.agendamentos.cancelar', $agendamento));

    expect($agendamento->fresh()->status)->toBe('cancelado')
        ->and($slot->fresh()->vagas_disponiveis)->toBe(1);
});

test('familia nao agenda com aluno de outra familia', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $outra = setupPortal($empresa); // aluno sem vinculo
    $user = responsavelComVinculo($empresa, $ids);
    $slot = slotFuturo($empresa);

    $this->actingAs($user)->post(route('portal.agendamentos.store'), [
        'slot_id' => $slot->id,
        'aluno_id' => $outra['aluno']->id,
        'assunto' => 'Tentativa indevida',
    ])->assertForbidden();
});

test('equipe da baixa como realizado', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = responsavelComVinculo($empresa, $ids);
    $slot = slotFuturo($empresa);

    $this->actingAs($user)->post(route('portal.agendamentos.store'), [
        'slot_id' => $slot->id, 'assunto' => 'Teste',
    ]);
    $agendamento = Agendamento::withoutGlobalScopes()->first();

    $coordenador = usuarioTenant($empresa, 'coordenador_pedagogico');
    $this->actingAs($coordenador)->post(route('agendamento.realizado', $agendamento));

    expect($agendamento->fresh()->status)->toBe('realizado');
});

test('slot passado ou inativo nao aceita reserva', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = responsavelComVinculo($empresa, $ids);
    $slot = slotFuturo($empresa, ['data' => now()->subDays(2)->toDateString()]);

    $this->actingAs($user)->post(route('portal.agendamentos.store'), [
        'slot_id' => $slot->id, 'assunto' => 'Passado',
    ])->assertNotFound();
});
