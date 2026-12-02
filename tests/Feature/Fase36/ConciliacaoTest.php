<?php

use App\Models\ConciliacaoLancamento;
use App\Models\ContaReceber;
use Illuminate\Http\UploadedFile;

function extratoOfx(): string
{
    return <<<'OFX'
OFXHEADER:100
<OFX>
<BANKTRANLIST>
<STMTTRN>
<TRNTYPE>CREDIT
<DTPOSTED>20261205120000
<TRNAMT>350.00
<FITID>001
<MEMO>PIX RECEBIDO MARIA
</STMTTRN>
<STMTTRN>
<TRNTYPE>DEBIT
<DTPOSTED>20261206120000
<TRNAMT>-25.90
<FITID>002
<MEMO>TARIFA PACOTE
</STMTTRN>
</BANKTRANLIST>
</OFX>
OFX;
}

function arquivoUpload(string $conteudo, string $nome): UploadedFile
{
    $path = sys_get_temp_dir().'/'.$nome;
    file_put_contents($path, $conteudo);

    return new UploadedFile($path, $nome, null, null, true);
}

function contaPrevista($empresa, float $valor, string $vencimento): ContaReceber
{
    return ContaReceber::create([
        'empresa_id' => $empresa->id,
        'descricao' => 'Mensalidade teste',
        'valor' => $valor,
        'data_vencimento' => $vencimento,
        'status' => 'prevista',
    ]);
}

test('importar ofx grava lancamentos de credito e debito', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    $this->actingAs($user)->post(route('conciliacao.importar'), [
        'extrato' => arquivoUpload(extratoOfx(), 'extrato.ofx'),
    ])->assertRedirect(route('conciliacao.index'));

    $lancamentos = ConciliacaoLancamento::withoutGlobalScopes()->get();
    expect($lancamentos)->toHaveCount(2)
        ->and($lancamentos->firstWhere('tipo', 'credito')->valor)->toBe('350.00')
        ->and($lancamentos->firstWhere('tipo', 'debito')->descricao)->toBe('TARIFA PACOTE');
});

test('reimportar o mesmo extrato nao duplica lancamentos', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    foreach ([1, 2] as $vez) {
        $this->actingAs($user)->post(route('conciliacao.importar'), [
            'extrato' => arquivoUpload(extratoOfx(), "extrato{$vez}.ofx"),
        ]);
    }

    expect(ConciliacaoLancamento::withoutGlobalScopes()->count())->toBe(2);
});

test('credito com valor exato sugere a conta a receber pendente', function () {
    $empresa = tenant();
    contaPrevista($empresa, 350.00, '2026-12-05');

    $user = usuarioTenant($empresa, 'financeiro');
    $this->actingAs($user)->post(route('conciliacao.importar'), [
        'extrato' => arquivoUpload(extratoOfx(), 'extrato.ofx'),
    ]);

    $credito = ConciliacaoLancamento::withoutGlobalScopes()->where('tipo', 'credito')->first();
    expect($credito->conta_sugerida_id)->not->toBeNull();
});

test('conciliar baixa a conta como recebida na data do lancamento', function () {
    $empresa = tenant();
    $conta = contaPrevista($empresa, 350.00, '2026-12-05');

    $user = usuarioTenant($empresa, 'financeiro');
    $this->actingAs($user)->post(route('conciliacao.importar'), [
        'extrato' => arquivoUpload(extratoOfx(), 'extrato.ofx'),
    ]);

    $credito = ConciliacaoLancamento::withoutGlobalScopes()->where('tipo', 'credito')->first();
    $this->actingAs($user)->post(route('conciliacao.conciliar', $credito));

    expect($credito->fresh()->status)->toBe('conciliado')
        ->and($conta->fresh()->status)->toBe('recebida')
        ->and($conta->fresh()->data_recebimento->toDateString())->toBe('2026-12-05');
});

test('csv simples e interpretado com separador ponto e virgula', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    $csv = "data;descricao;valor\n05/12/2026;PIX JOAO;150,00\n06/12/2026;TARIFA;-9,90\n";
    $this->actingAs($user)->post(route('conciliacao.importar'), [
        'extrato' => arquivoUpload($csv, 'extrato.csv'),
    ]);

    expect(ConciliacaoLancamento::withoutGlobalScopes()->count())->toBe(2)
        ->and(ConciliacaoLancamento::withoutGlobalScopes()->where('tipo', 'credito')->first()->valor)->toBe('150.00');
});

test('ignorar lancamento remove sugestao e encerra', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    $this->actingAs($user)->post(route('conciliacao.importar'), [
        'extrato' => arquivoUpload(extratoOfx(), 'extrato.ofx'),
    ]);

    $debito = ConciliacaoLancamento::withoutGlobalScopes()->where('tipo', 'debito')->first();
    $this->actingAs($user)->post(route('conciliacao.ignorar', $debito));

    expect($debito->fresh()->status)->toBe('ignorado');
});

test('index de conciliacao filtra por descricao, status e tipo', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    $importacao = \App\Models\ConciliacaoImportacao::create([
        'empresa_id' => $empresa->id, 'arquivo_nome' => 'extrato-teste.ofx', 'formato' => 'ofx', 'total_lancamentos' => 2,
    ]);

    ConciliacaoLancamento::create([
        'empresa_id' => $empresa->id, 'importacao_id' => $importacao->id, 'data' => '2026-03-05',
        'descricao' => 'PIX RECEBIDO MARIA', 'valor' => 800, 'tipo' => 'credito', 'status' => 'pendente', 'hash_lancamento' => 'f1',
    ]);
    ConciliacaoLancamento::create([
        'empresa_id' => $empresa->id, 'importacao_id' => $importacao->id, 'data' => '2026-03-06',
        'descricao' => 'TARIFA BANCARIA', 'valor' => 25, 'tipo' => 'debito', 'status' => 'pendente', 'hash_lancamento' => 'f2',
    ]);

    // sem filtro: ambos aparecem
    $this->actingAs($user)->get(route('conciliacao.index'))
        ->assertOk()
        ->assertSee('PIX RECEBIDO MARIA')
        ->assertSee('TARIFA BANCARIA');

    // descricao parcial: so o pix aparece
    $this->actingAs($user)->get(route('conciliacao.filtro', ['descricao_like' => 'MARIA']));
    $this->actingAs($user)->get(route('conciliacao.index'))
        ->assertOk()
        ->assertSee('PIX RECEBIDO MARIA')
        ->assertDontSee('TARIFA BANCARIA');

    // tipo debito: so a tarifa aparece
    $this->actingAs($user)->get(route('conciliacao.removerFiltro'));
    $this->actingAs($user)->get(route('conciliacao.filtro', ['tipo_where' => 'debito']));
    $this->actingAs($user)->get(route('conciliacao.index'))
        ->assertOk()
        ->assertDontSee('PIX RECEBIDO MARIA')
        ->assertSee('TARIFA BANCARIA');

    // status conciliado: nenhum dos dois pendentes aparece
    $this->actingAs($user)->get(route('conciliacao.removerFiltro'));
    $this->actingAs($user)->get(route('conciliacao.filtro', ['status_where' => 'conciliado']));
    $this->actingAs($user)->get(route('conciliacao.index'))
        ->assertOk()
        ->assertDontSee('PIX RECEBIDO MARIA')
        ->assertDontSee('TARIFA BANCARIA');

    // data exata do pix: so ele aparece
    $this->actingAs($user)->get(route('conciliacao.removerFiltro'));
    $this->actingAs($user)->get(route('conciliacao.filtro', ['data_where' => '2026-03-05']));
    $this->actingAs($user)->get(route('conciliacao.index'))
        ->assertOk()
        ->assertSee('PIX RECEBIDO MARIA')
        ->assertDontSee('TARIFA BANCARIA');
});

test('botao de importacao abre modal com formulario e ultimas importacoes', function () {
    $empresa = tenant();
    $user = usuarioTenant($empresa, 'financeiro');

    $this->actingAs($user)->get(route('conciliacao.index'))
        ->assertOk()
        ->assertSee('modalImportarExtrato')
        ->assertSee('Importar extrato');
});
