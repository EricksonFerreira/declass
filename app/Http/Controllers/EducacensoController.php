<?php

namespace App\Http\Controllers;

use App\Models\AnoLetivo;
use App\Models\Escola;
use App\Services\EducacensoService;
use Illuminate\Http\Request;

class EducacensoController extends Controller
{
    /** Tela do censo: seletor de escola/ano, completude e botão de exportação. */
    public function index(Request $request, EducacensoService $service)
    {
        $escolas = Escola::where('ativa', true)->orderBy('nome')->get();
        $anosLetivos = AnoLetivo::orderByDesc('ano')->get();

        $faltas = null;
        $escolaSelecionada = null;
        if ($request->filled('escola_id') && $request->filled('ano_letivo_id')) {
            $escolaSelecionada = Escola::findOrFail((int) $request->input('escola_id'));
            $faltas = $service->completude($escolaSelecionada, (int) $request->input('ano_letivo_id'));
        }

        return view('educacenso.index', [
            'titulo' => 'Exportação Educacenso/INEP',
            'escolas' => $escolas,
            'anosLetivos' => $anosLetivos,
            'faltas' => $faltas,
            'escolaSelecionada' => $escolaSelecionada,
            'anoSelecionado' => (int) $request->input('ano_letivo_id'),
        ]);
    }

    /** Baixa o TXT pipe-delimitado nos registros 00/20/60. */
    public function exportar(Request $request, EducacensoService $service)
    {
        $request->validate([
            'escola_id' => 'required|integer',
            'ano_letivo_id' => 'required|integer',
        ]);

        $escola = Escola::findOrFail((int) $request->input('escola_id'));
        $txt = $service->gerarTxt($escola, (int) $request->input('ano_letivo_id'));

        $nome = 'educacenso_'.$escola->id.'_'.$request->input('ano_letivo_id').'.txt';

        return response($txt, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$nome.'"',
        ]);
    }
}
