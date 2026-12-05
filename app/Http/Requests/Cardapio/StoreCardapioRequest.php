<?php

namespace App\Http\Requests\Cardapio;

use App\Models\Cardapio;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCardapioRequest extends FormRequest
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
            'data' => ['required', 'date'],
            'tipo' => ['required', 'string', Rule::in(array_keys(Cardapio::TIPOS))],
            'descricao' => ['required', 'string', 'max:4000'],
            'restricoes_alimentares' => ['nullable', 'string', 'max:500'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            'ativo' => ['nullable', Rule::in(['S', 'N'])],
        ];
    }
}
