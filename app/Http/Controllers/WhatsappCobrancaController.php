<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\WhatsappMensagem;
use App\Services\BreadcrumbService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Fila de cobrancas por WhatsApp: as mensagens geradas pela regua
 * ficam prontas com texto e telefone — a secretaria abre o wa.me,
 * envia no proprio WhatsApp e confirma aqui. Envio automatico
 * exigiria a API oficial (credenciais Meta da escola).
 */
class WhatsappCobrancaController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        private BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Cobranças WhatsApp';
        $this->nomeFiltro = 'whatsapp_cobranca';

        $this->middleware('can:whatsapp_cobranca.index')->only('index');
        $this->middleware('can:whatsapp_cobranca.update')->only(['enviar', 'cancelar']);
        $this->middleware('can:whatsapp_cobranca.filtro')->only('filtro');
        $this->middleware('can:whatsapp_cobranca.removerFiltro')->only('removerFiltro');
    }

    /** Aba pendentes ou historico, ambas sob o filtro padrao de sessao. */
    public function index(Request $request)
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);
        $aba = $request->query('aba') === 'historico' ? 'historico' : 'pendentes';

        $relacoes = ['mensalidade.matricula.aluno.pessoa:id,nome', 'enviadoPor:id,name'];

        $queryPendentes = fn () => WhatsappMensagem::query()
            ->with($relacoes)
            ->where('status', 'pendente')
            ->orderBy('id');

        $queryHistorico = fn () => WhatsappMensagem::query()
            ->with($relacoes)
            ->whereIn('status', ['enviada', 'cancelada', 'erro'])
            ->orderByDesc('id');

        $totalPendentes = $this->aplicarFiltros($queryPendentes(), $itensFiltered)->count();
        $totalHistorico = $this->aplicarFiltros($queryHistorico(), $itensFiltered)->count();

        $pendentes = $this->aplicarFiltros($queryPendentes(), $itensFiltered)->limit(200)->get();
        $historico = $this->aplicarFiltros($queryHistorico(), $itensFiltered)->limit(100)->get();

        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('Cobranças WhatsApp', 'Financeiro');
        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        $nomeFiltro = $this->nomeFiltro;

        return view('financeiro.whatsapp-cobranca', compact(
            'pendentes', 'historico', 'totalPendentes', 'totalHistorico', 'aba',
            'breadcrumb', 'filters', 'itensFiltered', 'additionalFilters', 'nomeFiltro'
        ))->with('titulo', $this->titulo);
    }

    /** Marca como enviada (a secretaria ja disparou pelo wa.me). */
    public function enviar(int $id)
    {
        $mensagem = WhatsappMensagem::query()->findOrFail($id);
        abort_if($mensagem->status !== 'pendente', 422, 'Mensagem já tratada.');

        $mensagem->update([
            'status' => 'enviada',
            'enviado_em' => now(),
            'enviado_por' => auth()->id(),
        ]);

        return redirect()->route('whatsapp_cobranca.index')->with('success', 'Envio confirmado.');
    }

    /** Cancela uma mensagem pendente (ex.: aluno ja pagou). */
    public function cancelar(int $id)
    {
        $mensagem = WhatsappMensagem::query()->findOrFail($id);
        abort_if($mensagem->status !== 'pendente', 422, 'Mensagem já tratada.');

        $mensagem->update(['status' => 'cancelada']);

        return redirect()->route('whatsapp_cobranca.index')->with('success', 'Mensagem cancelada.');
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
        session()->put("$this->nomeFiltro.urlPadrao", 'financeiro/whatsapp');
        session()->put("$this->nomeFiltro.rotaRedirect", 'whatsapp_cobranca.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            ['name' => 'destinatario_nome', 'label' => 'Destinatário', 'type' => 'text', 'typeWhere' => 'like'],
            ['name' => 'telefone', 'label' => 'Telefone', 'type' => 'text', 'typeWhere' => 'like'],
        ];
    }

    public function obterFiltrosSecundarios(): array
    {
        return [];
    }

    /** Aplica os filtros de sessao na query — mesma semantica do AbstractBaseService. */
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
            } elseif ($typeWhere === 'between') {
                $from = $val['from'] ?? null;
                $to = $val['to'] ?? null;
                if ($from && $to) {
                    $query->whereBetween($field, [$from, $to]);
                } elseif ($from) {
                    $query->where($field, '>=', $from);
                } elseif ($to) {
                    $query->where($field, '<=', $to);
                }
            } else {
                $query->where($field, $val);
            }
        }

        return $query;
    }
}
