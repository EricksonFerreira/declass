<?php

namespace App\Http\Requests\Turma;

use App\Models\Atribuicao;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAtribuicaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $turma = $this->route('turma');
        $turmaId = $turma instanceof \App\Models\Turma ? $turma->id : (int) $turma;

        return [
            'user_id' => [
                'required', 'integer',
                TenantRule::exists('users', 'id'),
            ],
            'vinculo' => ['nullable', Rule::in(['todas', 'disciplinas'])],
            'disciplina_id' => [
                'nullable', 'integer',
                TenantRule::exists('disciplinas', 'id'),
            ],
            'disciplina_ids' => ['required_if:vinculo,disciplinas', 'array', 'max:100'],
            'disciplina_ids.*' => [
                'integer',
                Rule::exists('turma_disciplina', 'disciplina_id')->where('turma_id', $turmaId),
            ],
            'papel' => ['required', Rule::in(array_keys(Atribuicao::PAPEIS))],
            'ativo' => ['nullable', Rule::in(['S', 'N'])],
        ];
    }

    /** Vinculo "todas" (regente) ignora qualquer disciplina enviada. */
    protected function prepareForValidation(): void
    {
        if ($this->input('vinculo') === 'todas') {
            $this->merge(['disciplina_ids' => []]);
        }
    }
}
