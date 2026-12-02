<?php

namespace App\Services;

use App\Models\EmprestimoLivro;
use App\Models\Livro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmprestimoLivroService extends AbstractBaseService
{
    protected Model $model;

    public function __construct(EmprestimoLivro $emprestimo)
    {
        $this->model = $emprestimo;
    }

    public function setModel(Model $model): void
    {
        if (! $model instanceof EmprestimoLivro) {
            throw new \InvalidArgumentException('Modelo esperado App\\Models\\EmprestimoLivro');
        }
        $this->model = $model;
    }

    public function getModel(): Model
    {
        return $this->model;
    }

    public function create(array $data)
    {
        $this->ensureEmpresaSelectedForWrite();

        $livroId = (int) ($data['livro_id'] ?? 0);
        $livro = Livro::query()->whereKey($livroId)->first();
        if (! $livro || ! $this->pertenceAoTenant('livros', $livroId)) {
            throw ValidationException::withMessages(['livro_id' => 'Livro não encontrado.']);
        }
        if (! $livro->estaAtivo()) {
            throw ValidationException::withMessages(['livro_id' => 'Livro inativo não pode ser emprestado.']);
        }

        $alunoId = (int) ($data['aluno_id'] ?? 0);
        if (! $this->pertenceAoTenant('alunos', $alunoId)) {
            throw ValidationException::withMessages(['aluno_id' => 'Aluno não encontrado.']);
        }

        $jaEmprestado = EmprestimoLivro::query()
            ->where('aluno_id', $alunoId)
            ->where('livro_id', $livroId)
            ->where('status', 'ativo')
            ->exists();
        if ($jaEmprestado) {
            throw ValidationException::withMessages(['livro_id' => 'Este aluno já possui este livro emprestado.']);
        }

        // O emprestimo e de uma copia fisica: usa o exemplar
        // informado ou pega o primeiro disponivel do titulo.
        $exemplarId = (int) ($data['exemplar_id'] ?? 0);
        if ($exemplarId) {
            $exemplar = \App\Models\LivroExemplar::query()
                ->whereKey($exemplarId)->where('livro_id', $livroId)->first();
            if (! $exemplar) {
                throw ValidationException::withMessages(['exemplar_id' => 'Exemplar não pertence a este livro.']);
            }
            if (! $exemplar->estaDisponivel()) {
                throw ValidationException::withMessages(['exemplar_id' => 'Este exemplar não está disponível ('.$exemplar->situacao_label.').']);
            }
        } else {
            $exemplar = $livro->exemplaresDisponiveis()->orderBy('id')->first();
        }

        if (! $exemplar) {
            throw ValidationException::withMessages(['livro_id' => 'Todos os exemplares estão emprestados ou indisponíveis.']);
        }

        $data['exemplar_id'] = $exemplar->id;

        return DB::transaction(function () use ($data, $exemplar) {
            $emprestimo = parent::create($data);
            $exemplar->update(['situacao' => 'emprestado']);

            return $emprestimo;
        });
    }

    /**
     * Baixa do emprestimo: marca devolvido com a data atual.
     * Retorna false quando ja estava devolvido.
     */
    public function devolver($id, array $dados = [], array $fotos = [])
    {
        $this->ensureEmpresaSelectedForWrite();
        $item = $this->applyEmpresaScope($this->model->newQuery())->find($id);
        if (! $item) {
            return null;
        }
        if ($item->estaDevolvido()) {
            return false;
        }

        $item->update([
            'status' => 'devolvido',
            'data_devolucao' => now()->toDateString(),
            'observacoes' => $dados['observacoes'] ?? $item->observacoes,
        ]);

        // A copia fisica volta a circular.
        if ($item->exemplar_id) {
            \App\Models\LivroExemplar::query()->whereKey($item->exemplar_id)
                ->update(['situacao' => 'disponivel']);
        }

        // Fotos de avaria enviadas na devolucao ficam ligadas
        // ao emprestimo (e, por ele, ao livro e ao aluno).
        foreach ($fotos as $foto) {
            if (! $foto instanceof \Illuminate\Http\UploadedFile || ! $foto->isValid()) {
                continue;
            }

            $path = \App\Support\UploadStorage::putImage(
                $foto,
                "empresas/{$item->empresa_id}/emprestimos/{$item->id}",
                null,
                'public'
            );
            $item->anexos()->create([
                'empresa_id' => $item->empresa_id,
                'arquivo_path' => $path,
                'nome_original' => $foto->getClientOriginalName(),
            ]);
        }

        return $item;
    }

    /**
     * Excluir so emprestimos ainda nao devolvidos — devolvidos
     * ficam como historico de circulacao.
     */
    public function delete($id)
    {
        $this->ensureEmpresaSelectedForWrite();
        $item = $this->applyEmpresaScope($this->model->newQuery())->find($id);
        if (! $item) {
            return false;
        }
        if ($item->estaDevolvido()) {
            return false;
        }

        if ($item->exemplar_id) {
            \App\Models\LivroExemplar::query()->whereKey($item->exemplar_id)
                ->update(['situacao' => 'disponivel']);
        }

        return $item->delete();
    }

    private function pertenceAoTenant(string $tabela, int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $query = DB::table($tabela)->where('id', $id);
        $empresaId = $this->currentEmpresaId();
        if ($empresaId !== null) {
            $query->where('empresa_id', $empresaId);
        }

        return $query->exists();
    }
}
