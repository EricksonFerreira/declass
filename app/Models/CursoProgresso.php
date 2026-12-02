<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aula concluida pelo aluno — uma linha por aula/aluno.
 */
class CursoProgresso extends Model
{
    protected $table = 'curso_progresso';

    protected $fillable = ['empresa_id', 'curso_aula_id', 'aluno_id', 'concluida_em'];

    protected $casts = ['concluida_em' => 'datetime'];

    public function aula(): BelongsTo
    {
        return $this->belongsTo(CursoAula::class, 'curso_aula_id');
    }
}
