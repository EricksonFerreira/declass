<?php

namespace App\Http\Requests\EmprestimoLivro;

use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEmprestimoLivroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'aluno_id' => [
                'required', 'integer',
                TenantRule::exists('alunos', 'id'),
            ],
            'livro_id' => [
                'required', 'integer',
                TenantRule::exists('livros', 'id'),
            ],
            'data_emprestimo' => ['required', 'date'],
            'data_devolucao_prevista' => ['required', 'date', 'after_or_equal:data_emprestimo'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
