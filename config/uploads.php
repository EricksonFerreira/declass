<?php

/**
 * Limites centralizados de upload por contexto (em kilobytes, como
 * esperado pela regra de validacao max: do Laravel) e parametros do
 * pipeline de compressao de imagens.
 */
return [

    // Compressao de imagens (UploadStorage::putImage/putMixed).
    'imagem' => [
        'max_dimensao' => 1600,      // px no lado maior, sem upscale
        'qualidade' => 80,           // webp q80 padrao
        'qualidade_documento' => 85, // documentos do aluno: um pouco mais de qualidade
    ],

    // Limites de tamanho por contexto (KB) e tipos aceitos.
    'contextos' => [
        'entrega_tarefa' => ['max' => 8192, 'mimes' => 'jpg,jpeg,png,pdf', 'max_arquivos' => 5],
        'material_turma' => ['max' => 15360, 'mimes' => 'pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip,txt'],
        'documento_aluno' => ['max' => 10240, 'mimes' => 'pdf,jpg,jpeg,png,doc,docx'],
        'documento_solicitado' => ['max' => 8192, 'mimes' => 'jpg,jpeg,png,pdf,doc,docx'],
        'justificativa' => ['max' => 5120, 'mimes' => 'jpg,jpeg,png,pdf'],
        'solicitacao_anexo' => ['max' => 8192, 'mimes' => 'jpg,jpeg,png,pdf', 'max_arquivos' => 5],
        'boleto' => ['max' => 8192, 'mimes' => 'pdf'],
        'emprestimo_foto' => ['max' => 4096, 'mimes' => 'jpg,jpeg,png', 'max_arquivos' => 5],
        'documento_empresa' => ['max' => 10240, 'mimes' => 'jpg,jpeg,png,pdf,doc,docx'],
        'logo' => ['max' => 2048, 'mimes' => 'png,jpeg,jpg,webp'],
        'foto_usuario' => ['max' => 2048, 'mimes' => 'png,jpeg,jpg,webp'],
        'site_imagem' => ['max' => 8192, 'mimes' => 'png,jpeg,jpg,webp'],
        'livro_capa' => ['max' => 4096, 'mimes' => 'jpg,jpeg,png,webp'],
    ],

    // Galeria do site publico: quantidade maxima de imagens.
    'galeria_max' => 20,
];
