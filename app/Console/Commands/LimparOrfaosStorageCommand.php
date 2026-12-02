<?php

namespace App\Console\Commands;

use App\Support\UploadStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Varre o storage a procura de arquivos orfaos — presentes no disco
 * sem nenhum registro ativo no banco referenciando o path. Por
 * seguranca: so olha dentro dos diretorios de upload conhecidos,
 * dry-run por padrao e registros soft-deletados nao seguram arquivo
 * (o evento deleting ja apaga o arquivo na exclusao logica).
 */
class LimparOrfaosStorageCommand extends Command
{
    protected $signature = 'storage:limpar-orfaos {--force : Remove os arquivos (sem isto, so lista)}'.
        ' {--dry-run : Padrao — so lista, sem remover (aceito por clareza)}';

    protected $description = 'Lista (ou remove com --force) arquivos orfaos do storage, sem referencia no banco';

    /**
     * Raizes de upload conhecidas por disco — nada fora delas e
     * cogitado para remocao, nunca.
     */
    private const RAIZES = [
        'public' => ['empresas/', 'justificativas/', 'empresa_documentos/', 'usuarios/', 'escolas/', 'livros/', 'emprestimos/', 'aluno_documentos/', 'plataforma/'],
        'local' => ['empresas/', 'aluno_documentos/', 'empresa_documentos/'],
    ];

    /** (tabela => colunas) com paths referenciados, por disco. */
    private const REFERENCIAS = [
        'public' => [
            'entrega_tarefa_anexos' => ['arquivo_path'],
            'turma_materiais' => ['arquivo_path'],
            'solicitacao_anexos' => ['arquivo_path'],
            'emprestimo_livro_anexos' => ['arquivo_path'],
            'documento_solicitacoes' => ['arquivo_path'],
            'mensalidades' => ['boleto_path'],
            'empresas' => ['logo_path', 'site_banner', 'site_imagem_sobre'],
            'escolas' => ['logo_path'],
            'users' => ['foto_perfil'],
            'livros' => ['capa_path'],
            'justificativas' => ['arquivo_path'],
        ],
        'local' => [
            'aluno_documentos' => ['arquivo_path'],
            'empresa_documentos' => ['arquivo_path'],
        ],
    ];

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $totalOrfaos = 0;
        $totalBytes = 0;

        // Paths sao strings relativas sem indicacao de disco — um
        // path referenciado no banco protege o arquivo nos dois
        // discos (conservador de proposito: antes um orfao vivo
        // do que um arquivo referenciado apagado).
        $referenciados = $this->pathsReferenciados();

        foreach (self::RAIZES as $disk => $raizes) {

            foreach ($this->arquivosNasRaizes($disk, $raizes) as $path) {
                if (isset($referenciados[$path])) {
                    continue;
                }

                $bytes = (int) Storage::disk($disk === 'local' ? null : $disk)->size($path);
                $totalOrfaos++;
                $totalBytes += $bytes;

                $this->line(($force ? 'removido' : 'orfao')."  [{$disk}] {$path} (".$this->formatarBytes($bytes).')');

                if ($force) {
                    UploadStorage::deleteFile($path, $disk === 'local' ? null : $disk);
                }
            }
        }

        $this->newLine();
        $this->info(($force ? 'Removidos' : 'Orfaos encontrados').": {$totalOrfaos} arquivos, ".$this->formatarBytes($totalBytes).' no total.');

        if (! $force && $totalOrfaos > 0) {
            $this->warn('Dry-run — rode com --force para remover de verdade.');
        }

        return self::SUCCESS;
    }

    /** Paths vivos referenciados no banco (todos os discos), chaveados. */
    private function pathsReferenciados(): array
    {
        $referenciados = [];

        foreach (self::REFERENCIAS as $diskRefs) {
            foreach ($diskRefs as $tabela => $colunas) {
                if (! Schema::hasTable($tabela)) {
                    continue;
                }

                foreach ($colunas as $coluna) {
                    if (! Schema::hasColumn($tabela, $coluna)) {
                        continue;
                    }

                    $query = DB::table($tabela)->whereNotNull($coluna)->where($coluna, '!=', '');

                    // Registros soft-deletados nao seguram arquivo: o
                    // evento deleting ja remove o arquivo na exclusao.
                    if (Schema::hasColumn($tabela, 'deleted_at')) {
                        $query->whereNull('deleted_at');
                    }

                    foreach ($query->pluck($coluna) as $path) {
                        $referenciados[(string) $path] = true;
                    }
                }
            }
        }

        // Galeria do site e um JSON de paths na propria empresa.
        if (Schema::hasTable('empresas') && Schema::hasColumn('empresas', 'site_galeria')) {
            foreach (DB::table('empresas')->whereNotNull('site_galeria')->pluck('site_galeria') as $json) {
                foreach ((array) json_decode((string) $json, true) as $path) {
                    if ($path) {
                        $referenciados[(string) $path] = true;
                    }
                }
            }
        }

        return $referenciados;
    }

    /** Todos os arquivos do disco dentro das raizes permitidas. */
    private function arquivosNasRaizes(string $disk, array $raizes): array
    {
        $storage = Storage::disk($disk === 'local' ? null : $disk);
        $arquivos = [];

        foreach ($raizes as $raiz) {
            foreach ($storage->allFiles($raiz) as $path) {
                $arquivos[] = $path;
            }
        }

        return $arquivos;
    }

    private function formatarBytes(float $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2, ',', '.').' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        return number_format($bytes / 1024, 0, ',', '.').' KB';
    }
}
