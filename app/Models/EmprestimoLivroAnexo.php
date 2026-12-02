<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Foto registrada na devolucao de um livro (avarias: rasgos,
 * capa danificada, paginas faltando etc.).
 */
class EmprestimoLivroAnexo extends Model
{
    use HasAuditColumns, SoftDeletes;

    protected $table = 'emprestimo_livro_anexos';

    protected $fillable = [
        'empresa_id',
        'emprestimo_id',
        'arquivo_path',
        'nome_original',
    ];

    /**
     * Exclusao do registro apaga o arquivo do storage — o custo de
     * disco e o driver desta regra, entao vale inclusive para soft
     * delete (restaurar nao devolve o arquivo).
     */
    protected static function booted(): void
    {
        static::deleting(function ($anexo) {
            \App\Support\UploadStorage::deleteFile($anexo->arquivo_path, 'public');
        });
    }

    public function emprestimo(): BelongsTo
    {
        return $this->belongsTo(EmprestimoLivro::class, 'emprestimo_id');
    }

    public function url(): string
    {
        return asset('storage/'.$this->arquivo_path);
    }
}
