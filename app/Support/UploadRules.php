<?php

namespace App\Support;

/**
 * Regras de validacao de upload centralizadas: le os limites de
 * config/uploads.php por contexto, para o teto de tamanho e os
 * tipos aceitos mudarem num lugar so.
 */
class UploadRules
{
    /**
     * Regras para o contexto (ex.: 'entrega_tarefa'). extras entram
     * no inicio — ex.: ['required'] ou ['nullable','image'].
     */
    public static function contexto(string $contexto, array $extras = []): array
    {
        $config = config("uploads.contextos.{$contexto}");

        if (! $config) {
            return array_merge($extras, ['file']);
        }

        return array_merge($extras, [
            'file',
            'mimes:'.$config['mimes'],
            'max:'.$config['max'],
        ]);
    }
}
