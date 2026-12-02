<?php

use App\Models\Atribuicao;
use App\Models\Horario;
use App\Models\HorarioTurma;
use App\Services\GeradorGradeService;

require_once __DIR__.'/../Fase3/PortalTest.php';

function matrizSemanal($empresa, $escola, $turma): Horario
{
    $matriz = Horario::create([
        'empresa_id' => $empresa->id, 'escola_id' => $escola->id,
        'turno' => 'matutino', 'nome' => 'Matriz manhã', 'ativo' => 'S',
    ]);
    // 5 dias x 5 aulas = 25 slots
    for ($dia = 1; $dia <= 5; $dia++) {
        for ($ordem = 1; $ordem <= 5; $ordem++) {
            $matriz->slots()->create([
                'empresa_id' => $empresa->id, 'escola_id' => $escola->id,
                'turno' => 'matutino', 'dia_semana' => $dia, 'ordem' => $ordem,
                'hora_inicio' => sprintf('%02d:00', 6 + $ordem), 'hora_fim' => sprintf('%02d:45', 6 + $ordem),
            ]);
        }
    }
    $turma->update(['horario_id' => $matriz->id]);

    return $matriz;
}

test('solver distribui carga horaria pelos slots da matriz', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    matrizSemanal($empresa, $ids['escola'], $ids['turma']);

    // matematica 5x/semana ja existe no setup (turma_disciplina carga 5)
    $resumo = (new GeradorGradeService(new App\Services\TurmaGradeService))->gerar($ids['turma']);

    expect($resumo['colocadas'])->toBe(5);
    expect(HorarioTurma::withoutGlobalScopes()->where('turma_id', $ids['turma']->id)->count())->toBe(5);
});

test('solver espalha aulas da mesma disciplina em dias diferentes', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    matrizSemanal($empresa, $ids['escola'], $ids['turma']);

    (new GeradorGradeService(new App\Services\TurmaGradeService))->gerar($ids['turma']);

    $dias = HorarioTurma::withoutGlobalScopes()->where('turma_id', $ids['turma']->id)->pluck('dia_semana');
    // 5 aulas em 5 dias diferentes — nenhum dia repetido
    expect($dias->unique()->count())->toBe(5);
});

test('solver preserva aulas posicionadas manualmente e completa o restante', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    matrizSemanal($empresa, $ids['escola'], $ids['turma']);

    // posiciona 2 aulas manualmente
    foreach ([[1, 1], [2, 1]] as [$dia, $ordem]) {
        HorarioTurma::create([
            'empresa_id' => $empresa->id, 'escola_id' => $ids['escola']->id,
            'turma_id' => $ids['turma']->id, 'dia_semana' => $dia, 'ordem' => $ordem,
            'disciplina_id' => $ids['disciplina']->id,
        ]);
    }

    $resumo = (new GeradorGradeService(new App\Services\TurmaGradeService))->gerar($ids['turma']);

    expect($resumo['colocadas'])->toBe(3); // 5 total - 2 ja posicionadas
    expect(HorarioTurma::withoutGlobalScopes()->where('turma_id', $ids['turma']->id)->count())->toBe(5);
});

test('solver respeita conflito de professor entre turmas', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $ids2 = setupPortal($empresa);
    matrizSemanal($empresa, $ids['escola'], $ids['turma']);
    // segunda turma usa a MESMA matriz (slots compartilhados por escola+turno via horario_id proprio)
    $ids2['turma']->update(['horario_id' => $ids['turma']->horario_id]);

    $professor = usuarioTenant($empresa, 'professor');
    foreach ([$ids, $ids2] as $setup) {
        Atribuicao::create([
            'empresa_id' => $empresa->id, 'escola_id' => $setup['escola']->id,
            'turma_id' => $setup['turma']->id, 'disciplina_id' => $setup['disciplina']->id,
            'user_id' => $professor->id, 'papel' => 'titular', 'ativo' => 'S',
        ]);
    }

    $gerador = new GeradorGradeService(new App\Services\TurmaGradeService);
    $gerador->gerar($ids['turma']);
    $gerador->gerar($ids2['turma']);

    // nenhum slot compartilhado pelo professor nas duas turmas
    $aulas = HorarioTurma::withoutGlobalScopes()
        ->whereIn('turma_id', [$ids['turma']->id, $ids2['turma']->id])
        ->where('user_id', $professor->id)
        ->get();
    $chaves = $aulas->map(fn ($a) => $a->dia_semana.'-'.$a->ordem);
    expect($chaves->unique()->count())->toBe($chaves->count());
});

test('solver reporta pendencias quando a matriz e menor que a carga', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);

    // matriz minuscula: 2 slots apenas
    $matriz = Horario::create([
        'empresa_id' => $empresa->id, 'escola_id' => $ids['escola']->id,
        'turno' => 'matutino', 'nome' => 'Mini', 'ativo' => 'S',
    ]);
    foreach ([[1, 1], [1, 2]] as [$dia, $ordem]) {
        $matriz->slots()->create([
            'empresa_id' => $empresa->id, 'escola_id' => $ids['escola']->id,
            'turno' => 'matutino', 'dia_semana' => $dia, 'ordem' => $ordem,
            'hora_inicio' => '07:00', 'hora_fim' => '07:45',
        ]);
    }
    $ids['turma']->update(['horario_id' => $matriz->id]);

    $resumo = (new GeradorGradeService(new App\Services\TurmaGradeService))->gerar($ids['turma']);

    expect($resumo['colocadas'])->toBe(2);
    expect(array_sum($resumo['pendentes']))->toBe(3); // 5 - 2
});

test('endpoint gera grade da turma e redireciona com resumo', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    matrizSemanal($empresa, $ids['escola'], $ids['turma']);
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    $this->actingAs($user)
        ->post(route('horarios.gerar', $ids['turma']))
        ->assertRedirect();

    expect(HorarioTurma::withoutGlobalScopes()->where('turma_id', $ids['turma']->id)->count())->toBe(5);
});
