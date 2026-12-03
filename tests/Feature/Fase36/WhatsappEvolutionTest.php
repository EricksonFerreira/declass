<?php

use App\Models\Empresa;
use App\Models\WhatsappMensagem;
use App\Services\WhatsappService;
use Illuminate\Support\Facades\Http;

function empresaComEvolution(): Empresa
{
    $empresa = tenant();
    $empresa->update([
        'whatsapp_provedor' => 'evolution',
        'evolution_api_url' => 'https://evo.exemplo.com',
        'evolution_api_key' => 'chave-teste',
        'evolution_instancia' => 'escola1',
    ]);

    return $empresa->fresh();
}

function mensagemPendente(Empresa $empresa): WhatsappMensagem
{
    return WhatsappMensagem::create([
        'empresa_id' => $empresa->id,
        'origem' => 'regua',
        'destinatario_nome' => 'João Pai',
        'telefone' => '11987654321',
        'mensagem' => 'Sua mensalidade vence amanhã.',
        'status' => 'pendente',
    ]);
}

test('envio automatico marca mensagem como enviada em sucesso', function () {
    Http::fake(['*' => Http::response(['key' => ['id' => 'abc']], 201)]);
    $empresa = empresaComEvolution();
    $mensagem = mensagemPendente($empresa);

    $ok = (new WhatsappService)->enviarAutomatico($mensagem, $empresa);

    expect($ok)->toBeTrue();
    expect($mensagem->fresh()->status)->toBe('enviada');
    expect($mensagem->fresh()->enviado_em)->not->toBeNull();

    Http::assertSent(function ($req) {
        return str_contains($req->url(), '/message/sendText/escola1')
            && $req['number'] === '5511987654321'
            && $req->hasHeader('apikey', 'chave-teste');
    });
});

test('comando dispara pendentes so de empresas com evolution configurada', function () {
    Http::fake(['*' => Http::response(['key' => ['id' => 'x']], 200)]);
    $empresa = empresaComEvolution();
    $mensagem = mensagemPendente($empresa);

    // empresa manual no mesmo banco — nao deve ser tocada
    $manual = Empresa::withoutGlobalScopes()->create(['nome' => 'Escola Manual', 'slug' => 'escola-manual-x']);
    $msgManual = mensagemPendente($manual);
    $msgManual->update(['empresa_id' => $manual->id]);

    $this->artisan('whatsapp:enviar-pendentes')->assertSuccessful();

    expect($mensagem->fresh()->status)->toBe('enviada');
    expect($msgManual->fresh()->status)->toBe('pendente');
});

test('falha da api mantem pendente e apos 3 tentativas vira erro', function () {
    Http::fake(['*' => Http::response(['error' => 'offline'], 500)]);
    $empresa = empresaComEvolution();
    $mensagem = mensagemPendente($empresa);
    $service = new WhatsappService;

    $service->enviarAutomatico($mensagem, $empresa);
    expect($mensagem->fresh()->status)->toBe('pendente');
    expect($mensagem->fresh()->tentativas)->toBe(1);

    $service->enviarAutomatico($mensagem->fresh(), $empresa);
    $service->enviarAutomatico($mensagem->fresh(), $empresa);
    expect($mensagem->fresh()->status)->toBe('erro');
});

test('numero brasileiro sem ddi ganha prefixo 55', function () {
    $service = new WhatsappService;
    expect($service->numeroInternacional('11987654321'))->toBe('5511987654321');
    expect($service->numeroInternacional('5511987654321'))->toBe('5511987654321');
});

test('config de integracao persiste campos de whatsapp e nfse', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'administrador');

    $rota = route('empresa.integracoes.atualizar');

    // cada aba grava a propria secao — o hidden _secao decide o que persiste
    $this->actingAs($user)->put($rota, [
        '_secao' => 'whatsapp',
        'whatsapp_provedor' => 'evolution',
        'evolution_api_url' => 'https://evo.teste.com',
        'evolution_instancia' => 'minha-escola',
    ]);

    $this->actingAs($user)->put($rota, [
        '_secao' => 'nfse',
        'nfse_provedor' => 'manual',
        'nfse_inscricao_municipal' => '123456',
    ]);

    $fresh = $empresa->fresh();
    expect($fresh->whatsapp_provedor)->toBe('evolution');
    expect($fresh->evolution_api_url)->toBe('https://evo.teste.com');
    // regressao do fillable: nfse nao persistia antes da correcao
    expect($fresh->nfse_provedor)->toBe('manual');
    expect($fresh->nfse_inscricao_municipal)->toBe('123456');
});
