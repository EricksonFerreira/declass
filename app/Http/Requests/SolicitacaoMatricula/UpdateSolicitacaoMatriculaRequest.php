<?php

namespace App\Http\Requests\SolicitacaoMatricula;

use App\Models\SolicitacaoMatricula;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSolicitacaoMatriculaRequest extends FormRequest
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
            'ano_letivo_id' => [
                'nullable', 'integer',
                TenantRule::exists('anos_letivos', 'id'),
            ],
            'etapa_id' => [
                'nullable', 'integer',
                TenantRule::exists('etapas', 'id'),
            ],
            'turma_id' => [
                'nullable', 'integer',
                TenantRule::exists('turmas', 'id'),
            ],
            'nome_aluno' => ['required', 'string', 'max:255'],
            'data_nascimento_aluno' => ['nullable', 'date', 'before_or_equal:today'],
            'sexo_aluno' => ['nullable', 'string', Rule::in(['masculino', 'feminino', 'outro'])],
            'nome_responsavel' => ['required', 'string', 'max:255'],
            'parentesco' => ['nullable', 'string', Rule::in(array_keys(SolicitacaoMatricula::PARENTESCOS))],
            'telefone_responsavel' => ['nullable', 'string', 'max:30'],
            'email_responsavel' => ['nullable', 'email', 'max:190'],
            'cpf_responsavel' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'string', Rule::in(array_keys(SolicitacaoMatricula::STATUS))],
            'observacoes' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
