<?php

use App\Models\Aluno;
use App\Models\Responsavel;
use Illuminate\Http\UploadedFile;

function csvImportacao(string $conteudo): UploadedFile
{
    $path = sys_get_temp_dir().'/importacao-teste.csv';
    file_put_contents($path, $conteudo);

    return new UploadedFile($path, 'alunos.csv', null, null, true);
}

function csvValido(): string
{
    return "nome_aluno;data_nascimento;nome_responsavel;cpf_responsavel;telefone_responsavel;email_responsavel;parentesco\n"
        ."Ana Souza;15/03/2015;Carla Souza;12345678901;11999990000;carla@teste.com;mae\n"
        ."Pedro Souza;20/07/2017;Carla Souza;12345678901;11999990000;carla@teste.com;mae\n";
}

test('importacao cria alunos e compartilha responsavel pelo cpf', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');

    $this->actingAs($user)->post(route('importacao.preview'), [
        'arquivo' => csvImportacao(csvValido()),
    ]);

    $this->actingAs($user)->post(route('importacao.confirmar'))
        ->assertRedirect(route('importacao.index'));

    expect(Aluno::withoutGlobalScopes()->count())->toBe(2)
        ->and(Responsavel::withoutGlobalScopes()->count())->toBe(1); // irmaos, mesmo CPF

    $ana = Aluno::withoutGlobalScopes()->whereHas('pessoa', fn ($q) => $q->where('nome', 'Ana Souza'))->first();
    expect($ana->responsaveis)->toHaveCount(1);
});

test('preview sinaliza linhas com erro e nao as importa', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');

    $csv = csvValido()."X;data-errada;;123;;;\n";

    $this->actingAs($user)->post(route('importacao.preview'), [
        'arquivo' => csvImportacao($csv),
    ])->assertOk()->assertSee('com erro');

    $this->actingAs($user)->post(route('importacao.confirmar'));

    expect(Aluno::withoutGlobalScopes()->count())->toBe(2); // so as validas
});

test('aluno duplicado por nome e nascimento e pulado', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');

    // primeira importacao
    $this->actingAs($user)->post(route('importacao.preview'), ['arquivo' => csvImportacao(csvValido())]);
    $this->actingAs($user)->post(route('importacao.confirmar'));

    // segunda — mesmo arquivo
    $this->actingAs($user)->post(route('importacao.preview'), ['arquivo' => csvImportacao(csvValido())]);
    $this->actingAs($user)->post(route('importacao.confirmar'))
        ->assertRedirect();

    expect(Aluno::withoutGlobalScopes()->count())->toBe(2); // nada duplicou
});

test('responsavel com cpf ja cadastrado e reutilizado', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'secretario');

    $this->actingAs($user)->post(route('importacao.preview'), ['arquivo' => csvImportacao(csvValido())]);
    $this->actingAs($user)->post(route('importacao.confirmar'));

    // novo arquivo: outro filho da mesma responsavel
    $csv2 = "nome;data;resp;cpf;tel;email;par\n"
        ."Lucas Souza;10/01/2019;Carla Souza;12345678901;;;mae\n";
    $this->actingAs($user)->post(route('importacao.preview'), ['arquivo' => csvImportacao($csv2)]);
    $this->actingAs($user)->post(route('importacao.confirmar'));

    expect(Responsavel::withoutGlobalScopes()->count())->toBe(1)
        ->and(Aluno::withoutGlobalScopes()->count())->toBe(3);
});
