<?php

namespace App\Actions\Empresa;

use App\Models\EmpresaDocumento;
use App\Support\EmpresaContext;
use App\Support\UploadStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SaveDocumentoAction
{
    public function handle(array $data, ?EmpresaDocumento $documento = null, ?UploadedFile $arquivo = null): EmpresaDocumento
    {
        if ($arquivo) {
            if ($documento?->arquivo_path) {
                UploadStorage::deleteFile($documento->arquivo_path, null);
            }
            $empresaId = $documento?->empresa_id ?? app(EmpresaContext::class)->empresaId() ?? auth()->user()?->empresa_id;
            $extensao = UploadStorage::ehImagem($arquivo) ? 'webp' : $arquivo->getClientOriginalExtension();
            $data['arquivo_path'] = UploadStorage::putMixed(
                $arquivo,
                "empresas/{$empresaId}/documentos-empresa",
                uniqid('doc-').'.'.$extensao,
                null
            );
        }

        if ($documento) {
            $documento->update(array_merge($data, ['usuatu' => auth()->id(), 'datatu' => now()]));

            return $documento;
        }

        return EmpresaDocumento::create(array_merge($data, [
            'empresa_id' => app(EmpresaContext::class)->empresaId() ?? auth()->user()?->empresa_id,
            'usuinc' => auth()->id(),
            'datainc' => now(),
        ]));
    }
}
