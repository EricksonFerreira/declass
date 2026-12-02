<?php

use App\Models\Aluno;
use App\Models\AnoLetivo;
use App\Models\Despesa;
use App\Models\Escola;
use App\Models\Etapa;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\Pessoa;
use App\Models\PlanoMensalidade;
use App\Models\Responsavel;
use App\Models\Turma;
use App\Notifications\AvisoSistemaNotification;
use App\Services\DreService;
use App\Services\FluxoCaixaService;
use App\Services\MensalidadeService;
use App\Support\EmpresaContext;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

function setupFinanceiroF18($empresa): array
{
    app(EmpresaContext::class)->setEmpresaId($empresa->id);

    $escola = Escola::create(['nome' => 'Escola Financeiro', 'empresa_id' => $empresa->id]);
    $anoLetivo = AnoLetivo::create([
        'escola_id' => $escola->id, 'ano' => 2026, 'empresa_id' => $empresa->id,
    ]);
    $etapa = Etapa::create([
        'nome' => 'Fundamental', 'segmento' => 'fundamental', 'empresa_id' => $empresa->id,
    ]);
    $turma = Turma::create([
        'escola_id' => $escola->id, 'ano_letivo_id' => $anoLetivo->id,
        'etapa_id' => $etapa->id, 'nome' => '5º Ano A', 'turno' => 'matutino',
        'empresa_id' => $empresa->id,
    ]);
    $plano = PlanoMensalidade::create([
        'empresa_id' => $empresa->id, 'nome' => 'Integral', 'valor' => 1000, 'ativo' => 'S',
    ]);

    $pessoa = Pessoa::create(['nome' => 'Aluno Fin', 'empresa_id' => $empresa->id]);
    $aluno = Aluno::create([
        'pessoa_id' => $pessoa->id, 'escola_id' => $escola->id,
        'registro_academico' => 'RA-FIN1', 'empresa_id' => $empresa->id,
    ]);
    $matricula = Matricula::create([
        'empresa_id' => $empresa->id, 'aluno_id' => $aluno->id, 'turma_id' => $turma->id,
        'ano_letivo_id' => $anoLetivo->id, 'status' => 'ativa',
        'plano_mensalidade_id' => $plano->id, 'numero_chamada' => 1,
    ]);

    return compact('escola', 'anoLetivo', 'etapa', 'turma', 'plano', 'aluno', 'matricula');
}

function mensalidadeFixture($empresa, $ids, array $attrs = []): Mensalidade
{
    return Mensalidade::create(array_merge([
        'empresa_id' => $empresa->id,
        'matricula_id' => $ids['matricula']->id,
        'plano_mensalidade_id' => $ids['plano']->id,
        'competencia' => '2026-03',
        'valor' => 1000,
        'vencimento' => '2026-03-10',
        'status' => 'pendente',
    ], $attrs));
}

// ---------- Contas a pagar ----------

test('financeiro gerencia despesas: criar baixar e cancelar', function () {
    $empresa = tenant();
    setupFinanceiroF18($empresa);
    $financeiro = usuarioTenant($empresa, 'financeiro');

    $this->actingAs($financeiro)->get('/admin/despesa')->assertOk();

    $this->actingAs($financeiro)->post('/admin/despesa', [
        'descricao' => 'Conta de luz março',
        'fornecedor' => 'Enel',
        'categoria' => 'utilidades',
        'valor' => 850.50,
        'data_vencimento' => '2026-03-15',
    ])->assertRedirect();

    $despesa = Despesa::first();
    expect($despesa->status)->toBe('prevista')
        ->and($despesa->empresa_id)->toBe($empresa->id);

    // baixar como paga
    $this->actingAs($financeiro)->post("/admin/despesa/{$despesa->id}/pagar", [
        'forma_pagamento' => 'pix', 'data_pagamento' => '2026-03-14',
    ]);

    $despesa->refresh();
    expect($despesa->status)->toBe('paga')
        ->and($despesa->forma_pagamento)->toBe('pix')
        ->and($despesa->data_pagamento->toDateString())->toBe('2026-03-14');

    // paga nao pode ser editada nem excluida
    $this->actingAs($financeiro)->put("/admin/despesa/{$despesa->id}", [
        'descricao' => 'x', 'categoria' => 'outros', 'valor' => 1, 'data_vencimento' => '2026-01-01',
    ])->assertForbidden();
    $this->actingAs($financeiro)->delete("/admin/despesa/{$despesa->id}")->assertRedirect();
    expect(Despesa::find($despesa->id))->not->toBeNull();
});

test('despesa prevista pode ser cancelada e nao volta', function () {
    $empresa = tenant();
    setupFinanceiroF18($empresa);
    $financeiro = usuarioTenant($empresa, 'financeiro');
    $despesa = Despesa::create([
        'empresa_id' => $empresa->id, 'descricao' => 'Material escolar',
        'categoria' => 'material', 'valor' => 300, 'data_vencimento' => '2026-04-01',
        'status' => 'prevista',
    ]);

    $this->actingAs($financeiro)->post("/admin/despesa/{$despesa->id}/cancelar");
    expect($despesa->fresh()->status)->toBe('cancelada');

    // cancelada nao pode ser paga
    $this->actingAs($financeiro)->post("/admin/despesa/{$despesa->id}/pagar");
    expect($despesa->fresh()->status)->toBe('cancelada');
});

test('despesas tem escopo de tenant e professor nao acessa', function () {
    $empresa = tenant();
    setupFinanceiroF18($empresa);
    $financeiro = usuarioTenant($empresa, 'financeiro');
    Despesa::create([
        'empresa_id' => $empresa->id, 'descricao' => 'Conta A',
        'categoria' => 'outros', 'valor' => 100, 'data_vencimento' => '2026-01-10',
    ]);

    $this->actingAs($financeiro)->get('/admin/despesa')->assertSee('Conta A');

    $professor = usuarioTenant($empresa, 'professor');
    $this->actingAs($professor)->get('/admin/despesa')->assertForbidden();
});

// ---------- Bolsa / desconto ----------

test('bolsa percentual abate o valor na geracao de mensalidades', function () {
    $empresa = tenant();
    $ids = setupFinanceiroF18($empresa);
    $ids['matricula']->update(['bolsa_percentual' => 50]);

    $service = app(MensalidadeService::class);
    $resultado = $service->gerarCompetencia('2026-03', '2026-03-10');

    expect($resultado['criadas'])->toBe(1);

    $mensalidade = Mensalidade::first();
    expect((float) $mensalidade->valor)->toBe(500.0); // 1000 - 50%
});

// ---------- Recibo PDF ----------

test('recibo pdf de mensalidade paga e bloqueado para pendente', function () {
    $empresa = tenant();
    $ids = setupFinanceiroF18($empresa);
    $financeiro = usuarioTenant($empresa, 'financeiro');

    $paga = mensalidadeFixture($empresa, $ids, [
        'status' => 'paga', 'data_pagamento' => '2026-03-09', 'forma_pagamento' => 'pix',
    ]);
    $pendente = mensalidadeFixture($empresa, $ids, ['competencia' => '2026-04']);

    $this->actingAs($financeiro)
        ->get("/admin/mensalidade/{$paga->id}/recibo")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($financeiro)
        ->get("/admin/mensalidade/{$pendente->id}/recibo")
        ->assertNotFound();
});

test('portal baixa recibo apenas de aluno vinculado', function () {
    $empresa = tenant();
    $ids = setupFinanceiroF18($empresa);

    // responsavel com conta vinculada ao aluno
    $pessoaResp = Pessoa::create(['nome' => 'Mãe Fin', 'empresa_id' => $empresa->id]);
    $responsavel = Responsavel::create(['pessoa_id' => $pessoaResp->id, 'empresa_id' => $empresa->id]);
    $ids['aluno']->responsaveis()->attach($responsavel->id, [
        'tipo' => 'legal', 'principal' => true,
        'pode_retirar' => true, 'autoriza_contato' => true,
    ]);
    $mae = usuarioTenant($empresa, 'responsavel_legal');
    $responsavel->update(['user_id' => $mae->id]);

    $mensalidade = mensalidadeFixture($empresa, $ids, [
        'status' => 'paga', 'data_pagamento' => '2026-03-09', 'forma_pagamento' => 'pix',
    ]);

    $this->actingAs($mae)
        ->get("/admin/portal/mensalidades/{$mensalidade->id}/recibo")
        ->assertOk();

    // responsavel com OUTRO aluno vinculado nao acessa a mensalidade alheia
    $pessoa2 = Pessoa::create(['nome' => 'Outro Aluno', 'empresa_id' => $empresa->id]);
    $aluno2 = Aluno::create([
        'pessoa_id' => $pessoa2->id, 'escola_id' => $ids['escola']->id,
        'registro_academico' => 'RA-FIN2', 'empresa_id' => $empresa->id,
    ]);
    $pessoaResp2 = Pessoa::create(['nome' => 'Outro Resp', 'empresa_id' => $empresa->id]);
    $resp2 = Responsavel::create(['pessoa_id' => $pessoaResp2->id, 'empresa_id' => $empresa->id]);
    $aluno2->responsaveis()->attach($resp2->id, [
        'tipo' => 'legal', 'principal' => true,
        'pode_retirar' => true, 'autoriza_contato' => true,
    ]);
    $outro = usuarioTenant($empresa, 'responsavel_legal');
    $resp2->update(['user_id' => $outro->id]);

    $this->actingAs($outro)
        ->get("/admin/portal/mensalidades/{$mensalidade->id}/recibo")
        ->assertNotFound();
});

// ---------- Fluxo de caixa ----------

test('fluxo de caixa consolida realizado e previsto por mes', function () {
    $empresa = tenant();
    $ids = setupFinanceiroF18($empresa);

    // receitas: R$1000 pago em março + R$1000 pendente venc. abril
    mensalidadeFixture($empresa, $ids, [
        'status' => 'paga', 'data_pagamento' => '2026-03-05', 'competencia' => '2026-03',
    ]);
    mensalidadeFixture($empresa, $ids, [
        'competencia' => '2026-04', 'vencimento' => '2026-04-10',
    ]);

    // despesas: R$400 paga em março + R$300 prevista venc. maio
    Despesa::create([
        'empresa_id' => $empresa->id, 'descricao' => 'Paga', 'categoria' => 'material',
        'valor' => 400, 'data_vencimento' => '2026-03-01', 'status' => 'paga',
        'data_pagamento' => '2026-03-02',
    ]);
    Despesa::create([
        'empresa_id' => $empresa->id, 'descricao' => 'Prevista', 'categoria' => 'servicos',
        'valor' => 300, 'data_vencimento' => '2026-05-10', 'status' => 'prevista',
    ]);

    $dados = app(FluxoCaixaService::class)->anual(2026, null, $empresa->id);

    expect($dados['meses'][3]['rec_realizado'])->toBe(1000.0)
        ->and($dados['meses'][3]['des_realizado'])->toBe(400.0)
        ->and($dados['meses'][3]['saldo'])->toBe(600.0)
        ->and($dados['meses'][4]['rec_previsto'])->toBe(1000.0)
        ->and($dados['meses'][5]['des_previsto'])->toBe(300.0)
        ->and($dados['totais']['saldo_projetado'])->toBe(1300.0); // (2000 rec) - (700 des)
});

test('financeiro acessa fluxo de caixa e dre', function () {
    $empresa = tenant();
    setupFinanceiroF18($empresa);
    $financeiro = usuarioTenant($empresa, 'financeiro');

    $this->actingAs($financeiro)->get('/admin/fluxo-caixa?ano=2026')->assertOk()->assertSee('Fluxo de Caixa');
    $this->actingAs($financeiro)->get('/admin/dre?ano=2026')->assertOk()->assertSee('RESULTADO');

    $professor = usuarioTenant($empresa, 'professor');
    $this->actingAs($professor)->get('/admin/fluxo-caixa')->assertForbidden();
    $this->actingAs($professor)->get('/admin/dre')->assertForbidden();
});

// ---------- DRE ----------

test('dre consolida receita liquida e despesas por categoria', function () {
    $empresa = tenant();
    $ids = setupFinanceiroF18($empresa);

    // mensalidade paga com bolsa: bruta 1000, liquida 500 (desconto 500)
    $ids['matricula']->update(['bolsa_percentual' => 50]);
    mensalidadeFixture($empresa, $ids, [
        'status' => 'paga', 'data_pagamento' => '2026-03-05', 'competencia' => '2026-03',
        'valor' => 500,
    ]);

    Despesa::create([
        'empresa_id' => $empresa->id, 'descricao' => 'Salários', 'categoria' => 'pessoal',
        'valor' => 7000, 'data_vencimento' => '2026-03-05', 'status' => 'prevista',
    ]);
    Despesa::create([
        'empresa_id' => $empresa->id, 'descricao' => 'Cancelada', 'categoria' => 'outros',
        'valor' => 999, 'data_vencimento' => '2026-03-06', 'status' => 'cancelada',
    ]);

    $dados = app(DreService::class)->demonstrativo(2026, null, $empresa->id);

    expect($dados['bruta']['total'])->toBe(1000.0)
        ->and($dados['descontos']['total'])->toBe(500.0)
        ->and($dados['liquida']['total'])->toBe(500.0)
        ->and($dados['despesas']['pessoal']['total'])->toBe(7000.0)
        ->and($dados['resultado']['total'])->toBe(-6500.0); // 500 - 7000
});

// ---------- Lembretes ----------

test('lembretes de vencimento sao enviados uma unica vez', function () {
    Notification::fake();
    Mail::fake();
    $empresa = tenant();
    $ids = setupFinanceiroF18($empresa);

    // responsável com conta do portal e e-mail na pessoa
    $pessoaResp = Pessoa::create(['nome' => 'Resp', 'email' => 'mae@exemplo.com', 'empresa_id' => $empresa->id]);
    $responsavel = Responsavel::create(['pessoa_id' => $pessoaResp->id, 'empresa_id' => $empresa->id]);
    $ids['aluno']->responsaveis()->attach($responsavel->id, [
        'tipo' => 'legal', 'principal' => true,
        'pode_retirar' => true, 'autoriza_contato' => true,
    ]);
    $mae = usuarioTenant($empresa, 'responsavel_legal');
    $responsavel->update(['user_id' => $mae->id]);

    // regras da régua: 3 dias antes e 2 dias após, ambas multicanal
    \App\Models\ReguaCobranca::create(['empresa_id' => $empresa->id, 'dias' => -3, 'canal_app' => true, 'canal_email' => true, 'ativo' => true]);
    \App\Models\ReguaCobranca::create(['empresa_id' => $empresa->id, 'dias' => 2, 'canal_app' => true, 'canal_email' => false, 'ativo' => true]);

    // mensalidade que vence em 3 dias
    $aVencer = mensalidadeFixture($empresa, $ids, [
        'competencia' => '2026-03', 'vencimento' => now()->addDays(3)->toDateString(),
    ]);
    // mensalidade vencida há 2 dias
    $vencida = mensalidadeFixture($empresa, $ids, [
        'competencia' => '2026-02', 'vencimento' => now()->subDays(2)->toDateString(),
    ]);

    $this->artisan('financeiro:lembrar-vencimentos')->assertSuccessful();

    // uma notificação in-app por mensalidade (uma regra casou com cada uma)
    Notification::assertSentTo($mae, AvisoSistemaNotification::class, 2);

    // e-mail só da regra -3 (a regra +2 está com canal de e-mail desligado)
    Mail::assertSent(\App\Mail\LembreteMensalidadeMail::class, function ($mail) {
        return $mail->hasTo('mae@exemplo.com');
    });

    // log garante unicidade
    expect(\App\Models\ReguaCobrancaEnvio::count())->toBe(2);

    // segunda execucao nao repete
    Notification::fake();
    Mail::fake();
    $this->artisan('financeiro:lembrar-vencimentos')->assertSuccessful();
    Notification::assertNothingSent();
    Mail::assertNothingSent();
});

// ---------- Renegociacao ----------

test('renegociacao cancela origens e cria parcelas com rateio correto', function () {
    $empresa = tenant();
    $ids = setupFinanceiroF18($empresa);

    $m1 = mensalidadeFixture($empresa, $ids, ['competencia' => '2026-01', 'valor' => 1000, 'vencimento' => '2026-01-10']);
    $m2 = mensalidadeFixture($empresa, $ids, ['competencia' => '2026-02', 'valor' => 1000, 'vencimento' => '2026-02-10']);
    $m3 = mensalidadeFixture($empresa, $ids, ['competencia' => '2026-03', 'valor' => 500, 'vencimento' => '2026-03-10']);

    $service = app(\App\Services\RenegociacaoService::class);
    $renegociacao = $service->renegociar($ids['aluno']->id, [
        'mensalidade_ids' => [$m1->id, $m2->id, $m3->id],
        'desconto' => 100,
        'acrescimo' => 50,
        'parcelas' => 3,
        'primeiro_vencimento' => '2026-04-10',
    ]);

    // total: 2500 - 100 + 50 = 2450 em 3x → base 816.67, residual abatido na 1ª (816.66)
    expect($renegociacao->valor_total)->toBe(2450.0)
        ->and($renegociacao->itensOrigem)->toHaveCount(3)
        ->and($renegociacao->itensNovos)->toHaveCount(3);

    foreach ([$m1, $m2, $m3] as $m) {
        expect($m->fresh()->status)->toBe('cancelada');
    }

    $novas = $renegociacao->itensNovos()->with('mensalidade')->get()->sortBy('mensalidade.vencimento')->values();
    expect((float) $novas[0]->mensalidade->valor)->toBe(816.66)
        ->and((float) $novas[1]->mensalidade->valor)->toBe(816.67)
        ->and($novas[0]->mensalidade->vencimento->toDateString())->toBe('2026-04-10')
        ->and($novas[2]->mensalidade->vencimento->toDateString())->toBe('2026-06-10');

    // soma das parcelas bate o total do acordo
    expect(round($novas->sum(fn ($i) => $i->mensalidade->valor), 2))->toBe(2450.0);
});

test('cancelamento do acordo restaura origens e bloqueia com parcela paga', function () {
    $empresa = tenant();
    $ids = setupFinanceiroF18($empresa);

    $m1 = mensalidadeFixture($empresa, $ids, ['competencia' => '2026-01', 'valor' => 800]);
    $service = app(\App\Services\RenegociacaoService::class);

    $renegociacao = $service->renegociar($ids['aluno']->id, [
        'mensalidade_ids' => [$m1->id],
        'parcelas' => 2,
        'primeiro_vencimento' => now()->addMonth()->toDateString(),
    ]);

    // paga uma parcela → cancelamento bloqueado
    $parcela = $renegociacao->itensNovos()->first()->mensalidade;
    $parcela->update(['status' => 'paga', 'data_pagamento' => now()->toDateString()]);

    try {
        $service->cancelar($renegociacao->fresh());
        $this->fail('Deveria ter bloqueado o cancelamento com parcela paga.');
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
        expect($e->getStatusCode())->toBe(422);
    }

    // desfaz o pagamento e cancela
    $parcela->update(['status' => 'pendente', 'data_pagamento' => null]);
    $service->cancelar($renegociacao->fresh());

    expect($renegociacao->fresh()->status)->toBe('cancelada')
        ->and($m1->fresh()->status)->toBe('pendente');

    foreach ($renegociacao->itensNovos()->with('mensalidade')->get() as $item) {
        expect($item->mensalidade->status)->toBe('cancelada');
    }
});

test('index de renegociacao filtra por nome do aluno e por status', function () {
    $empresa = tenant();
    $ids = setupFinanceiroF18($empresa);
    $user = usuarioTenant($empresa, 'financeiro');

    $m1 = mensalidadeFixture($empresa, $ids, ['competencia' => '2026-01', 'valor' => 800]);
    $service = app(\App\Services\RenegociacaoService::class);
    $renegociacao = $service->renegociar($ids['aluno']->id, [
        'mensalidade_ids' => [$m1->id],
        'parcelas' => 2,
        'primeiro_vencimento' => now()->addMonth()->toDateString(),
    ]);

    $nomeAluno = $ids['aluno']->pessoa->nome;

    // sem filtro: o acordo aparece
    $this->actingAs($user)->get(route('renegociacao.index'))
        ->assertOk()
        ->assertSee($nomeAluno);

    // filtro com nome inexistente: nao aparece
    $this->actingAs($user)->get(route('renegociacao.filtro', ['aluno_nome_like' => 'zzzinexistente']));
    $this->actingAs($user)->get(route('renegociacao.index'))
        ->assertOk()
        ->assertDontSee($nomeAluno);

    // filtro com o nome do aluno: aparece
    $this->actingAs($user)->get(route('renegociacao.removerFiltro'));
    $this->actingAs($user)->get(route('renegociacao.filtro', ['aluno_nome_like' => mb_substr($nomeAluno, 0, 6)]));
    $this->actingAs($user)->get(route('renegociacao.index'))
        ->assertOk()
        ->assertSee($nomeAluno);

    // filtro status cancelada: acordo ativo nao aparece
    $this->actingAs($user)->get(route('renegociacao.removerFiltro'));
    $this->actingAs($user)->get(route('renegociacao.filtro', ['status_where' => 'cancelada']));
    $this->actingAs($user)->get(route('renegociacao.index'))
        ->assertOk()
        ->assertDontSee($nomeAluno);

    // filtro status ativa: aparece
    $this->actingAs($user)->get(route('renegociacao.removerFiltro'));
    $this->actingAs($user)->get(route('renegociacao.filtro', ['status_where' => 'ativa']));
    $this->actingAs($user)->get(route('renegociacao.index'))
        ->assertOk()
        ->assertSee($nomeAluno);
});
