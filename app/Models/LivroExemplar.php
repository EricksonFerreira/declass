<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Exemplar fisico de um livro do acervo (boas praticas de
 * biblioteca — Biblivre/Pergamum): cada copia tem numero de
 * tombo unico por empresa, situacao propria, forma de aquisicao
 * e estado de conservacao. O emprestimo aponta para o exemplar,
 * nunca para o titulo abstrato. Baixa so com motivo registrado
 * (extravio/dano/descarte exigem justificativa de inventario).
 */
class LivroExemplar extends Model
{
    use HasAuditColumns, SoftDeletes;

    protected $table = 'livro_exemplares';

    protected $fillable = [
        'empresa_id', 'livro_id', 'tombo', 'situacao', 'origem',
        'conservacao', 'localizacao', 'data_aquisicao', 'observacoes', 'motivo_baixa',
        'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    protected $casts = [
        'data_aquisicao' => 'date',
    ];

    public const SITUACOES = [
        'disponivel' => 'Disponível',
        'emprestado' => 'Emprestado',
        'extraviado' => 'Extraviado',
        'danificado' => 'Danificado',
        'manutencao' => 'Em manutenção',
        'baixado' => 'Baixado do acervo',
    ];

    public const ORIGENS = [
        'compra' => 'Compra',
        'doacao' => 'Doação',
        'permuta' => 'Permuta',
        'pnld' => 'PNLD',
        'outro' => 'Outro',
    ];

    public const CONSERVACOES = [
        'novo' => 'Novo',
        'bom' => 'Bom',
        'regular' => 'Regular',
        'ruim' => 'Ruim',
    ];

    /** Situacoes em que o exemplar conta como acervo circulante. */
    public const SITUACOES_ACERVO = ['disponivel', 'emprestado', 'manutencao'];

    public function livro(): BelongsTo
    {
        return $this->belongsTo(Livro::class, 'livro_id');
    }

    public function emprestimos(): HasMany
    {
        return $this->hasMany(EmprestimoLivro::class, 'exemplar_id');
    }

    public function emprestimoAtivo()
    {
        return $this->emprestimos()->where('status', 'ativo');
    }

    public function estaDisponivel(): bool
    {
        return $this->situacao === 'disponivel';
    }

    public function estaBaixado(): bool
    {
        return $this->situacao === 'baixado';
    }

    public function getSituacaoLabelAttribute(): string
    {
        return self::SITUACOES[$this->situacao] ?? $this->situacao;
    }

    public function getSituacaoCorAttribute(): string
    {
        return match ($this->situacao) {
            'disponivel' => 'green',
            'emprestado' => 'blue',
            'extraviado', 'danificado' => 'red',
            'manutencao' => 'amber',
            default => 'gray',
        };
    }

    public function getOrigemLabelAttribute(): string
    {
        return self::ORIGENS[$this->origem] ?? $this->origem;
    }

    public function getConservacaoLabelAttribute(): string
    {
        return self::CONSERVACOES[$this->conservacao] ?? $this->conservacao;
    }

    /**
     * Gera copias fisicas para o livro com tombos sequenciais de
     * 6 digitos por empresa (padrao "livro tombo": ordem crescente
     * de chegada, nunca reutilizado). Retorna as copias criadas.
     */
    public static function gerarParaLivro(Livro $livro, int $quantidade, array $atributos = []): array
    {
        $criados = [];

        for ($i = 0; $i < $quantidade; $i++) {
            $criados[] = static::create(array_merge([
                'empresa_id' => $livro->empresa_id,
                'livro_id' => $livro->id,
                'tombo' => static::proximoTombo($livro->empresa_id),
                'situacao' => 'disponivel',
                'origem' => 'compra',
                'conservacao' => 'bom',
                'data_aquisicao' => now()->toDateString(),
            ], $atributos));
        }

        return $criados;
    }

    /**
     * Proximo numero de tombo sequencial da empresa — continua a
     * sequencia mesmo apos exclusoes (tombo nunca e reutilizado,
     * por isso a sequencia considera copias excluidas/baixadas).
     */
    public static function proximoTombo(int $empresaId): string
    {
        $maior = static::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->withTrashed()
            ->pluck('tombo')
            ->map(fn ($t) => (int) preg_replace('/\D/', '', (string) $t))
            ->max() ?? 0;

        $candidato = $maior + 1;

        // Se a biblioteca usa tombos manuais fora da sequencia
        // numerica, garante unicidade mesmo assim.
        while (static::withoutGlobalScopes()->where('empresa_id', $empresaId)->withTrashed()
            ->where('tombo', str_pad((string) $candidato, 6, '0', STR_PAD_LEFT))->exists()) {
            $candidato++;
        }

        return str_pad((string) $candidato, 6, '0', STR_PAD_LEFT);
    }
}
