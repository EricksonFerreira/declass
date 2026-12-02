<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Importacao de extrato bancario (OFX/CSV) para conciliacao.
 */
class ConciliacaoImportacao extends Model
{
    use HasAuditColumns;

    protected $table = 'conciliacao_importacoes';

    protected $fillable = [
        'empresa_id', 'arquivo_nome', 'formato', 'total_lancamentos',
        'usuinc', 'datainc', 'usuatu', 'datatu',
    ];

    public function lancamentos(): HasMany
    {
        return $this->hasMany(ConciliacaoLancamento::class, 'importacao_id');
    }
}
