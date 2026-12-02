<?php

namespace App\Http\Controllers;

use App\Models\NfseEmissao;
use App\Services\BreadcrumbService;
use App\Services\NfseService;
use Illuminate\Http\Request;

/**
 * Painel de emissao de NFS-e: fila de notas a emitir, reenvio ao
 * agregador, registro manual (prefeitura) e cancelamento.
 */
class NfseController extends BaseController
{
    public function __construct(
        private BreadcrumbService $breadcrumbService,
        private NfseService $nfseService,
    ) {
        $this->middleware('can:nfse.index')->only('index');
        $this->middleware('can:nfse.store')->only(['reenviar', 'registrarManual', 'cancelar']);
    }

    /** Fila de emissoes com filtro por status. */
    public function index(Request $request)
    {
        $status = $request->input('status', '');

        $emissoes = NfseEmissao::query()
            ->with(['mensalidade:id,competencia,valor,matricula_id', 'mensalidade.matricula.aluno.pessoa:id,nome'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $totais = [];
        foreach (NfseEmissao::STATUS as $chave => $cfg) {
            $totais[$chave] = NfseEmissao::query()->where('status', $chave)->count();
        }

        $opcoesStatus = [];
        foreach (NfseEmissao::STATUS as $chave => $cfg) {
            $opcoesStatus[$chave] = $cfg['label'].' ('.($totais[$chave] ?? 0).')';
        }

        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('NFS-e — Emissões', 'Financeiro');

        return view('financeiro.nfse', compact('emissoes', 'status', 'opcoesStatus', 'breadcrumb'))
            ->with('titulo', 'NFS-e — Emissões de nota de serviço');
    }

    /** Reenvia uma emissao pendente/erro ao agregador. */
    public function reenviar(int $id)
    {
        $emissao = NfseEmissao::query()->findOrFail($id);

        if (in_array($emissao->status, ['emitida', 'cancelada'], true)) {
            return redirect()->route('nfse.index')->with('error', 'Nota já emitida ou cancelada.');
        }

        $ok = $this->nfseService->enviarAoAgregador($emissao);

        return redirect()->route('nfse.index', ['status' => $emissao->fresh()->status])
            ->with($ok ? 'success' : 'error', $ok ? 'Emissão enviada ao agregador.' : 'Falha no envio — veja a mensagem de erro.');
    }

    /** Registra numero/codigo de nota emitida manualmente na prefeitura. */
    public function registrarManual(Request $request, int $id)
    {
        $dados = $request->validate([
            'numero_nfse' => ['required', 'string', 'max:30'],
            'codigo_verificacao' => ['nullable', 'string', 'max:60'],
        ]);

        $emissao = NfseEmissao::query()->findOrFail($id);
        $this->nfseService->registrarEmissaoManual($emissao, $dados['numero_nfse'], $dados['codigo_verificacao'] ?? null);

        return redirect()->route('nfse.index', ['status' => 'emitida'])->with('success', 'Nota registrada como emitida.');
    }

    /** Cancela uma emissao pendente ou com erro. */
    public function cancelar(int $id)
    {
        $emissao = NfseEmissao::query()->findOrFail($id);

        if ($emissao->status === 'emitida') {
            return redirect()->route('nfse.index')->with('error', 'Nota emitida deve ser cancelada na prefeitura/agregador.');
        }

        $emissao->update(['status' => 'cancelada']);

        return redirect()->route('nfse.index')->with('success', 'Emissão cancelada.');
    }
}
