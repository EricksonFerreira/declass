<?php

use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../Fase3/PortalTest.php';

function setupAlunoComNotas($empresa): array
{
    $ids = setupPortal($empresa);

    $avaliacao = \App\Models\Avaliacao::create([
        'empresa_id' => $empresa->id,
        'escola_id' => $ids['escola']->id,
        'turma_id' => $ids['turma']->id,
        'disciplina_id' => $ids['disciplina']->id,
        'user_id' => usuarioTenant($empresa)->id,
        'tipo' => 'prova',
        'nome' => 'Prova 1',
        'periodo' => '1º bimestre',
        'data' => now()->toDateString(),
        'nota_maxima' => 10,
    ]);
    \App\Models\Nota::create([
        'empresa_id' => $empresa->id,
        'escola_id' => $ids['escola']->id,
        'avaliacao_id' => $avaliacao->id,
        'matricula_id' => $ids['matricula']->id,
        'nota' => 8,
    ]);

    return $ids;
}

test('tela do parecer lista as medias das disciplinas', function () {
    $empresa = tenant();
    $empresa->update(['ia_ativa' => true, 'ia_api_key' => 'sk-teste', 'ia_modelo' => 'gpt-4o-mini']);
    $ids = setupAlunoComNotas($empresa);
    $user = usuarioTenant($empresa, 'secretario');

    $this->actingAs($user)
        ->get(route('boletim.parecer', $ids['aluno']))
        ->assertOk()
        ->assertSee('Maria Silva')
        ->assertSee($ids['disciplina']->nome)
        ->assertSee('Gerar parecer com IA');
});

test('gerar parecer chama a ia configurada e exibe o texto', function () {
    Http::fake([
        'api.openai.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Aluna dedicada com bom desempenho em todas as areas.']]],
        ], 200),
    ]);

    $empresa = tenant();
    $empresa->update(['ia_ativa' => true, 'ia_api_key' => 'sk-teste', 'ia_modelo' => 'gpt-4o-mini']);
    $ids = setupAlunoComNotas($empresa);
    $user = usuarioTenant($empresa, 'secretario');

    $this->actingAs($user)
        ->post(route('boletim.parecer.gerar', $ids['aluno']))
        ->assertOk()
        ->assertSee('Aluna dedicada com bom desempenho');

    Http::assertSent(fn ($r) => str_contains($r->url(), 'chat/completions'));
});

test('sem ia configurada a tela avisa e nao oferece geracao', function () {
    $empresa = tenant();
    $ids = setupAlunoComNotas($empresa);
    $user = usuarioTenant($empresa, 'secretario');

    $this->actingAs($user)
        ->get(route('boletim.parecer', $ids['aluno']))
        ->assertOk()
        ->assertSee('não está configurada');
});

test('falha da api de ia nao quebra a tela', function () {
    Http::fake(['*' => Http::response('erro', 500)]);

    $empresa = tenant();
    $empresa->update(['ia_ativa' => true, 'ia_api_key' => 'sk-teste', 'ia_modelo' => 'gpt-4o-mini']);
    $ids = setupAlunoComNotas($empresa);
    $user = usuarioTenant($empresa, 'secretario');

    $this->actingAs($user)
        ->post(route('boletim.parecer.gerar', $ids['aluno']))
        ->assertOk();
});
