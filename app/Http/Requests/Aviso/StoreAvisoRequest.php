<?php

namespace App\Http\Requests\Aviso;

use App\Models\Aviso;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAvisoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'escola_id' => [
                'required', 'integer',
                TenantRule::exists('escolas', 'id'),
            ],
            'turma_id' => [
                'nullable', 'integer',
                TenantRule::exists('turmas', 'id'),
            ],
            'turma_ids' => ['nullable', 'array'],
            'turma_ids.*' => [
                'integer',
                TenantRule::exists('turmas', 'id'),
            ],
            'titulo' => ['required', 'string', 'max:160'],
            'mensagem' => ['required', 'string', 'max:5000'],
            'tipo' => ['nullable', Rule::in(array_keys(Aviso::TIPOS))],
            'destino' => ['nullable', Rule::in(array_keys(Aviso::DESTINOS))],
            'data_publicacao' => ['required', 'date'],
            'ativo' => ['nullable', Rule::in(['S', 'N'])],
        ];
    }
}
