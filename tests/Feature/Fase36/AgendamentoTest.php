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

test('index de agendamentos filtra por familia, status e data', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $userFamilia = responsavelComVinculo($empresa, $ids);
    $userFamilia->update(['name' => 'Mariazzzz Familia']);
    $coordenador = usuarioTenant($empresa, 'coordenador_pedagogico');

    $slotComReserva = slotFuturo($empresa, ['user_id' => $coordenador->id, 'hora_inicio' => '14:00']);
    $slotVazio = slotFuturo($empresa, ['user_id' => $coordenador->id, 'hora_inicio' => '16:00', 'data' => now()->addDays(8)->toDateString()]);

    // reserva da familia no primeiro slot
    $this->actingAs($userFamilia)->post(route('portal.agendamentos.store'), [
        'slot_id' => $slotComReserva->id,
        'aluno_id' => $ids['aluno']->id,
        'assunto' => 'Desempenho',
    ]);

    // sem filtro: os dois slots aparecem na listagem
    $this->actingAs($coordenador)->get(route('agendamento.index'))
        ->assertOk()
        ->assertSee('14:00')
        ->assertSee('16:00');

    // familia inexistente esconde os dois (nenhum slot tem reserva desse nome)
    $this->actingAs($coordenador)->get(route('agendamento.filtro', ['familia_like' => 'zzzinexistente']));
    $this->actingAs($coordenador)->get(route('agendamento.index'))
        ->assertDontSee('14:00')
        ->assertDontSee('16:00');

    // nome parcial da familia: so o slot com reserva dela permanece
    $this->actingAs($coordenador)->get(route('agendamento.filtro', ['familia_like' => 'Mariazzzz']));
    $this->actingAs($coordenador)->get(route('agendamento.index'))
        ->assertSee('14:00')
        ->assertDontSee('16:00');

    // status realizado: o slot tem reserva apenas agendada — some da lista
    session()->forget('agendamento.filtro');
    $this->actingAs($coordenador)->get(route('agendamento.filtro', ['status_where' => 'realizado']));
    $this->actingAs($coordenador)->get(route('agendamento.index'))
        ->assertDontSee('14:00');

    // status agendado: o slot com reserva agendada permanece
    session()->forget('agendamento.filtro');
    $this->actingAs($coordenador)->get(route('agendamento.filtro', ['status_where' => 'agendado']));
    $this->actingAs($coordenador)->get(route('agendamento.index'))
        ->assertSee('14:00')
        ->assertDontSee('16:00');

    // filtro por data exata do segundo slot
    session()->forget('agendamento.filtro');
    $this->actingAs($coordenador)->get(route('agendamento.filtro', ['data_where' => now()->addDays(8)->toDateString()]));
    $this->actingAs($coordenador)->get(route('agendamento.index'))
        ->assertSee('16:00')
        ->assertDontSee('14:00');

    // remover o filtro restaura a listagem completa
    session()->forget('agendamento.filtro');
    $this->actingAs($coordenador)->get(route('agendamento.removerFiltro', ['atributo' => 'data_where']));
    $this->actingAs($coordenador)->get(route('agendamento.index'))
        ->assertSee('14:00')
        ->assertSee('16:00');
});

test('index de agendamentos exibe calendario e navegacao de mes', function () {
    $empresa = tenant();
    $coordenador = usuarioTenant($empresa, 'coordenador_pedagogico');
    slotFuturo($empresa, ['user_id' => $coordenador->id]);

    $this->actingAs($coordenador)->get(route('agendamento.index'))
        ->assertOk()
        ->assertSee('agenda-cal')
        ->assertSee('tab-calendario')
        ->assertSee('tab-lista')
        ->assertSee('modalAbrirSlot');
});

test('slot nasce com a empresa da sessao do superadmin', function () {
    $empresa = tenant();
    $admin = superadmin();

    // Sem empresa selecionada: orientacao amigavel, nada gravado.
    $this->actingAs($admin)
        ->withSession(['empresa_context_id' => 0])
        ->post(route('agendamento.slots.store'), [
            'data' => now()->addDays(3)->toDateString(),
            'hora_inicio' => '09:30',
            'duracao_min' => 30,
            'vagas' => 1,
        ])
        ->assertSessionHas('error');

    expect(AgendamentoSlot::withoutGlobalScopes()->count())->toBe(0);

    // Com a empresa da sessao: o slot nasce vinculado a ela.
    $this->actingAs($admin)
        ->withSession(['empresa_context_id' => $empresa->id])
        ->post(route('agendamento.slots.store'), [
            'data' => now()->addDays(3)->toDateString(),
            'hora_inicio' => '09:30',
            'duracao_min' => 30,
            'vagas' => 1,
        ])
        ->assertSessionHas('success');

    $slot = AgendamentoSlot::withoutGlobalScopes()->first();
    expect($slot)->not->toBeNull()
        ->and((int) $slot->empresa_id)->toBe($empresa->id);
});
