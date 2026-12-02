<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Curso EAD da escola: sequencia de aulas em video atribuida a
 * turmas — os alunos delas assistem pelo portal e o progresso
 * e registrado aula a aula.
 */
class Curso extends Model
{
    use HasAuditColumns, SoftDeletes;

    protected $fillable = [
        'empresa_id', 'nome', 'descricao', 'ativo',
        'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    protected $casts = ['ativo' => 'boolean'];

    public function aulas(): HasMany
    {
        return $this->hasMany(CursoAula::class, 'curso_id')->orderBy('ordem');
    }

    public function turmas(): BelongsToMany
    {
        return $this->belongsToMany(Turma::class, 'curso_turma', 'curso_id', 'turma_id')->withTimestamps();
    }

    /** Percentual de conclusao do curso para um aluno (0-100). */
    public function progressoPara(Aluno $aluno): int
    {
        $total = $this->aulas()->count();
        if ($total === 0) {
            return 0;
        }

        $concluidas = CursoProgresso::withoutGlobalScopes()
            ->where('aluno_id', $aluno->id)
            ->whereIn('curso_aula_id', $this->aulas()->pluck('id'))
            ->count();

        return (int) round($concluidas / $total * 100);
    }
}
