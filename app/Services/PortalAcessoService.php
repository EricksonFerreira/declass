<?php

namespace App\Services;

use App\Models\Aluno;
use App\Models\Responsavel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Garante usuarios de acesso ao portal para aluno e responsaveis.
 *
 * Regras:
 * - reaproveita usuario existente pelo e-mail (mesma pessoa/familia);
 * - sem e-mail real, usa placeholder estavel `portal+{tipo}{pessoa_id}@declass.local`
 *   (users.email e NOT NULL e unico — o login pode ser feito por ele ou
 *   pelo campo `usuario`, que recebe o numero de identificacao quando ha);
 * - senha aleatoria com troca obrigatoria: o primeiro acesso e pelo fluxo
 *   "esqueci a senha" (quando ha e-mail real) ou reset manual pela escola.
 */
class PortalAcessoService
{
    /** Cria (se necessario) e vincula o usuario do aluno e dos responsaveis. */
    public function garantirAcessoDoAlunoEResponsaveis(Aluno $aluno): void
    {
        $this->garantirAcessoDoAluno($aluno);

        foreach ($aluno->responsaveis as $responsavel) {
            $this->garantirAcessoDoResponsavel($responsavel);
        }
    }

    public function garantirAcessoDoAluno(Aluno $aluno): ?User
    {
        if ($aluno->user_id) {
            return $aluno->user;
        }

        $pessoa = $aluno->pessoa;
        if (! $pessoa) {
            return null;
        }

        $user = $this->criarOuReusarUsuarioPortal(
            nome: (string) $pessoa->nome,
            email: $pessoa->email,
            roleNome: User::ROLE_ALUNO,
            empresaId: (int) $aluno->empresa_id,
            tipoPlaceholder: 'aluno',
            pessoaId: (int) $pessoa->id,
        );

        if ($user) {
            $aluno->user_id = $user->id;
            $aluno->save();
        }

        return $user;
    }

    public function garantirAcessoDoResponsavel(Responsavel $responsavel): ?User
    {
        if ($responsavel->user_id) {
            return $responsavel->user;
        }

        $pessoa = $responsavel->pessoa;
        if (! $pessoa) {
            return null;
        }

        $user = $this->criarOuReusarUsuarioPortal(
            nome: (string) $pessoa->nome,
            email: $pessoa->email,
            roleNome: 'responsavel_legal',
            empresaId: (int) $responsavel->empresa_id,
            tipoPlaceholder: 'resp',
            pessoaId: (int) $pessoa->id,
        );

        if ($user) {
            $responsavel->user_id = $user->id;
            $responsavel->save();
        }

        return $user;
    }

    private function criarOuReusarUsuarioPortal(
        string $nome,
        ?string $email,
        string $roleNome,
        int $empresaId,
        string $tipoPlaceholder,
        int $pessoaId,
    ): ?User {
        if (! $empresaId) {
            return null;
        }

        $emailReal = is_string($email) && trim($email) !== '' && str_contains($email, '@');
        $emailFinal = $emailReal ? strtolower(trim((string) $email)) : "portal+{$tipoPlaceholder}{$pessoaId}@declass.local";

        $roleId = DB::table('roles')
            ->where('empresa_id', $empresaId)
            ->where('guard_name', 'web')
            ->where('name', $roleNome)
            ->value('id');

        $existente = $emailReal ? User::query()->where('email', $emailFinal)->first() : null;
        if ($existente) {
            return $existente;
        }

        $user = User::query()->create([
            'name' => $nome,
            'nome' => $nome,
            'email' => $emailFinal,
            'password' => Hash::make(Str::random(16)),
            'forcar_troca_senha' => true,
            'empresa_id' => $empresaId,
            'role_id' => $roleId,
            'ativo' => true,
        ]);

        // nao fillable no model — gravado direto (portal nao passa por verify-email)
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }
}
