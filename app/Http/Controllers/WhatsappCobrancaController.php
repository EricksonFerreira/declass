<?php

namespace App\Http\Controllers;

use App\Models\WhatsappMensagem;
use App\Services\BreadcrumbService;
use Illuminate\Http\Request;

/**
 * Fila de cobrancas por WhatsApp: as mensagens geradas pela regua
 * ficam prontas com texto e telefone — a secretaria abre o wa.me,
 * envia no proprio WhatsApp e confirma aqui. Envio automatico
 * exigiria a API oficial (credenciais Meta da escola).
 */
class WhatsappCobrancaController extends BaseController
{
    public function __construct(
        private BreadcrumbService $breadcrumbService,
    ) {
        $this->middleware('can:whatsapp_cobranca.index')->only('index');
        $this->middleware('can:whatsapp_cobranca.update')->only(['enviar', 'cancelar']);
    }

    /** Fila pendente primeiro, depois o historico recente. */
    public function index()
    {
        $pendentes = WhatsappMensagem::query()
            ->with(['mensalidade.matricula.aluno.pessoa:id,nome'])
            ->where('status', 'pendente')
            ->orderBy('id')
            ->limit(200)
            ->get();

        $historico = WhatsappMensagem::query()
            ->with(['mensalidade.matricula.aluno.pessoa:id,nome', 'enviadoPor:id,name'])
            ->whereIn('status', ['enviada', 'cancelada'])
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('Cobranças WhatsApp', 'Financeiro');

        return view('financeiro.whatsapp-cobranca', compact('pendentes', 'historico', 'breadcrumb'))
            ->with('titulo', 'Cobranças WhatsApp');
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
}
