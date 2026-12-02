<?php

use App\Models\Empresa;
use App\Models\EntregaTarefa;
use App\Models\Tarefa;
use App\Services\TarefaService;
use App\Support\EmpresaContext;
use App\Support\UploadStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/*
 * Blindagem de storage: compressao de imagens, limpeza de orfaos
 * na cascata de exclusao, cota por tenant e widget do dashboard.
 */

function imagemTeste(int $largura = 2400, int $altura = 1800): UploadedFile
{
    $img = imagecreatetruecolor($largura, $altura);

    // Preenche com formas aleatorias — imagem uniforme comprime
    // demais e nao representa foto real no teste de tamanho.
    for ($i = 0; $i < 300; $i++) {
        $cor = imagecolorallocate($img, random_int(0, 255), random_int(0, 255), random_int(0, 255));
        imageellipse($img, random_int(0, $largura), random_int(0, $altura), random_int(20, 240), random_int(20, 240), $cor);
    }

    $tmp = tempnam(sys_get_temp_dir(), 'img').'.jpg';
    imagejpeg($img, $tmp, 92);

    return new UploadedFile($tmp, 'foto.jpg', 'image/jpeg', null, true);
}

test('compressao reduz o tamanho e mantem dimensoes legiveis', function () {
    Storage::fake('public');
    $empresa = tenant();
    app(EmpresaContext::class)->setEmpresaId($empresa->id);

    $arquivo = imagemTeste();
    $tamanhoOriginal = $arquivo->getSize();

    $path = UploadStorage::putImage($arquivo, "empresas/{$empresa->id}/teste", null, 'public');

    expect($path)->not->toBeNull()
        ->and($path)->toEndWith('.webp');

    Storage::disk('public')->assertExists($path);

    $binario = Storage::disk('public')->get($path);
    expect(strlen($binario))->toBeLessThan((int) ($tamanhoOriginal * 0.5));

    $gd = imagecreatefromstring($binario);
    expect(imagesx($gd))->toBeLessThanOrEqual(1600)
        ->and(imagesy($gd))->toBeLessThanOrEqual(1600)
        // Proporcao preservada: 2400x1800 → 1600x1200.
        ->and(imagesx($gd))->toBe(1600)
        ->and(imagesy($gd))->toBe(1200);

    // Contador da cota acompanha o upload comprimido.
    $usados = DB::table('empresas')->where('id', $empresa->id)->value('storage_bytes_usados');
    expect((int) $usados)->toBe(strlen($binario));
});

test('imagem pequena nao sofre upscale', function () {
    Storage::fake('public');
    $empresa = tenant();
    app(EmpresaContext::class)->setEmpresaId($empresa->id);

    $path = UploadStorage::putImage(imagemTeste(800, 600), "empresas/{$empresa->id}/teste", null, 'public');

    $gd = imagecreatefromstring(Storage::disk('public')->get($path));
    expect(imagesx($gd))->toBe(800)
        ->and(imagesy($gd))->toBe(600);
});

test('pdf passa pelo putMixed sem processamento de imagem', function () {
    Storage::fake('public');
    $empresa = tenant();
    app(EmpresaContext::class)->setEmpresaId($empresa->id);

    $tmp = tempnam(sys_get_temp_dir(), 'doc').'.pdf';
    file_put_contents($tmp, '%PDF-1.4 fake para teste');
    $pdf = new UploadedFile($tmp, 'documento.pdf', 'application/pdf', null, true);

    $path = UploadStorage::putMixed($pdf, "empresas/{$empresa->id}/teste", null, 'public');

    expect($path)->toEndWith('.pdf');
    Storage::disk('public')->assertExists($path);
});

test('excluir tarefa remove os arquivos das entregas do disco', function () {
    Storage::fake('public');
    $empresa = tenant();
    $ids = setupTarefa($empresa);

    $tarefa = criarTarefaDemo($ids, $empresa);

    $entrega = EntregaTarefa::create([
        'empresa_id' => $empresa->id,
        'escola_id' => $ids['escola']->id,
        'tarefa_id' => $tarefa->id,
        'matricula_id' => $ids['matricula']->id,
        'status' => 'entregue',
    ]);

    $path = UploadStorage::putImage(
        imagemTeste(),
        "empresas/{$empresa->id}/entregas/{$entrega->id}",
        null,
        'public'
    );

    $entrega->anexos()->create([
        'empresa_id' => $empresa->id,
        'arquivo_path' => $path,
        'nome_original' => 'foto.jpg',
    ]);

    Storage::disk('public')->assertExists($path);

    app(TarefaService::class)->delete($tarefa->id);

    expect(Tarefa::find($tarefa->id))->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('cota estourada rejeita upload novo com mensagem clara', function () {
    Storage::fake('public');
    $empresa = tenant();

    // Cota de 1 KB ja consumida — qualquer upload deve falhar.
    DB::table('empresas')->where('id', $empresa->id)->update([
        'storage_cota_bytes' => 1024,
        'storage_bytes_usados' => 1024,
    ]);

    app(EmpresaContext::class)->setEmpresaId($empresa->id);

    $falhou = false;
    try {
        UploadStorage::putImage(imagemTeste(), "empresas/{$empresa->id}/teste", null, 'public');
    } catch (ValidationException $e) {
        $falhou = true;
        expect($e->errors()['arquivo'][0])->toContain('limite de armazenamento');
    }

    expect($falhou)->toBeTrue();
});

test('cota parcialmente usada permite upload e aviso vem do percentual', function () {
    Storage::fake('public');
    $empresa = tenant();

    DB::table('empresas')->where('id', $empresa->id)->update([
        'storage_cota_bytes' => 10 * 1024 * 1024,
        'storage_bytes_usados' => 8.5 * 1024 * 1024,
    ]);

    $quota = app(\App\Services\StorageQuotaService::class);
    $empresaFresh = Empresa::withoutGlobalScopes()->find($empresa->id);

    expect($quota->percentualUso($empresaFresh))->toBeGreaterThanOrEqual(\App\Services\StorageQuotaService::LIMITE_AVISO);

    // Abaixo de 100% nao bloqueia.
    $quota->verificarDisponivel($empresa->id);
    expect(true)->toBeTrue();
});

test('home da secretaria exibe o widget de armazenamento com uso e cota', function () {
    $empresa = tenant();

    DB::table('empresas')->where('id', $empresa->id)->update([
        'storage_cota_bytes' => 10737418240, // 10 GB
        'storage_bytes_usados' => 5368709120, // 5 GB
    ]);

    $user = usuarioTenant($empresa, 'secretario');

    $resposta = $this->actingAs($user)->get(route('home'));

    $resposta->assertOk()
        ->assertSee('Armazenamento')
        ->assertSee('5,0 GB')
        ->assertSee('10,0 GB');
});

test('deleteFile remove arquivo e abate o contador da cota', function () {
    Storage::fake('public');
    $empresa = tenant();
    app(EmpresaContext::class)->setEmpresaId($empresa->id);

    $path = UploadStorage::putImage(imagemTeste(), "empresas/{$empresa->id}/teste", null, 'public');
    $bytes = (int) DB::table('empresas')->where('id', $empresa->id)->value('storage_bytes_usados');
    expect($bytes)->toBeGreaterThan(0);

    UploadStorage::deleteFile($path, 'public');

    Storage::disk('public')->assertMissing($path);
    expect((int) DB::table('empresas')->where('id', $empresa->id)->value('storage_bytes_usados'))->toBe(0);
});
