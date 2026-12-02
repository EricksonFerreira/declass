<?php

namespace App\Http\Requests\Aluno;

class UpdateAlunoDocumentoRequest extends StoreAlunoDocumentoRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        // arquivo opcional na edicao (so substitui se enviado)
        $rules['arquivo'] = \App\Support\UploadRules::contexto('documento_aluno', ['nullable']);

        return $rules;
    }
}
