<?php

namespace App\Actions\Empresa;

use App\Models\EmpresaDocumento;

class DeleteDocumentoAction
{
    public function handle(EmpresaDocumento $documento): void
    {
        if ($documento->arquivo_path) {
            \App\Support\UploadStorage::deleteFile($documento->arquivo_path, null);
        }

        $documento->delete();
    }
}
