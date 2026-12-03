<?php

use App\Models\SolicitacaoBolsa;

require_once __DIR__.'/../Fase3/PortalTest.php';

test('filtro da fila de bolsas por aluno status e tipo funciona', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = usuarioTenant($empresa, 'financeiro');

    $pedido1 = SolicitacaoBolsa::withoutGlobalScopes()->create([
        'empresa_id' => $empresa->id,
        'aluno_id' => $ids['aluno']->id,
        'responsavel_id' => $ids['responsavel']->id,
        'tipo' => 'percentual',
        'valor_pedido' => 30,
        'motivo' => 'Dificuldade financeira comprovada com documentos',
        'status' => 'pendente',
    ]);

    $nomeAluno = $ids['aluno']->pessoa->nome;

    // index abre com o filtro padrao presente
    $this->actingAs($user)->get(route('bolsa_solicitacao.index'))
        ->assertOk()
        ->assertSee($nomeAluno)
        ->assertSee('Analisar');

    // filtro por nome do aluno — o proprio pedido aparece
    $this->actingAs($user)->get(route('bolsa_solicitacao.filtro', ['aluno_like' => $nomeAluno]));
    $this->actingAs($user)->get(route('bolsa_solicitacao.index'))
        ->assertSee($nomeAluno);

    // filtro por nome que nao existe — lista vazia
    $this->actingAs($user)->get(route('bolsa_solicitacao.removerFiltro', ['atributo' => 'aluno']));
    $this->actingAs($user)->get(route('bolsa_solicitacao.filtro', ['aluno_like' => 'ZZZ-INEXISTENTE']));
    $this->actingAs($user)->get(route('bolsa_solicitacao.index'))
        ->assertSee('Nenhum pedido de bolsa encontrado');

    // filtro por status aprovada — pedido pendente nao aparece
    $this->actingAs($user)->get(route('bolsa_solicitacao.removerFiltro', ['atributo' => 'aluno']));
    $this->actingAs($user)->get(route('bolsa_solicitacao.filtro', ['status_where' => 'aprovada']));
    $this->actingAs($user)->get(route('bolsa_solicitacao.index'))
        ->assertSee('Nenhum pedido de bolsa encontrado');

    // filtro por tipo percentual — o pedido aparece
    $this->actingAs($user)->get(route('bolsa_solicitacao.removerFiltro', ['atributo' => 'status']));
    $this->actingAs($user)->get(route('bolsa_solicitacao.filtro', ['tipo_where' => 'percentual']));
    $this->actingAs($user)->get(route('bolsa_solicitacao.index'))
        ->assertSee($nomeAluno);
});
