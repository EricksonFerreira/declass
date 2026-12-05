<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Contrato de matricula: conteudo textual gerado da matricula,
 * assinado eletronicamente pelo responsavel no portal com
 * evidencias (nome, CPF, IP, user-agent, momento e hash).
 */
class Contrato extends Model
{
    use HasAuditColumns;
    use SoftDeletes;

    protected $table = 'contratos';

    protected $fillable = [
        'empresa_id',
        'matricula_id',
        'aluno_id',
        'conteudo',
        'status',
        'gerado_por',
        'assinante_user_id',
        'assinante_nome',
        'assinante_cpf',
        'assinante_ip',
        'assinante_user_agent',
        'assinado_em',
        'hash_verificacao',
        'ano_letivo_id',
        'metodo_assinatura',
        'arquivo_assinado_path',
    ];

    protected $casts = [
        'assinado_em' => 'datetime',
    ];

    public const STATUS = [
        'pendente' => 'Aguardando assinatura',
        'assinado' => 'Assinado',
        'cancelado' => 'Cancelado',
    ];

    public function matricula()
    {
        return $this->belongsTo(Matricula::class, 'matricula_id');
    }

    public function aluno()
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function geradoPor()
    {
        return $this->belongsTo(User::class, 'gerado_por');
    }

    public function assinante()
    {
        return $this->belongsTo(User::class, 'assinante_user_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getMetodoLabelAttribute(): string
    {
        return match ($this->metodo_assinatura) {
            'digital' => 'Digital',
            'anexo' => 'PDF anexado',
            default => '—',
        };
    }

    public function getStatusCorAttribute(): string
    {
        return match ($this->status) {
            'assinado' => 'success',
            'cancelado' => 'secondary',
            default => 'warning',
        };
    }

    /** Hash de verificacao do conteudo + evidencias da assinatura. */
    public static function gerarHash(string $conteudo, string $cpf, string $momento): string
    {
        return hash('sha256', $conteudo.'|'.$cpf.'|'.$momento.'|'.config('app.key'));
    }
}
