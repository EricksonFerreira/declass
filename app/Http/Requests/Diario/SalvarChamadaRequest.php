<?php

namespace App\Http\Requests\Diario;

use App\Models\Frequencia;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Chamada unificada: dados da aula (conteudo/observacoes) + presenca
 * dos alunos, gravados juntos para (turma, disciplina, data).
 */
class SalvarChamadaRequest extends FormRequest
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
            'frequencias' => ['nullable', 'array'],
            'frequencias.*.matricula_id' => [
                'required', 'integer',
                TenantRule::exists('matriculas', 'id'),
            ],
            'frequencias.*.status' => ['required', Rule::in(array_keys(Frequencia::STATUS))],
            'frequencias.*.justificativa' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
