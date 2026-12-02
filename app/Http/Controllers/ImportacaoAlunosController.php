<?php

namespace App\Http\Controllers;

use App\Services\ImportacaoAlunosService;
use Illuminate\Http\Request;

/**
 * Importacao em massa de alunos e responsaveis: upload do CSV,
 * preview com validacao linha a linha e confirmacao que grava.
 * O arquivo e reprocessado na confirmacao — nada de estado em sessao.
 */
class ImportacaoAlunosController extends Controller
{
    public function __construct(private ImportacaoAlunosService $service) {}

    public function index()
    {
        return view('importacao.index', [
            'titulo' => 'Importação de alunos em massa',
            'linhas' => null,
            'colunas' => ImportacaoAlunosService::COLUNAS,
        ]);
    }

    /** Passo 1: le o arquivo e mostra o preview com erros por linha. */
    public function preview(Request $request)
    {
        $request->validate(['arquivo' => 'required|file|max:2048']);

        $conteudo = file_get_contents($request->file('arquivo')->getPathname());
        // guarda para a confirmacao — arquivo temporario por requisicao
        $token = 'importacao-'.auth()->id().'.csv';
        \Illuminate\Support\Facades\Storage::disk('local')->put('importacoes/'.$token, $conteudo);

        $linhas = $this->service->analisar($conteudo);

        return view('importacao.index', [
            'titulo' => 'Importação de alunos em massa',
            'linhas' => $linhas,
            'colunas' => ImportacaoAlunosService::COLUNAS,
            'totalErros' => collect($linhas)->filter(fn ($l) => $l['erros'] !== [])->count(),
        ]);
    }

    /** Passo 2: confirma — reprocessa o arquivo salvo e importa. */
    public function confirmar()
    {
        $token = 'importacoes/importacao-'.auth()->id().'.csv';
        abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($token), 404);

        $conteudo = \Illuminate\Support\Facades\Storage::disk('local')->get($token);
        $linhas = $this->service->analisar($conteudo);

        $resultado = $this->service->importar(
            $linhas,
            (int) app(\App\Support\EmpresaContext::class)->empresaId()
        );

        \Illuminate\Support\Facades\Storage::disk('local')->delete($token);

        return redirect()->route('importacao.index')->with(
            'success',
            "Importação concluída: {$resultado['importados']} aluno(s) importado(s), "
            ."{$resultado['pulados']} já existente(s) pulado(s), "
            ."{$resultado['responsaveis_criados']} responsável(is) criado(s)."
        );
    }
}
