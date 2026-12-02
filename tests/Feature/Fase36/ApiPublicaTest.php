<?php

use App\Models\ApiToken;

require_once __DIR__.'/../Fase3/PortalTest.php';

function tokenApi($empresa): string
{
    [$token, $hash] = ApiToken::gerar();
    ApiToken::create([
        'empresa_id' => $empresa->id,
        'nome' => 'integração teste',
        'token_hash' => $hash,
        'prefixo' => substr($token, 0, 10),
        'ativo' => true,
    ]);

    return $token;
}

test('endpoint sem token responde 401', function () {
    tenant();
    $this->getJson('/api/v1/alunos')->assertUnauthorized();
});

test('token invalido responde 401', function () {
    tenant();
    $this->getJson('/api/v1/alunos', ['Authorization' => 'Bearer dcl_invalido'])
        ->assertUnauthorized();
});

test('lista alunos do tenant com token valido', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $token = tokenApi($empresa);

    $resp = $this->getJson('/api/v1/alunos', ['Authorization' => "Bearer {$token}"]);
    $resp->assertOk();
    expect(json_encode($resp->json()))->toContain('Maria Silva');
});

test('token de um tenant nao ve dados de outro', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $token = tokenApi($empresa);

    // dados de outra empresa
    $outra = \App\Models\Empresa::withoutGlobalScopes()->create(['nome' => 'Outra Rede', 'slug' => 'outra-rede-x']);
    $pessoaOutra = \App\Models\Pessoa::withoutGlobalScopes()->create(['nome' => 'Aluno Invisível', 'empresa_id' => $outra->id]);
    \App\Models\Aluno::withoutGlobalScopes()->create([
        'pessoa_id' => $pessoaOutra->id, 'empresa_id' => $outra->id, 'registro_academico' => 'RA-X',
    ]);

    $resp = $this->getJson('/api/v1/alunos', ['Authorization' => "Bearer {$token}"]);
    expect(json_encode($resp->json()))->not->toContain('Aluno Invisível');
});

test('token desativado perde acesso', function () {
    $empresa = tenant();
    setupPortal($empresa);
    $token = tokenApi($empresa);
    ApiToken::withoutGlobalScopes()->first()->update(['ativo' => false]);

    $this->getJson('/api/v1/alunos', ['Authorization' => "Bearer {$token}"])
        ->assertUnauthorized();
});

test('turmas e matriculas respondem com dados do tenant', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $token = tokenApi($empresa);
    $headers = ['Authorization' => "Bearer {$token}"];

    $turmas = $this->getJson('/api/v1/turmas', $headers);
    $turmas->assertOk();
    $turmas->assertJsonFragment(['nome' => '1º Ano A']);

    $matriculas = $this->getJson('/api/v1/matriculas', $headers);
    $matriculas->assertOk();
});

test('ultimo uso do token e registrado', function () {
    $empresa = tenant();
    setupPortal($empresa);
    $token = tokenApi($empresa);

    $this->getJson('/api/v1/alunos', ['Authorization' => "Bearer {$token}"]);

    expect(ApiToken::withoutGlobalScopes()->first()->ultimo_uso_em)->not->toBeNull();
});
