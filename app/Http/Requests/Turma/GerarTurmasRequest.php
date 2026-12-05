<?php

namespace App\Http\Requests\Turma;

use App\Models\Turma;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GerarTurmasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // "A, B, C" ou "1, 2, 3" -> array de sufixos para os nomes.
        if (is_string($this->input('sufixos'))) {
            $sufixos = collect(explode(',', $this->input('sufixos')))
                ->map(fn ($s) => trim($s))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $this->merge(['sufixos' => $sufixos]);
        }
    }

    public function rules(): array
    {

        return [
            'ano_letivo_id' => [
                'required', 'integer',
                TenantRule::exists('anos_letivos', 'id'),
            ],
            'etapas' => ['required', 'array', 'min:1'],
            'etapas.*' => [
                'integer',
                TenantRule::exists('etapas', 'id'),
            ],
            'sufixos' => ['required', 'array', 'min:1', 'max:26'],
            'sufixos.*' => ['string', 'max:10'],
            'turnos' => ['nullable', 'array'],
            'turnos.*' => [Rule::in(array_keys(Turma::TURNOS))],
            'sala' => ['nullable', 'string', 'max:40'],
            'capacidade_maxima' => ['nullable', 'integer', 'min:1', 'max:500'],
            'ativo' => ['nullable', Rule::in(['S', 'N'])],
        ];
    }
}
