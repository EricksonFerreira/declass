<?php

namespace App\Http\Requests\Diario;

use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDiarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'turma_id' => [
                'required', 'integer',
                TenantRule::exists('turmas', 'id'),
            ],
            'disciplina_id' => [
                'required', 'integer',
                TenantRule::exists('disciplinas', 'id'),
            ],
            'data' => ['required', 'date'],
            'conteudo' => ['required', 'string', 'max:10000'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
