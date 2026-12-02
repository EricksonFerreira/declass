<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Aula de um curso EAD: titulo, video (embed YouTube/Vimeo) e
 * ordem dentro da trilha.
 */
class CursoAula extends Model
{
    use HasAuditColumns, SoftDeletes;

    protected $table = 'curso_aulas';

    protected $fillable = [
        'empresa_id', 'curso_id', 'titulo', 'descricao', 'video_url',
        'ordem', 'duracao_min', 'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    /** URL de embed derivada de links comuns do YouTube/Vimeo. */
    public function getEmbedUrlAttribute(): ?string
    {
        $url = (string) $this->video_url;
        if ($url === '') {
            return null;
        }

        if (preg_match('%(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]{6,})%i', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1];
        }

        if (preg_match('%vimeo\.com/(\d+)%i', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return $url;
    }
}
