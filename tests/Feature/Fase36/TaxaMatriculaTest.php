<?php

use App\Models\Mensalidade;

require_once __DIR__.'/../Fase3/PortalTest.php';

test('matricula nova gera cobranca da taxa quando configurada', function () {
    $empresa = tenant();
    $empresa->update(['taxa_matricula_valor' => 150.00]);

    setupPortal($empresa); // cria a matricula — o hook dispara

    $taxa = Mensalidade::withoutGlobalScopes()
        ->where('observacoes', 'like', 'Taxa de matrícula%')
        ->first();

    expect($taxa)->not->toBeNull()
        ->and((float) $taxa->valor)->toBe(150.00)
        ->and($taxa->status)->toBe('pendente')
        ->and($taxa->vencimento)->not->toBeNull();
});

test('sem valor configurado nenhuma cobranca e gerada', function () {
    $empresa = tenant();

    setupPortal($empresa);

    expect(Mensalidade::withoutGlobalScopes()->count())->toBe(0);
});

test('taxa e idempotente — recriar nao duplica', function () {
    $empresa = tenant();
    $empresa->update(['taxa_matricula_valor' => 150.00]);

    $ids = setupPortal($empresa);

    // chama de novo propositalmente (ex.: reprocessamento)
    app(\App\Services\TaxaMatriculaService::class)->gerarSeConfigurada($ids['matricula']);

    expect(Mensalidade::withoutGlobalScopes()
        ->where('observacoes', 'like', 'Taxa de matrícula%')
        ->count())->toBe(1);
});
