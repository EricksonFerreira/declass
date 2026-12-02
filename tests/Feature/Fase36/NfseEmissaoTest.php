<?php

use App\Models\Empresa;
use App\Models\Mensalidade;
use App\Models\NfseEmissao;
use App\Services\MensalidadeService;
use App\Services\NfseService;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../Fase3/PortalTest.php';

function mensalidadeRecebida(array $ids, Empresa $empresa): Mensalidade
{
    return Mensalidade::create([
        'empresa_id' => $empresa->id,
        'matricula_id' => $ids['matricula']->id,
        'competencia' => '2026-03',
        'valor' => 800.00,
        'vencimento' => '2026-03-10',
        'status' => 'paga',
        'forma_recebimento' => 'pix',
        'recebido_em' => '2026-03-08',
    ]);
}

test('baixa com emissao automatica enfileira nota com tomador do responsavel financeiro', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $empresa->update(['nfse_provedor' => 'manual', 'nfse_emitir_automatico' => true]);

    $mensalidade = mensalidadeRecebida($ids, $empresa);
    // baixa real: status volta a pendente primeiro para o service baixar
    $mensalidade->update(['status' => 'pendente', 'forma_recebimento' => null, 'recebido_em' => null]);

    app(MensalidadeService::class)->baixar($mensalidade->fresh(), 'pix', '2026-03-08');

    $emissao = NfseEmissao::withoutGlobalScopes()->where('mensalidade_id', $mensalidade->id)->first();
    expect($emissao)->not->toBeNull();
    expect($emissao->status)->toBe('pendente');
    expect((float) $emissao->valor)->toBe(800.00);
});

test('baixa sem configuracao de nfse nao enfileira nada', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);

    $mensalidade = mensalidadeRecebida($ids, $empresa);
    $mensalidade->update(['status' => 'pendente', 'forma_recebimento' => null, 'recebido_em' => null]);

    app(MensalidadeService::class)->baixar($mensalidade->fresh(), 'pix', '2026-03-08');

    expect(NfseEmissao::withoutGlobalScopes()->where('mensalidade_id', $mensalidade->id)->count())->toBe(0);
});

test('segundo enfileiramento da mesma mensalidade nao duplica', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $empresa->update(['nfse_provedor' => 'manual']);

    $mensalidade = mensalidadeRecebida($ids, $empresa);
    $service = new NfseService;
    $service->enfileirarParaMensalidade($mensalidade);
    $service->enfileirarParaMensalidade($mensalidade);

    expect(NfseEmissao::withoutGlobalScopes()->where('mensalidade_id', $mensalidade->id)->count())->toBe(1);
});

test('registro manual grava numero e marca como emitida', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = usuarioTenant($empresa, 'secretario');
    $empresa->update(['nfse_provedor' => 'manual']);

    $mensalidade = mensalidadeRecebida($ids, $empresa);
    $emissao = (new NfseService)->enfileirarParaMensalidade($mensalidade);

    $rota = route('nfse.registrar-manual', $emissao);
    $this->actingAs($user)->post($rota, [
        'numero_nfse' => '2026/001234',
        'codigo_verificacao' => 'ABC123',
    ]);

    $fresh = $emissao->fresh();
    expect($fresh->status)->toBe('emitida');
    expect($fresh->numero_nfse)->toBe('2026/001234');
});

test('agregador envia para api configurada e processa retorno', function () {
    Http::fake(['*' => Http::response(['id' => 'rps-1', 'status' => 'processando'], 202)]);
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $empresa->update([
        'nfse_provedor' => 'agregador',
        'nfse_api_url' => 'https://api.agregador.test/v2',
        'nfse_api_token' => 'token-x',
    ]);

    $mensalidade = mensalidadeRecebida($ids, $empresa);
    $emissao = (new NfseService)->enfileirarParaMensalidade($mensalidade);

    $enviado = (new NfseService)->enviarAoAgregador($emissao->fresh(), $empresa->fresh());

    expect($enviado)->toBeTrue();
    expect($emissao->fresh()->status)->toBeIn(['processando', 'emitida']);
    Http::assertSent(fn ($req) => str_contains($req->url(), 'api.agregador.test'));
});

test('painel lista emissoes pendentes', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = usuarioTenant($empresa, 'secretario');
    $empresa->update(['nfse_provedor' => 'manual']);

    $mensalidade = mensalidadeRecebida($ids, $empresa);
    (new NfseService)->enfileirarParaMensalidade($mensalidade);

    $this->actingAs($user)
        ->get(route('nfse.index'))
        ->assertOk()
        ->assertSee('800');
});

test('painel de nfse filtra por tomador, status e competencia', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = usuarioTenant($empresa, 'financeiro');

    $mensalidade = mensalidadeRecebida($ids, $empresa);

    NfseEmissao::create([
        'empresa_id' => $empresa->id,
        'mensalidade_id' => $mensalidade->id,
        'matricula_id' => $ids['matricula']->id,
        'status' => 'pendente',
        'valor' => 800,
        'tomador_nome' => 'Ana Beatriz Tomadora',
        'descricao' => 'Mensalidade 2026-03',
        'competencia' => '2026-03',
    ]);
    NfseEmissao::create([
        'empresa_id' => $empresa->id,
        'mensalidade_id' => $mensalidade->id,
        'matricula_id' => $ids['matricula']->id,
        'status' => 'emitida',
        'valor' => 800,
        'tomador_nome' => 'Carlos Outro Responsavel',
        'descricao' => 'Mensalidade 2026-04',
        'competencia' => '2026-04',
        'numero_nfse' => '12345',
    ]);

    // sem filtro: ambos aparecem
    $this->actingAs($user)->get(route('nfse.index'))
        ->assertOk()
        ->assertSee('Ana Beatriz')
        ->assertSee('Carlos Outro');

    // tomador inexistente: nenhum aparece
    $this->actingAs($user)->get(route('nfse.filtro', ['tomador_nome_like' => 'zzzinexistente']));
    $this->actingAs($user)->get(route('nfse.index'))
        ->assertOk()
        ->assertDontSee('Ana Beatriz')
        ->assertDontSee('Carlos Outro');

    // tomador parcial: so a Ana aparece
    $this->actingAs($user)->get(route('nfse.removerFiltro'));
    $this->actingAs($user)->get(route('nfse.filtro', ['tomador_nome_like' => 'Ana Beatriz']));
    $this->actingAs($user)->get(route('nfse.index'))
        ->assertOk()
        ->assertSee('Ana Beatriz')
        ->assertDontSee('Carlos Outro');

    // status emitida: so o Carlos aparece
    $this->actingAs($user)->get(route('nfse.removerFiltro'));
    $this->actingAs($user)->get(route('nfse.filtro', ['status_where' => 'emitida']));
    $this->actingAs($user)->get(route('nfse.index'))
        ->assertOk()
        ->assertDontSee('Ana Beatriz')
        ->assertSee('Carlos Outro');

    // competencia 2026-03: so a Ana aparece
    $this->actingAs($user)->get(route('nfse.removerFiltro'));
    $this->actingAs($user)->get(route('nfse.filtro', ['competencia_like' => '2026-03']));
    $this->actingAs($user)->get(route('nfse.index'))
        ->assertOk()
        ->assertSee('Ana Beatriz')
        ->assertDontSee('Carlos Outro');

    // numero da nota
    $this->actingAs($user)->get(route('nfse.removerFiltro'));
    $this->actingAs($user)->get(route('nfse.filtro', ['numero_nfse_like' => '12345']));
    $this->actingAs($user)->get(route('nfse.index'))
        ->assertOk()
        ->assertDontSee('Ana Beatriz')
        ->assertSee('Carlos Outro');
});
