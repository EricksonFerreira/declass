<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Padronizacao de paths por tenant: move os arquivos gravados em
 * diretorios legados fora do prefixo empresas/{id}/ e atualiza as
 * referencias no banco. Idempotente — so processa rows cujo path
 * ainda esta no formato legado, e pula arquivo ausente no disco
 * (orfao, o comando storage:limpar-orfaos cuida dele).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->moverLivrosCapas();
        $this->moverEmprestimos();
        $this->moverEscolasLogo();
        $this->moverUsuariosFoto();
        $this->moverEmpresasLogo();
        $this->moverJustificativas();
        $this->moverEmpresaDocumentos();
        $this->moverAlunoDocumentos();
    }

    public function down(): void
    {
        // Os arquivos continuam servindo nos novos paths — nao ha
        // necessidade de reversao destrutiva.
    }

    /** livros/capas/x → empresas/{empresa_id}/biblioteca/capas/x (public) */
    private function moverLivrosCapas(): void
    {
        if (! Schema::hasTable('livros') || ! Schema::hasColumn('livros', 'capa_path')) {
            return;
        }

        foreach (DB::table('livros')->where('capa_path', 'like', 'livros/capas/%')->get(['id', 'empresa_id', 'capa_path']) as $row) {
            $novo = "empresas/{$row->empresa_id}/biblioteca/capas/".basename($row->capa_path);
            $this->moverArquivo('public', 'livros', $row->id, 'capa_path', $row->capa_path, $novo);
        }
    }

    /** emprestimos/{id}/x → empresas/{empresa_id}/emprestimos/{id}/x (public) */
    private function moverEmprestimos(): void
    {
        if (! Schema::hasTable('emprestimo_livro_anexos')) {
            return;
        }

        foreach (DB::table('emprestimo_livro_anexos')->where('arquivo_path', 'like', 'emprestimos/%')->get(['id', 'empresa_id', 'arquivo_path']) as $row) {
            $resto = preg_replace('#^emprestimos/#', '', $row->arquivo_path);
            $novo = "empresas/{$row->empresa_id}/emprestimos/{$resto}";
            $this->moverArquivo('public', 'emprestimo_livro_anexos', $row->id, 'arquivo_path', $row->arquivo_path, $novo);
        }
    }

    /** escolas/logo/x → empresas/{empresa_id}/escolas/logo/x (public) */
    private function moverEscolasLogo(): void
    {
        foreach (DB::table('escolas')->where('logo_path', 'like', 'escolas/logo/%')->get(['id', 'empresa_id', 'logo_path']) as $row) {
            $novo = "empresas/{$row->empresa_id}/escolas/logo/".basename($row->logo_path);
            $this->moverArquivo('public', 'escolas', $row->id, 'logo_path', $row->logo_path, $novo);
        }
    }

    /** usuarios/foto/x → empresas/{empresa_id}/usuarios/foto/x ou plataforma/ (public) */
    private function moverUsuariosFoto(): void
    {
        if (! Schema::hasColumn('users', 'foto_perfil')) {
            return;
        }

        foreach (DB::table('users')->where('foto_perfil', 'like', 'usuarios/foto/%')->get(['id', 'empresa_id', 'foto_perfil']) as $row) {
            $base = $row->empresa_id ? "empresas/{$row->empresa_id}/usuarios/foto" : 'plataforma/usuarios/foto';
            $novo = $base.'/'.basename($row->foto_perfil);
            $this->moverArquivo('public', 'users', $row->id, 'foto_perfil', $row->foto_perfil, $novo);
        }
    }

    /** empresas/logo/x → empresas/{id}/logo/x (public) */
    private function moverEmpresasLogo(): void
    {
        if (! Schema::hasColumn('empresas', 'logo_path')) {
            return;
        }

        foreach (DB::table('empresas')->where('logo_path', 'like', 'empresas/logo/%')->get(['id', 'logo_path']) as $row) {
            $novo = "empresas/{$row->id}/logo/".basename($row->logo_path);
            $this->moverArquivo('public', 'empresas', $row->id, 'logo_path', $row->logo_path, $novo);
        }
    }

    /** justificativas/{id}/x → empresas/{empresa_id}/justificativas/{id}/x (public) */
    private function moverJustificativas(): void
    {
        if (! Schema::hasTable('justificativas')) {
            return;
        }

        foreach (DB::table('justificativas')->whereNotNull('arquivo_path')->where('arquivo_path', 'like', 'justificativas/%')->get(['id', 'empresa_id', 'arquivo_path']) as $row) {
            $resto = preg_replace('#^justificativas/#', '', $row->arquivo_path);
            $novo = "empresas/{$row->empresa_id}/justificativas/{$resto}";
            $this->moverArquivo('public', 'justificativas', $row->id, 'arquivo_path', $row->arquivo_path, $novo);
        }
    }

    /** empresa_documentos/{empresaId}/x → empresas/{empresaId}/documentos-empresa/x (local) */
    private function moverEmpresaDocumentos(): void
    {
        if (! Schema::hasTable('empresa_documentos')) {
            return;
        }

        foreach (DB::table('empresa_documentos')->where('arquivo_path', 'like', 'empresa_documentos/%')->get(['id', 'empresa_id', 'arquivo_path']) as $row) {
            $novo = "empresas/{$row->empresa_id}/documentos-empresa/".basename($row->arquivo_path);
            $this->moverArquivo(null, 'empresa_documentos', $row->id, 'arquivo_path', $row->arquivo_path, $novo);
        }
    }

    /** aluno_documentos/{empresaId}/{alunoId}/x → empresas/{empresaId}/alunos/{alunoId}/documentos/x (local) */
    private function moverAlunoDocumentos(): void
    {
        if (! Schema::hasTable('aluno_documentos')) {
            return;
        }

        foreach (DB::table('aluno_documentos')->where('arquivo_path', 'like', 'aluno_documentos/%')->get(['id', 'aluno_id', 'arquivo_path']) as $row) {
            // Formato legado: aluno_documentos/{empresaId}/{alunoId}/{arquivo}
            $partes = explode('/', $row->arquivo_path);
            if (count($partes) < 4) {
                continue;
            }

            $empresaId = $partes[1];
            $novo = "empresas/{$empresaId}/alunos/{$row->aluno_id}/documentos/".basename($row->arquivo_path);
            $this->moverArquivo(null, 'aluno_documentos', $row->id, 'arquivo_path', $row->arquivo_path, $novo);
        }
    }

    /**
     * Move um arquivo e atualiza a referencia. Idempotente: se a
     * origem nao existe mas o destino sim, so corrige o banco; se
     * nenhum existe, pula (orfao). Falhas de move nao atualizam o
     * banco — na proxima rodada a migration tenta de novo.
     */
    private function moverArquivo(?string $disk, string $tabela, int $id, string $coluna, string $origem, string $destino): void
    {
        $storage = Storage::disk($disk);

        try {
            if ($storage->exists($origem)) {
                if (! $storage->exists($destino)) {
                    if (! $storage->move($origem, $destino)) {
                        Log::warning("Migracao paths tenant: falha ao mover {$origem}");

                        return;
                    }
                } else {
                    // Destino ja existe (rodada anterior parcial):
                    // descarta a duplicata da origem.
                    $storage->delete($origem);
                }

                DB::table($tabela)->where('id', $id)->update([$coluna => $destino]);
            } elseif ($storage->exists($destino)) {
                DB::table($tabela)->where('id', $id)->update([$coluna => $destino]);
            }
        } catch (\Throwable $e) {
            Log::warning("Migracao paths tenant: erro em {$tabela}#{$id}: ".$e->getMessage());
        }
    }
};
