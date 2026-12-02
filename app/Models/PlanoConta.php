<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Conta do plano de contas multinivel: arvore por parent_id com
 * codigo hierarquico (ex.: 1, 1.1, 1.1.2). Tipo receita ou despesa;
 * contas analiticas (sem filhas) recebem os lancamentos.
 */
class PlanoConta extends Model
{
    use HasAuditColumns, SoftDeletes;

    protected $table = 'plano_contas';

    public const TIPOS = [
        'receita' => 'Receita',
        'despesa' => 'Despesa',
    ];

    protected $fillable = [
        'empresa_id', 'parent_id', 'codigo', 'nome', 'tipo', 'ativo',
        'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    protected $casts = ['ativo' => 'boolean'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(PlanoConta::class, 'parent_id');
    }

    public function filhos(): HasMany
    {
        return $this->hasMany(PlanoConta::class, 'parent_id')->orderBy('codigo');
    }

    /** Conta analitica (folha) — as que recebem lancamentos. */
    public function getAnaliticaAttribute(): bool
    {
        return ! $this->filhos()->exists();
    }

    public function getTipoLabelAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function getRotuloCompletoAttribute(): string
    {
        return $this->codigo.' — '.$this->nome;
    }

    public function getNivelAttribute(): int
    {
        return substr_count((string) $this->codigo, '.');
    }

    /**
     * Sugere o proximo codigo filho de um pai (ou raiz): incrementa
     * o ultimo segmento do maior codigo existente no nivel.
     */
    public static function proximoCodigo(int $empresaId, ?int $parentId, string $prefixo): string
    {
        $maior = static::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->when($parentId, fn ($q) => $q->where('parent_id', $parentId))
            ->when(! $parentId, fn ($q) => $q->whereNull('parent_id'))
            ->where('codigo', 'like', $prefixo === '' ? '%' : $prefixo.'.%')
            ->orderByDesc('codigo')
            ->value('codigo');

        if (! $maior) {
            return $prefixo === '' ? '1' : $prefixo.'.1';
        }

        $segmentos = explode('.', $maior);
        $segmentos[count($segmentos) - 1] = (string) ((int) end($segmentos) + 1);

        return implode('.', $segmentos);
    }
}
