<?php

use App\Models\Aluno;
use App\Models\AnoLetivo;
use App\Models\Escola;
use App\Models\Etapa;
use App\Models\Responsavel;
use App\Models\SolicitacaoMatricula;
use App\Models\Turma;
use App\Models\User;
use App\Support\EmpresaContext;

/**
 * Ao matricular (aprovacao de solicitacao ou matricula direta), o aluno
 * e os responsaveis devem ganhar usuario de acesso ao portal — vinculados
 * em alunos.user_id / responsaveis.user_id.
 */
function setupMatriculaPortal($empresa): array
{
    app(EmpresaContext::class)->setEmpresaId($empresa->id);

    $escola = Escola::create(['nome' => 'Escola Portal', 'empresa_id' => $empresa->id]);
    $anoLetivo = AnoLetivo::create(['escola_id' => $escola->id, 'ano' => 2026, 'empresa_id' => $empresa->id]);
    $etapa = Etapa::create(['nome' => 'Fundamental', 'segmento' => 'fundamental', 'empresa_id' => $empresa->id]);
    $turma = Turma::create([
        'escola_id' => $escola->id, 'ano_letivo_id' => $anoLetivo->id,
        'etapa_id' => $etapa->id, 'nome' => '1º Ano A', 'turno' => 'matutino',
        'empresa_id' => $empresa->id,
    ]);

    return compact('escola', 'anoLetivo', 'etapa', 'turma');
}

test('aprovacao de solicitacao cria usuarios do aluno e do responsavel', function () {
    $empresa = tenant();
    $ids = setupMatriculaPortal($empresa);
    $secretaria = usuarioTenant($empresa, 'secretario');

    $this->actingAs($secretaria)
        ->post(route('solicitacao_matricula.store'), [
            'escola_id' => $ids['escola']->id,
            'ano_letivo_id' => $ids['anoLetivo']->id,
            'etapa_id' => $ids['etapa']->id,
            'nome_aluno' => 'Pedro Portal',
            'data_nascimento_aluno' => '2019-05-10',
            'sexo_aluno' => 'masculino',
            'nome_responsavel' => 'Maria Portal',
            'parentesco' => 'mae',
            'telefone_responsavel' => '11999990000',
            'email_responsavel' => 'maria.portal@teste.com',
        ])
        ->assertRedirect();

    $solicitacao = SolicitacaoMatricula::first();

    $this->actingAs($secretaria)
        ->post(route('solicitacao_matricula.aprovar', $solicitacao->id), [
            'turma_id' => $ids['turma']->id,
        ]);

    $solicitacao->refresh();
    expect($solicitacao->status)->toBe('aprovada');

    $aluno = Aluno::find($solicitacao->aluno_id);
    expect($aluno->user_id)->not->toBeNull('aluno ficou sem usuario de portal');

    $userAluno = User::find($aluno->user_id);
    expect($userAluno)->not->toBeNull()
        ->and($userAluno->empresa_id)->toBe($empresa->id);

    $responsavel = Responsavel::find($solicitacao->responsavel_id);
    expect($responsavel->user_id)->not->toBeNull('responsavel ficou sem usuario de portal');

    $userResp = User::find($responsavel->user_id);
    expect($userResp)->not->toBeNull()
        ->and($userResp->email)->toBe('maria.portal@teste.com')
        ->and($userResp->empresa_id)->toBe($empresa->id);
});
