<?php

namespace App\Http\Requests\Avaliacao;

use App\Models\Avaliacao;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAvaliacaoRequest extends FormRequest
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
            'tipo' => ['required', Rule::in(array_keys(Avaliacao::TIPOS))],
            // Vazio = nome gerado automaticamente ("Avaliação de X no Y").
            'nome' => ['nullable', 'string', 'max:150'],
            'periodo' => ['nullable', 'string', 'max:30'],
            'periodo_letivo_id' => [
                'nullable', 'integer',
                TenantRule::exists('periodos_letivos', 'id'),
            ],
            'data' => ['nullable', 'date'],
            'nota_maxima' => ['required', 'numeric', 'min:0.1', 'max:1000'],
            'descricao' => ['nullable', 'string', 'max:10000'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
