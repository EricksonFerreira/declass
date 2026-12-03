<?php

use App\Models\Curso;
use App\Models\CursoProgresso;

require_once __DIR__.'/../Fase3/PortalTest.php';

function cursoComAula($empresa, $turma): array
{
    $curso = Curso::create([
        'empresa_id' => $empresa->id,
        'nome' => 'Reforço de Matemática',
        'descricao' => 'Trilha de revisão',
        'ativo' => true,
    ]);
    $aula = $curso->aulas()->create([
        'empresa_id' => $empresa->id,
        'titulo' => 'Aula 1 — Números',
        'video_url' => 'https://www.youtube.com/watch?v=abc123',
        'ordem' => 1,
    ]);
    $curso->turmas()->sync([$turma->id]);

    return [$curso, $aula];
}

test('equipe cria curso com aula e atribui turma', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    $this->actingAs($user)->post(route('curso.store'), ['nome' => 'Inglês Básico']);
    $curso = Curso::withoutGlobalScopes()->first();
    expect($curso)->not->toBeNull();

    $this->actingAs($user)->post(route('curso.aulas.store', $curso), [
        'titulo' => 'Aula inicial',
        'video_url' => 'https://youtu.be/abc123',
    ]);
    expect($curso->aulas()->count())->toBe(1);

    $this->actingAs($user)->post(route('curso.turmas.sync', $curso), ['turmas' => [$ids['turma']->id]]);
    expect($curso->turmas()->count())->toBe(1);
});

test('aluno ve o curso da sua turma no portal', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    [$curso] = cursoComAula($empresa, $ids['turma']);

    $userAluno = usuarioTenant($empresa, 'aluno');
    $ids['aluno']->update(['user_id' => $userAluno->id]);

    $this->actingAs($userAluno)
        ->get(route('portal.cursos'))
        ->assertOk()
        ->assertSee('Reforço de Matemática');
});

test('aluno conclui aula e progresso e registrado', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    [$curso, $aula] = cursoComAula($empresa, $ids['turma']);

    $userAluno = usuarioTenant($empresa, 'aluno');
    $ids['aluno']->update(['user_id' => $userAluno->id]);

    $this->actingAs($userAluno)
        ->get(route('portal.cursos.show', ['curso' => $curso, 'aluno' => $ids['aluno']]))
        ->assertOk()
        ->assertSee('Aula 1 — Números')
        ->assertSee('youtube.com/embed/abc123');

    $this->actingAs($userAluno)
        ->post(route('portal.cursos.concluir', ['aula' => $aula, 'aluno' => $ids['aluno']]));

    expect(CursoProgresso::withoutGlobalScopes()->count())->toBe(1)
        ->and($curso->progressoPara($ids['aluno']))->toBe(100);
});

test('aluno sem o curso na turma nao acessa o player', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $outroSetup = setupPortal($empresa); // segunda turma/aluno
    [$curso] = cursoComAula($empresa, $ids['turma']); // curso so na primeira turma

    $userAluno = usuarioTenant($empresa, 'aluno');
    $outroSetup['aluno']->update(['user_id' => $userAluno->id]);

    $this->actingAs($userAluno)
        ->get(route('portal.cursos.show', ['curso' => $curso, 'aluno' => $outroSetup['aluno']]))
        ->assertForbidden();
});

test('embed do youtube e derivado de links comuns', function () {
    $empresa = tenant();
    $curso = Curso::create(['empresa_id' => $empresa->id, 'nome' => 'X', 'ativo' => true]);
    $aula = $curso->aulas()->create([
        'empresa_id' => $empresa->id, 'titulo' => 'A', 'video_url' => 'https://youtu.be/xyz789', 'ordem' => 1,
    ]);

    expect($aula->embed_url)->toBe('https://www.youtube.com/embed/xyz789');
});

test('filtro de curso por nome e visibilidade funciona', function () {
    $empresa = tenant();
    $ids = setupPortal($empresa);
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    Curso::create(['empresa_id' => $empresa->id, 'nome' => 'Reforço de Matemática', 'ativo' => true]);
    Curso::create(['empresa_id' => $empresa->id, 'nome' => 'Clube de Leitura', 'ativo' => true]);

    // filtro por nome contem
    $this->actingAs($user)->get(route('curso.filtro', ['nome_like' => 'Matemática']));
    $this->actingAs($user)->get(route('curso.index'))
        ->assertSee('Reforço de Matemática')
        ->assertDontSee('Clube de Leitura');

    // filtro sem turma — os dois criados aqui nao tem turma vinculada
    $this->actingAs($user)->get(route('curso.removerFiltro', ['atributo' => 'nome']));
    $this->actingAs($user)->get(route('curso.filtro', ['visibilidade_where' => 'sem_turma']));
    $this->actingAs($user)->get(route('curso.index'))
        ->assertSee('Clube de Leitura');

    // filtro com turma — nenhum dos dois tem turma: lista vazia
    $this->actingAs($user)->get(route('curso.removerFiltro', ['atributo' => 'visibilidade']));
    $this->actingAs($user)->get(route('curso.filtro', ['visibilidade_where' => 'com_turma']));
    $this->actingAs($user)->get(route('curso.index'))
        ->assertDontSee('Reforço de Matemática')
        ->assertDontSee('Clube de Leitura');
});

test('tela de criacao de curso renderiza e adicionar redireciona a trilha', function () {
    $empresa = tenant();
    setupPortal($empresa);
    $user = usuarioTenant($empresa, 'coordenador_pedagogico');

    $this->actingAs($user)->get(route('curso.create'))->assertOk();

    $response = $this->actingAs($user)->post(route('curso.store'), [
        'nome' => 'Curso de Redação',
        'descricao' => 'Trilha de escrita',
    ]);

    $curso = Curso::withoutGlobalScopes()->where('nome', 'Curso de Redação')->first();
    expect($curso)->not->toBeNull();
    $response->assertRedirect(route('curso.show', $curso));
});
