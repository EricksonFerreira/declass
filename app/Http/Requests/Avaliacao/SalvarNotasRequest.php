<?php

namespace App\Http\Requests\Avaliacao;

use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Lancamento de notas em lote para uma avaliacao.
 * nota NULL/ausente = nao lancada (limpa registro existente).
 */
class SalvarNotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'notas' => ['present', 'array'],
            'notas.*.matricula_id' => [
                'required', 'integer',
                TenantRule::exists('matriculas', 'id'),
            ],
            'notas.*.nota' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'notas.*.observacao' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
