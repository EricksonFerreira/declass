<?php

use App\Models\Empresa;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\ImageManager;

/**
 * Manifest do PWA resolvido por dominio: o dominio personalizado do
 * tenant instala o app com nome/cores/logo da empresa; os demais
 * dominios instalam com a marca DeClass.
 */
function pwaLogoPng(int $largura = 400, int $altura = 200, string $cor = '#336699'): string
{
    $imagem = (new ImageManager(new Driver()))->createImage($largura, $altura);
    $imagem->fill($cor);

    return (string) $imagem->encode(new PngEncoder());
}

function pwaEmpresaComLogo(array $attrs = []): Empresa
{
    $logoPath = 'logos-teste/'.Str::lower(Str::random(8)).'.png';
    Storage::disk('public')->put($logoPath, pwaLogoPng());

    return tenant(array_merge([
        'dominio' => 'escola-'.Str::lower(Str::random(6)).'.test',
        'logo_path' => $logoPath,
        'cor_primaria' => '#336699',
    ], $attrs));
}

test('manifesto no dominio central mantem a identidade DeClass', function () {
    $response = $this->get('/manifest.webmanifest');

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toBe('application/manifest+json');

    $manifest = $response->json();

    expect($manifest['name'])->toBe('DeClass — Gestão Escolar')
        ->and($manifest['short_name'])->toBe('DeClass')
        ->and($manifest['theme_color'])->toBe('#0a1628')
        ->and($manifest['background_color'])->toBe('#0a1628')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['start_url'])->toBe('/portal')
        ->and(collect($manifest['icons'])->pluck('src')->all())->toBe([
            '/pwa/icon-192.png',
            '/pwa/icon-512.png',
            '/pwa/icon-maskable-512.png',
        ]);
});

test('manifesto no dominio do tenant usa nome, cor e icones da empresa', function () {
    Storage::fake('public');
    $empresa = pwaEmpresaComLogo(['nome' => 'Colégio Santa Luzia']);

    $response = $this->get('http://'.$empresa->dominio.'/manifest.webmanifest');

    $response->assertOk();
    $manifest = $response->json();

    expect($manifest['name'])->toBe('Colégio Santa Luzia')
        ->and($manifest['short_name'])->toBe('Colégio Santa Luzia')
        ->and($manifest['theme_color'])->toBe('#336699')
        ->and($manifest['background_color'])->toBe('#336699');

    $srcs = collect($manifest['icons'])->pluck('src');
    expect($srcs->every(fn (string $src) => str_starts_with($src, "/storage/pwa-icons/empresa-{$empresa->id}-")))->toBeTrue()
        ->and($srcs->every(fn (string $src) => str_ends_with($src, '.png')))->toBeTrue();

    $purposes = collect($manifest['icons'])->mapWithKeys(fn (array $icone) => [$icone['purpose'] => $icone]);
    expect($purposes->keys()->all())->toBe(['any', 'maskable']);

    // Os arquivos gerados existem no disk publico com as dimensoes declaradas.
    $manager = new ImageManager(new Driver());
    foreach ($manifest['icons'] as $icone) {
        $arquivo = str_replace('/storage/', '', $icone['src']);
        expect(Storage::disk('public')->exists($arquivo))->toBeTrue();

        [$lado] = explode('x', $icone['sizes']);
        $gerado = $manager->decodeBinary(Storage::disk('public')->get($arquivo));
        expect($gerado->width())->toBe((int) $lado)
            ->and($gerado->height())->toBe((int) $lado);
    }
});

test('icone any preserva transparencia e maskable e opaco em branco', function () {
    Storage::fake('public');
    $empresa = pwaEmpresaComLogo();

    $manifest = $this->get('http://'.$empresa->dominio.'/manifest.webmanifest')->json();

    $manager = new ImageManager(new Driver());
    $porPurpose = collect($manifest['icons'])->mapWithKeys(fn (array $icone) => [$icone['purpose'].$icone['sizes'] => $icone]);

    $any192 = $manager->decodeBinary(Storage::disk('public')->get(str_replace('/storage/', '', $porPurpose['any192x192']['src'])));
    expect($any192->colorAt(0, 0)->alpha()->normalized())->toBe(0.0);

    $maskable = $manager->decodeBinary(Storage::disk('public')->get(str_replace('/storage/', '', $porPurpose['maskable512x512']['src'])));
    $canto = $maskable->colorAt(0, 0);
    expect($canto->alpha()->normalized())->toBe(1.0)
        ->and($canto->red()->value())->toBe(255)
        ->and($canto->green()->value())->toBe(255)
        ->and($canto->blue()->value())->toBe(255);
});

test('tenant sem logo no disco cai no padrao DeClass', function () {
    Storage::fake('public');
    $empresa = tenant([
        'dominio' => 'sem-logo.test',
        'logo_path' => 'logos-teste/nao-existe.png',
    ]);

    $manifest = $this->get('http://sem-logo.test/manifest.webmanifest')->json();

    expect($manifest['name'])->toBe('DeClass — Gestão Escolar')
        ->and($manifest['icons'][0]['src'])->toBe('/pwa/icon-192.png');
});

test('troca de logo gera icones em novas urls', function () {
    Storage::fake('public');
    $empresa = pwaEmpresaComLogo();

    $primeiro = collect($this->get('http://'.$empresa->dominio.'/manifest.webmanifest')->json('icons'))->pluck('src');

    // Nova logo em outro path — o hash do logo_path muda a URL dos icones.
    $novoPath = 'logos-teste/nova-logo.png';
    Storage::disk('public')->put($novoPath, pwaLogoPng(cor: '#993366'));
    $empresa->update(['logo_path' => $novoPath]);

    $segundo = collect($this->get('http://'.$empresa->dominio.'/manifest.webmanifest')->json('icons'))->pluck('src');

    expect($segundo->all())->not->toBe($primeiro->all());
    foreach ($segundo as $src) {
        expect(Storage::disk('public')->exists(str_replace('/storage/', '', $src)))->toBeTrue();
    }

    // Geracoes da logo anterior foram descartadas.
    foreach ($primeiro as $src) {
        expect(Storage::disk('public')->exists(str_replace('/storage/', '', $src)))->toBeFalse();
    }
});

test('nome longo e truncado no short_name', function () {
    Storage::fake('public');
    $empresa = pwaEmpresaComLogo(['nome' => 'Colégio Integrado Santa Luzia das Flores']);

    $manifest = $this->get('http://'.$empresa->dominio.'/manifest.webmanifest')->json();

    expect($manifest['name'])->toBe('Colégio Integrado Santa Luzia das Flores')
        ->and(mb_strlen($manifest['short_name']))->toBeLessThanOrEqual(24)
        ->and($manifest['short_name'])->toEndWith('…');
});

test('cor primaria invalida cai na cor padrao', function () {
    Storage::fake('public');
    $empresa = pwaEmpresaComLogo(['cor_primaria' => 'azul-marrocos']);

    $manifest = $this->get('http://'.$empresa->dominio.'/manifest.webmanifest')->json();

    expect($manifest['theme_color'])->toBe('#0a1628');
});
