<?php

require_once __DIR__.'/../Fase3/PortalTest.php';

function diarioDeAula($empresa, array $ids): int
{
    return DB::table('diarios')->insertGetId([
        'empresa_id' => $empresa->id,
        'turma_id' => $ids['turma']->id,
        'disciplina_id' => $ids['disciplina']->id,
        'user_id' => $ids['professor_user_id'] ?? usuarioTenant($empresa, 'professor')->id,
        'data' => '2026-03-10',
        'conteudo' => 'Aula de equações',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

test('tela de frequencia carrega infraestrutura offline', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $professor = usuarioTenant($empresa, 'professor');

    // vincula professor a turma/disciplina
    DB::table('atribuicoes')->insert([
        'empresa_id' => $empresa->id, 'escola_id' => $ids['escola']->id,
        'turma_id' => $ids['turma']->id, 'disciplina_id' => $ids['disciplina']->id,
        'user_id' => $professor->id, 'papel' => 'titular', 'ativo' => 'S',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $diarioId = diarioDeAula($empresa, $ids + ['professor_user_id' => $professor->id]);

    $this->actingAs($professor)
        ->get(route('diario.frequencia', $diarioId))
        ->assertOk()
        ->assertSee('data-chamada-offline', false)
        ->assertSee('chamada-offline.js', false)
        ->assertSee('data-chamada-key="diario-'.$diarioId.'"', false);
});

test('endpoint de frequencia aceita reenvio idempotente (mesmo payload duas vezes)', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $professor = usuarioTenant($empresa, 'professor');

    DB::table('atribuicoes')->insert([
        'empresa_id' => $empresa->id, 'escola_id' => $ids['escola']->id,
        'turma_id' => $ids['turma']->id, 'disciplina_id' => $ids['disciplina']->id,
        'user_id' => $professor->id, 'papel' => 'titular', 'ativo' => 'S',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $diarioId = diarioDeAula($empresa, $ids + ['professor_user_id' => $professor->id]);

    $payload = [
        'frequencias' => [
            ['matricula_id' => $ids['matricula']->id, 'status' => 'presente'],
        ],
    ];

    // o retry do modo offline manda o mesmo payload de novo — nao pode duplicar nem falhar
    $this->actingAs($professor)->put(route('diario.frequencia.salvar', $diarioId), $payload);
    $this->actingAs($professor)->put(route('diario.frequencia.salvar', $diarioId), $payload);

    $total = DB::table('frequencias')
        ->where('matricula_id', $ids['matricula']->id)
        ->count();

    expect($total)->toBe(1);
});

test('script offline existe no public com a mecanica completa', function () {
    $arquivo = public_path('js/chamada-offline.js');
    expect(file_exists($arquivo))->toBeTrue();

    $js = file_get_contents($arquivo);
    // mecanica essencial: rascunho local, retry em online e envio fetch
    expect($js)->toContain('localStorage');
    expect($js)->toContain("addEventListener('online'");
    expect($js)->toContain('fetch(ACAO');
});
