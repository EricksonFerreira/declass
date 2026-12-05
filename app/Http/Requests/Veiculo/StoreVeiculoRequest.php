<?php

namespace App\Http\Requests\Veiculo;

use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVeiculoRequest extends FormRequest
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
            'placa' => ['required', 'string', 'max:12'],
            'modelo' => ['required', 'string', 'max:60'],
            'ano' => ['nullable', 'integer', 'min:1980', 'max:2100'],
            'capacidade' => ['nullable', 'integer', 'min:1', 'max:100'],
            'motorista_nome' => ['nullable', 'string', 'max:100'],
            'motorista_telefone' => ['nullable', 'string', 'max:20'],
            'ativo' => ['nullable', Rule::in(['S', 'N'])],
        ];
    }
}
