<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Competencia/habilidade do catalogo da empresa (ex.: codigos BNCC
 * como EF01MA01) vinculada opcionalmente a disciplina e etapa.
 */
class Competencia extends Model
{
    use HasAuditColumns, SoftDeletes;

    protected $fillable = [
        'empresa_id', 'disciplina_id', 'etapa_id', 'codigo', 'descricao', 'ativo',
        'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    protected $casts = ['ativo' => 'boolean'];

    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class, 'disciplina_id');
    }

    public function etapa(): BelongsTo
    {
        return $this->belongsTo(Etapa::class, 'etapa_id');
    }

    public function getRotuloAttribute(): string
    {
        return $this->codigo ? $this->codigo.' — '.$this->descricao : $this->descricao;
    }
}
