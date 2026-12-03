<?php

namespace App\Http\Controllers;

use App\Models\Livro;
use App\Models\LivroExemplar;
use Illuminate\Http\Request;

/**
 * Gestao das copias fisicas de um livro: entrada de novos
 * exemplares (tombo sequencial automatico, editavel com validacao
 * de unicidade — padrao Biblivre), mudanca de situacao e baixa
 * do acervo, que exige motivo (inventario/ata).
 */
class LivroExemplarController extends BaseController
{
    public function __construct()
    {
        $this->middleware('can:livro.update')->only(['store', 'situacao', 'baixar']);
    }

    /** Entrada de nova copia fisica no acervo do titulo. */
    public function store(Request $request, Livro $livro)
    {
        $dados = $request->validate([
            'tombo' => ['nullable', 'string', 'max:30'],
            'origem' => ['required', 'in:'.implode(',', array_keys(LivroExemplar::ORIGENS))],
            'conservacao' => ['required', 'in:'.implode(',', array_keys(LivroExemplar::CONSERVACOES))],
            'localizacao' => ['nullable', 'string', 'max:60'],
            'quantidade' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $quantidade = $dados['quantidade'] ?? 1;
        $tomboInformado = trim((string) ($dados['tombo'] ?? ''));

        // Tombo manual so vale para entrada unitaria — validado
        // contra duplicidade no ambito da empresa (univocidade).
        if ($tomboInformado !== '') {
            if ($quantidade > 1) {
                return back()->withErrors(['tombo' => 'Tombo manual só pode ser informado na entrada de um exemplar por vez.'])->withInput();
            }

            $empresaId = app(\App\Support\EmpresaContext::class)->empresaId();
            $duplicado = LivroExemplar::withoutGlobalScopes()
                ->where('empresa_id', $empresaId)
                ->where('tombo', $tomboInformado)
                ->exists();
            if ($duplicado) {
                return back()->withErrors(['tombo' => 'Este número de tombo já existe no acervo — o tombo nunca se repete.'])->withInput();
            }
        }

        for ($i = 0; $i < $quantidade; $i++) {
            LivroExemplar::create([
                'livro_id' => $livro->id,
                'tombo' => $tomboInformado !== '' ? $tomboInformado : LivroExemplar::proximoTombo($livro->empresa_id),
                'situacao' => 'disponivel',
                'origem' => $dados['origem'],
                'conservacao' => $dados['conservacao'],
                'localizacao' => $dados['localizacao'] ?? $livro->localizacao,
                'data_aquisicao' => now()->toDateString(),
            ]);
        }

        $livro->sincronizarContadorExemplares();

        return redirect()->route('livro.edit', $livro->id)
            ->with('success', $quantidade > 1 ? "{$quantidade} exemplares registrados no acervo." : 'Exemplar registrado no acervo.');
    }

    /** Mudanca de situacao operacional (extravio, manutencao, retorno). */
    public function situacao(Request $request, LivroExemplar $exemplar)
    {
        $dados = $request->validate([
            'situacao' => ['required', 'in:disponivel,extraviado,danificado,manutencao'],
            'localizacao' => ['nullable', 'string', 'max:60'],
        ]);

        if ($exemplar->estaBaixado()) {
            return back()->with('error', 'Exemplar baixado do acervo não pode mudar de situação.');
        }

        if ($exemplar->emprestimoAtivo()->exists()) {
            return back()->with('error', 'Este exemplar está emprestado — registre a devolução antes de mudar a situação.');
        }

        $exemplar->update(array_filter([
            'situacao' => $dados['situacao'],
            'localizacao' => $dados['localizacao'] ?? null,
        ], fn ($v) => $v !== null));

        return back()->with('success', 'Situação do exemplar atualizada.');
    }

    /**
     * Baixa definitiva do acervo — perda, dano irreversivel ou
     * descarte. Boas praticas: so sai do registro com motivo.
     */
    public function baixar(Request $request, LivroExemplar $exemplar)
    {
        $dados = $request->validate([
            'motivo_baixa' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        if ($exemplar->estaBaixado()) {
            return back()->with('error', 'Este exemplar já está baixado.');
        }

        if ($exemplar->emprestimoAtivo()->exists()) {
            return back()->with('error', 'Este exemplar está emprestado — registre a devolução antes da baixa.');
        }

        $exemplar->update([
            'situacao' => 'baixado',
            'motivo_baixa' => $dados['motivo_baixa'],
        ]);

        $exemplar->livro->sincronizarContadorExemplares();

        return back()->with('success', 'Exemplar baixado do acervo com o motivo registrado.');
    }
}
