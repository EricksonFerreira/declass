<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Interfaces\FiltroInterface;
use App\Models\ReguaCobranca;
use App\Services\BreadcrumbService;
use App\Traits\AtualizaFiltrosTrait;
use App\Traits\FiltroTrait;
use Illuminate\Http\Request;

/**
 * Regua de cobranca da empresa: regras de lembrete (dias antes/depois
 * do vencimento x canais portal/e-mail/whatsapp). Regras ativas sao
 * disparadas diariamente pelo comando financeiro:lembrar-vencimentos.
 */
class ReguaCobrancaController extends BaseController implements FiltroInterface
{
    use AtualizaFiltrosTrait;
    use FiltroTrait;

    public function __construct(
        protected BreadcrumbService $breadcrumbService,
    ) {
        $this->titulo = 'Régua de Cobrança';
        $this->nomeFiltro = 'regua_cobranca';

        $this->middleware('can:regua_cobranca.index')->only('index');
        $this->middleware('can:regua_cobranca.create')->only('create');
        $this->middleware('can:regua_cobranca.store')->only('store');
        $this->middleware('can:regua_cobranca.edit')->only('edit');
        $this->middleware('can:regua_cobranca.update')->only('update');
        $this->middleware('can:regua_cobranca.destroy')->only('destroy');
        $this->middleware('can:regua_cobranca.filtro')->only('filtro');
        $this->middleware('can:regua_cobranca.removerFiltro')->only('removerFiltro');
    }

    public function index()
    {
        $this->configurarSessao();

        $itensFiltered = session("$this->nomeFiltro.filtro", []);

        $query = ReguaCobranca::query()
            ->withCount('envios')
            ->orderBy('dias');

        $regras = $this->aplicarFiltros($query, $itensFiltered)
            ->paginate(15)
            ->withQueryString();

        $filters = $this->obterFiltrosPrincipais();
        $additionalFilters = $this->obterFiltrosSecundarios();

        $this->atualizarFiltros($itensFiltered, $filters);
        $this->atualizarFiltros($itensFiltered, $additionalFilters);

        return view('financeiro.regua-cobranca', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbIndex('Régua de Cobrança', 'Financeiro'),
            'regras' => $regras,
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
        session()->put("$this->nomeFiltro.urlPadrao", 'financeiro/regua-cobranca');
        session()->put("$this->nomeFiltro.rotaRedirect", 'regua_cobranca.index');
    }

    public function obterFiltrosPrincipais(): array
    {
        return [
            [
                'name' => 'momento', 'label' => 'Momento do disparo', 'type' => 'select',
                'typeWhere' => 'where',
                'options' => [
                    ['value' => 'antes', 'label' => 'Antes do vencimento', 'selected' => false],
                    ['value' => 'no_dia', 'label' => 'No dia do vencimento', 'selected' => false],
                    ['value' => 'apos', 'label' => 'Após o vencimento', 'selected' => false],
                ],
            ],
        ];
    }

    public function obterFiltrosSecundarios(): array
    {
        return [
            [
                'name' => 'canal', 'label' => 'Canal', 'type' => 'select',
                'typeWhere' => 'where',
                'options' => [
                    ['value' => 'portal', 'label' => 'Portal', 'selected' => false],
                    ['value' => 'email', 'label' => 'E-mail', 'selected' => false],
                    ['value' => 'whatsapp', 'label' => 'WhatsApp', 'selected' => false],
                ],
            ],
            [
                'name' => 'ativo', 'label' => 'Situação', 'type' => 'select',
                'typeWhere' => 'where',
                'options' => [
                    ['value' => '1', 'label' => 'Ativa', 'selected' => false],
                    ['value' => '0', 'label' => 'Inativa', 'selected' => false],
                ],
            ],
        ];
    }

    /** Aplica os filtros — momento e canal sao calculados, nao colunas diretas. */
    private function aplicarFiltros($query, array $filters)
    {
        foreach ($filters as $field => $value) {
            if (! is_array($value) || ! array_key_exists('valor', $value)) {
                continue;
            }

            $val = $value['valor'];

            if ($field === 'momento') {
                match ($val) {
                    'antes' => $query->where('dias', '<', 0),
                    'no_dia' => $query->where('dias', 0),
                    'apos' => $query->where('dias', '>', 0),
                    default => null,
                };

                continue;
            }

            if ($field === 'canal') {
                $coluna = ['portal' => 'canal_app', 'email' => 'canal_email', 'whatsapp' => 'canal_whatsapp'][$val] ?? null;
                if ($coluna) {
                    $query->where($coluna, true);
                }

                continue;
            }

            $query->where($field, $val);
        }

        return $query;
    }

    public function create()
    {
        return view('financeiro.regua-cobranca-form', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbCreate('Régua de Cobrança', 'regua_cobranca.index', 'Nova regra', 'Financeiro'),
        ]);
    }

    public function edit(int $id)
    {
        $regra = ReguaCobranca::findOrFail($id);

        return view('financeiro.regua-cobranca-form', [
            'titulo' => $this->titulo,
            'breadcrumb' => $this->breadcrumbService->prepararBreadcrumbEdit('Régua de Cobrança', 'regua_cobranca.index', 'Editar regra', 'Financeiro'),
            'regra' => $regra,
        ]);
    }

    public function store(Request $request)
    {
        $dados = $this->validar($request);

        if (! $dados['canal_app'] && ! $dados['canal_email'] && ! $dados['canal_whatsapp']) {
            return back()->withInput()->with('error', 'Escolha ao menos um canal: portal, e-mail ou WhatsApp.');
        }

        $existe = ReguaCobranca::query()->where('dias', $dados['dias'])->exists();
        if ($existe) {
            return back()->withInput()->with('error', 'Já existe uma regra para esse mesmo momento (dias).');
        }

        ReguaCobranca::create($dados);

        return redirect()->route('regua_cobranca.index')->with('success', 'Regra adicionada à régua de cobrança.');
    }

    public function update(Request $request, int $id)
    {
        $regra = ReguaCobranca::findOrFail($id);
        $dados = $this->validar($request);

        if (! $dados['canal_app'] && ! $dados['canal_email'] && ! $dados['canal_whatsapp']) {
            return back()->withInput()->with('error', 'Escolha ao menos um canal: portal, e-mail ou WhatsApp.');
        }

        $existe = ReguaCobranca::query()->where('dias', $dados['dias'])->where('id', '!=', $regra->id)->exists();
        if ($existe) {
            return back()->withInput()->with('error', 'Já existe outra regra para esse mesmo momento (dias).');
        }

        $regra->update($dados);

        return redirect()->route('regua_cobranca.index')->with('success', 'Regra atualizada.');
    }

    public function destroy(int $id)
    {
        ReguaCobranca::findOrFail($id)->delete();

        return redirect()->route('regua_cobranca.index')->with('success', 'Regra removida — os envios já feitos permanecem registrados.');
    }

    private function validar(Request $request): array
    {
        $dados = $request->validate([
            'dias' => 'required|integer|min:-60|max:60',
            'ativo' => 'nullable|boolean',
        ], [
            'dias.required' => 'Informe os dias (negativo = antes do vencimento, positivo = após).',
        ]);

        return [
            'dias' => (int) $dados['dias'],
            'canal_app' => $request->boolean('canal_app'),
            'canal_email' => $request->boolean('canal_email'),
            'canal_whatsapp' => $request->boolean('canal_whatsapp'),
            'ativo' => $request->boolean('ativo', true),
        ];
    }
}
