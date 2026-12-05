<?php

namespace App\Http\Requests\Turma;

use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;

class ReplicarOrganizacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'turma_origem_id' => [
                'required', 'integer',
                TenantRule::exists('turmas', 'id'),
            ],
            'turmas_destino' => ['required', 'array', 'min:1'],
            'turmas_destino.*' => [
                'integer', 'different:turma_origem_id',
                TenantRule::exists('turmas', 'id'),
            ],
            'incluir_professores' => ['nullable', 'boolean'],
        ];
    }
}
