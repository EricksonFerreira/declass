<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\NfseEmissao;
use App\Services\BreadcrumbService;
use App\Services\NfseService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Painel de emissao de NFS-e: fila de notas a emitir, reenvio ao
 * agregador, registro manual (prefeitura) e cancelamento.
 */
class NfseController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        private BreadcrumbService $breadcrumbService,
        private NfseService $nfseService,
    ) {
        $this->titulo = 'NFS-e — Emissões';
        $this->nomeFiltro = 'nfse';

        $this->middleware('can:nfse.index')->only('index');
        $this->middleware('can:nfse.store')->only(['reenviar', 'registrarManual', 'cancelar']);
        $this->middleware('can:nfse.filtro')->only('filtro');
        $this->middleware('can:nfse.removerFiltro')->only('removerFiltro');
    }

    /** Fila de emissoes com filtro padrao de sessao. */
    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);

        $query = NfseEmissao::query()
            ->with(['mensalidade:id,competencia,valor,matricula_id', 'mensalidade.matricula.aluno.pessoa:id,nome'])
            ->orderByDesc('id');

        $emissoes = $this->aplicarFiltros($query, $itensFiltered)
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

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios($opcoesStatus);

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('financeiro.nfse', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('NFS-e — Emissões', 'Financeiro'),
            'emissoes' => $emissoes,
            'filters' => $filters,
            'itensFiltered' => $itensFiltered,
            'additionalFilters' => $additionalFilters,
            'nomeFiltro' => $this->nomeFiltro,
        ]);
    }

    public function filtro(Request $request)
    {
        $this->criarFiltros($request, $this->nomeFiltro);

        return $this->redirecionaRotaRedirect($this->nomeFiltro);
    }

    public function removerFiltro(Request $request)
    {
        $this->removeSessao($this->nomeFiltro, $request->input('atributo'));

        return $this->redirecionaRotaRedirect($this->nomeFiltro);
    }

    public function configurarSessao()
    {
        session()->put("$this->nomeFiltro.urlPadrao", 'financeiro/nfse');
        session()->put("$this->nomeFiltro.rotaRedirect", 'nfse.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            ['name' => 'tomador_nome', 'label' => 'Tomador', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    public function obterFiltrosSecundarios(array $opcoesStatus = []): array
    {
        return [
            [
                'name' => 'status', 'label' => 'Situação', 'type' => 'select',
                'typeWhere' => 'where', 'options' => $opcoesStatus,
            ],
            ['name' => 'competencia', 'label' => 'Competência', 'type' => 'text', 'typeWhere' => 'like'],
            ['name' => 'numero_nfse', 'label' => 'Nº da nota', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    /** Aplica os filtros de sessao — todos em colunas diretas da emissao. */
    private function aplicarFiltros($query, array $filters)
    {
        foreach ($filters as $field => $value) {
            if (! is_array($value) || ! array_key_exists('valor', $value)) {
                continue;
            }

            $typeWhere = $value['typeWhere'] ?? 'where';
            $val = $value['valor'];

            if ($typeWhere === 'like') {
                $query->where($field, 'like', '%'.$val.'%');
            } else {
                $query->where($field, $val);
            }
        }

        return $query;
    }

    /** Reenvia uma emissao pendente/erro ao agregador. */
    public function reenviar(int $id)
    {
        $emissao = NfseEmissao::query()->findOrFail($id);

        if (in_array($emissao->status, ['emitida', 'cancelada'], true)) {
            return redirect()->route('nfse.index')->with('error', 'Nota já emitida ou cancelada.');
        }

        $ok = $this->nfseService->enviarAoAgregador($emissao);

        return redirect()->route('nfse.index')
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

        return redirect()->route('nfse.index')->with('success', 'Nota registrada como emitida.');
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
