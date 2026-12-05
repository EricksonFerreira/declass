<?php

namespace App\Http\Requests\TransporteAluno;

use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransporteAlunoRequest extends FormRequest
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
            'rota_id' => [
                'required', 'integer',
                TenantRule::exists('rotas_transporte', 'id'),
            ],
            'parada_id' => [
                'nullable', 'integer',
                TenantRule::exists('paradas_transporte', 'id'),
            ],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            'ativo' => ['nullable', Rule::in(['S', 'N'])],
        ];
    }
}
