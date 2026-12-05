<?php

namespace App\Http\Requests\SolicitacaoMatricula;

use App\Models\SolicitacaoMatricula;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSolicitacaoPublicaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // empresa/escola vem dos slugs da rota — o controller resolve de novo
        $empresaId = \App\Models\Empresa::query()
            ->where('slug', $this->route('empresaSlug'))
            ->value('id');
        $escolaId = \App\Models\Escola::query()
            ->where('slug', $this->route('escolaSlug'))
            ->value('id');

        return [
            'ano_letivo_id' => [
                'nullable', 'integer',
                Rule::exists('anos_letivos', 'id')
                    ->where('empresa_id', $empresaId)
                    ->where('escola_id', $escolaId)
                    ->where('ativo', 'S')
                    ->whereIn('status', ['letivo', 'planejamento']),
            ],
            'etapa_id' => [
                'nullable', 'integer',
                TenantRule::exists('etapas', 'id'),
            ],
            'nome_aluno' => ['required', 'string', 'max:255'],
            'data_nascimento_aluno' => ['nullable', 'date', 'before_or_equal:today'],
            'sexo_aluno' => ['nullable', 'string', Rule::in(['masculino', 'feminino', 'outro'])],
            'nome_responsavel' => ['required', 'string', 'max:255'],
            'parentesco' => ['nullable', 'string', Rule::in(array_keys(SolicitacaoMatricula::PARENTESCOS))],
            'telefone_responsavel' => ['nullable', 'string', 'max:30'],
            'email_responsavel' => ['nullable', 'email', 'max:190'],
            'cpf_responsavel' => ['nullable', 'string', 'max:20'],
            'observacoes' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
