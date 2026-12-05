<?php

namespace App\Http\Requests\Turma;

use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTurmaDisciplinaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'disciplina_id' => [
                'required', 'integer',
                TenantRule::exists('disciplinas', 'id'),
            ],
            'carga_horaria_semanal' => ['nullable', 'integer', 'min:1', 'max:40'],
            'media_aprovacao' => ['nullable', 'numeric', 'min:0', 'max:10'],
        ];
    }
}
