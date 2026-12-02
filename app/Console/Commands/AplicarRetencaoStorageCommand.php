<?php

namespace App\Console\Commands;

use App\Models\EntregaTarefa;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Politica de retencao de storage: remove entregas de tarefa (e os
 * arquivos dos anexos, via evento deleting do model) de anos letivos
 * encerrados ha mais de 2 anos. Respeita a flag retencao_entregas
 * da empresa — desligavel por tenant. Documentos do aluno nunca
 * entram na retencao.
 */
class AplicarRetencaoStorageCommand extends Command
{
    protected $signature = 'storage:aplicar-retencao {--dry-run : So reporta o que seria removido}';

    protected $description = 'Remove entregas de tarefa de anos letivos encerrados ha mais de 2 anos (respeita retencao_entregas da empresa)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $corte = now()->subYears(2)->toDateString();

        $empresas = DB::table('empresas')
            ->select('id', 'nome', 'retencao_entregas')
            ->get();

        foreach ($empresas as $empresa) {
            if (! $empresa->retencao_entregas) {
                $this->line("{$empresa->nome}: retencao desligada — pulando.");

                continue;
            }

            // Anos encerrados ha mais de 2 anos nesta empresa.
            $anosIds = DB::table('anos_letivos')
                ->where('empresa_id', $empresa->id)
                ->where('status', 'encerrado')
                ->whereDate('data_fim', '<', $corte)
                ->pluck('id');

            if ($anosIds->isEmpty()) {
                continue;
            }

            $turmasIds = DB::table('turmas')
                ->where('empresa_id', $empresa->id)
                ->whereIn('ano_letivo_id', $anosIds)
                ->pluck('id');

            if ($turmasIds->isEmpty()) {
                continue;
            }

            $tarefasIds = DB::table('tarefas')
                ->where('empresa_id', $empresa->id)
                ->whereIn('turma_id', $turmasIds)
                ->pluck('id');

            if ($tarefasIds->isEmpty()) {
                continue;
            }

            $totalEntregas = DB::table('entregas_tarefa')
                ->whereIn('tarefa_id', $tarefasIds)
                ->count();

            $totalAnexos = DB::table('entrega_tarefa_anexos')
                ->whereIn('entrega_id', function ($q) use ($tarefasIds) {
                    $q->select('id')->from('entregas_tarefa')->whereIn('tarefa_id', $tarefasIds);
                })
                ->count();

            $this->line("{$empresa->nome}: {$totalEntregas} entregas e {$totalAnexos} anexos de anos encerrados ha 2+ anos".($dryRun ? ' (dry-run)' : ' — removendo.'));

            if ($dryRun || $totalEntregas === 0) {
                continue;
            }

            // Itera as entregas em lotes: a exclusao de cada anexo
            // dispara o evento deleting do model, que apaga o arquivo
            // do storage e abate a cota. forceDelete porque retencao
            // e definitiva — o registro ja era elegivel a descarte.
            EntregaTarefa::withoutGlobalScopes()
                ->whereIn('tarefa_id', $tarefasIds)
                ->with('anexos')
                ->chunkById(100, function ($entregas) {
                    foreach ($entregas as $entrega) {
                        foreach ($entrega->anexos as $anexo) {
                            $anexo->forceDelete();
                        }

                        $entrega->forceDelete();
                    }
                });
        }

        $this->info('Retencao aplicada.');

        return self::SUCCESS;
    }
}
