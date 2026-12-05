<?php

namespace App\Http\Requests\ContaReceber;

use App\Models\ContaReceber;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContaReceberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'escola_id' => [
                'nullable', 'integer',
                TenantRule::exists('escolas', 'id'),
            ],
            'aluno_id' => [
                'nullable', 'integer',
                TenantRule::exists('alunos', 'id'),
            ],
            'descricao' => ['required', 'string', 'max:255'],
            'categoria' => ['required', 'string', Rule::in(array_keys(ContaReceber::CATEGORIAS))],
            'valor' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'data_vencimento' => ['required', 'date'],
            'forma_recebimento' => ['nullable', 'string', Rule::in(array_keys(ContaReceber::FORMAS_RECEBIMENTO))],
            'observacoes' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
