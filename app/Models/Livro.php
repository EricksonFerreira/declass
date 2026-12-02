<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Livro do acervo da biblioteca de uma escola.
 * A quantidade disponivel e derivada: exemplares menos
 * emprestimos com status 'ativo'.
 */
class Livro extends Model
{
    use HasAuditColumns, HasFactory, SoftDeletes;

    protected $fillable = [
        'empresa_id',
        'escola_id',
        'titulo',
        'autor',
        'editora',
        'isbn',
        'categoria',
        'ano_publicacao',
        'exemplares',
        'descricao',
        'localizacao',
        'capa_path',
        'ativo',
    ];

    protected $casts = [
        'ano_publicacao' => 'integer',
        'exemplares' => 'integer',
    ];

    public const CATEGORIAS = [
        'didatico' => 'Didático',
        'literatura' => 'Literatura',
        'infantil' => 'Infantil',
        'juvenil' => 'Juvenil',
        'referencia' => 'Referência',
        'religiao' => 'Religião',
        'outro' => 'Outro',
    ];

    /**
     * Toda criacao de livro gera as copias fisicas conforme o
     * campo exemplares — o acervo real vive em livro_exemplares
     * e o contador legado vira apenas o total de copias ativas.
     */
    protected static function booted(): void
    {
        static::created(function (Livro $livro) {
            if ($livro->exemplares()->exists()) {
                return;
            }

            $quantidade = (int) ($livro->getAttributes()['exemplares'] ?? 1);

            LivroExemplar::gerarParaLivro($livro, max(1, $quantidade));
        });
    }

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class, 'escola_id');
    }

    /** Copias fisicas (cada uma com seu numero de tombo). */
    public function exemplares(): HasMany
    {
        return $this->hasMany(LivroExemplar::class, 'livro_id');
    }

    /** Copias nao baixadas do acervo. */
    public function exemplaresAtivos(): HasMany
    {
        return $this->exemplares()->where('situacao', '!=', 'baixado');
    }

    public function exemplaresDisponiveis(): HasMany
    {
        return $this->exemplares()->where('situacao', 'disponivel');
    }

    /** URL publica da capa cadastrada (null quando nao ha foto). */
    public function capaUrl(): ?string
    {
        return $this->capa_path ? asset('storage/'.$this->capa_path) : null;
    }

    /** Atalho de leitura em Blade: $model->capa_url */
    public function getCapaUrlAttribute()
    {
        return $this->capaUrl();
    }

    public function emprestimos(): HasMany
    {
        return $this->hasMany(EmprestimoLivro::class, 'livro_id');
    }

    public function emprestimosAtivos(): HasMany
    {
        return $this->emprestimos()->where('status', 'ativo');
    }

    public function emprestadosAtivos(): int
    {
        return $this->emprestimosAtivos()->count();
    }

    /** Copias fisicas disponiveis para emprestimo agora. */
    public function disponiveis(): int
    {
        return $this->exemplaresDisponiveis()->count();
    }

    /** Total de copias fisicas nao baixadas do acervo. */
    public function getExemplaresTotalAttribute(): int
    {
        return $this->exemplaresAtivos()->count();
    }

    /** True quando so existe uma copia fisica do titulo. */
    public function getExemplarUnicoAttribute(): bool
    {
        return $this->exemplares_total === 1;
    }

    /** Mantem o contador legado sincronizado com as copias reais. */
    public function sincronizarContadorExemplares(): void
    {
        $this->updateQuietly(['exemplares' => $this->exemplaresAtivos()->count()]);
    }

    /** Atalho de leitura em Blade: $model->disponiveis */
    public function getDisponiveisAttribute()
    {
        return $this->disponiveis();
    }

    public function temDisponiveis(): bool
    {
        return $this->disponiveis() > 0;
    }

    public function estaAtivo(): bool
    {
        return $this->ativo === 'S';
    }

    /** Atalho de leitura em Blade: $model->esta_ativo */
    public function getEstaAtivoAttribute()
    {
        return $this->estaAtivo();
    }
}
