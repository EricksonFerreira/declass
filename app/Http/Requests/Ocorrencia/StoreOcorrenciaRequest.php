<?php

namespace App\Http\Requests\Ocorrencia;

use App\Models\Ocorrencia;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOcorrenciaRequest extends FormRequest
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
            'escola_id' => [
                'required', 'integer',
                TenantRule::exists('escolas', 'id'),
            ],
            'data' => ['required', 'date'],
            'tipo' => ['required', 'string', Rule::in(array_keys(Ocorrencia::TIPOS))],
            'gravidade' => ['nullable', 'string', Rule::in(array_keys(Ocorrencia::GRAVIDADES))],
            'local' => ['nullable', 'string', 'max:100'],
            'descricao' => ['required', 'string', 'max:4000'],
            'medida_adotada' => ['nullable', 'string', 'max:2000'],
            'notifica_responsavel' => ['nullable', 'boolean'],
            'ativo' => ['nullable', Rule::in(['S', 'N'])],
        ];
    }
}
