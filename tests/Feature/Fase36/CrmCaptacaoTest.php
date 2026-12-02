<?php

use App\Models\CrmFunilEtapa;
use App\Models\CrmLead;
use App\Models\CrmLeadInteracao;

require_once __DIR__.'/../Fase3/PortalTest.php';

function semearEtapasCrm($empresa): void
{
    foreach (CrmFunilEtapa::ETAPAS_PADRAO as $etapa) {
        CrmFunilEtapa::create(array_merge($etapa, ['empresa_id' => $empresa->id]));
    }
}

test('kanban carrega e semeia etapas padrao no primeiro acesso', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');

    expect(CrmFunilEtapa::withoutGlobalScopes()->count())->toBe(0);

    $this->actingAs($user)->get(route('crm.index'))->assertOk();

    expect(CrmFunilEtapa::withoutGlobalScopes()->count())->toBeGreaterThan(0);
});

test('cadastra lead na primeira etapa aberta do funil', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');
    semearEtapasCrm($empresa);

    $this->actingAs($user)->post(route('crm.store'), [
        'nome_responsavel' => 'Carlos Interessado',
        'telefone' => '11999887766',
        'nome_aluno' => 'Filho do Carlos',
        'origem' => 'google',
    ]);

    $lead = CrmLead::withoutGlobalScopes()->first();
    expect($lead)->not->toBeNull();
    $etapa = CrmFunilEtapa::withoutGlobalScopes()->find($lead->etapa_id);
    expect($etapa->tipo)->toBe('aberta');
});

test('origem invalida e rejeitada', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');
    semearEtapasCrm($empresa);

    $this->actingAs($user)
        ->post(route('crm.store'), ['nome_responsavel' => 'X', 'origem' => 'invalida'])
        ->assertSessionHasErrors('origem');
});

test('move lead para etapa de ganho e registra fechamento', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');
    semearEtapasCrm($empresa);

    $this->actingAs($user)->post(route('crm.store'), ['nome_responsavel' => 'Ana', 'origem' => 'visita']);
    $lead = CrmLead::withoutGlobalScopes()->first();
    $ganho = CrmFunilEtapa::withoutGlobalScopes()->where('tipo', 'ganho')->first();

    $this->actingAs($user)->post(route('crm.mover', $lead->id), ['etapa_id' => $ganho->id]);

    $fresh = $lead->fresh();
    expect($fresh->etapa_id)->toBe($ganho->id);
    expect($fresh->fechado_em)->not->toBeNull();
});

test('perda sem motivo e rejeitada e com motivo registra', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');
    semearEtapasCrm($empresa);

    $this->actingAs($user)->post(route('crm.store'), ['nome_responsavel' => 'Ana', 'origem' => 'visita']);
    $lead = CrmLead::withoutGlobalScopes()->first();
    $perdido = CrmFunilEtapa::withoutGlobalScopes()->where('tipo', 'perdido')->first();

    $this->actingAs($user)
        ->post(route('crm.mover', $lead->id), ['etapa_id' => $perdido->id])
        ->assertSessionHasErrors('perdido_motivo');

    $this->actingAs($user)->post(route('crm.mover', $lead->id), [
        'etapa_id' => $perdido->id,
        'perdido_motivo' => 'Preço fora do orçamento',
    ]);

    expect($lead->fresh()->perdido_motivo)->toBe('Preço fora do orçamento');
});

test('registra interacao na timeline do lead', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');
    semearEtapasCrm($empresa);

    $this->actingAs($user)->post(route('crm.store'), ['nome_responsavel' => 'Ana', 'origem' => 'visita']);
    $lead = CrmLead::withoutGlobalScopes()->first();

    $this->actingAs($user)->post(route('crm.interacao', $lead->id), [
        'tipo' => array_key_first(CrmLeadInteracao::TIPOS),
        'descricao' => 'Liguei e apresentei a proposta',
    ]);

    expect(CrmLeadInteracao::withoutGlobalScopes()->count())->toBe(1);

    $this->actingAs($user)
        ->get(route('crm.show', $lead->id))
        ->assertOk()
        ->assertSee('Liguei e apresentei a proposta');
});

test('usuario sem permissao de crm nao acessa o kanban', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'professor');

    $this->actingAs($user)->get(route('crm.index'))->assertForbidden();
});
