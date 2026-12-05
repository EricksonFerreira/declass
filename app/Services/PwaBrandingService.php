<?php

namespace App\Services;

use App\Models\Empresa;
use App\Support\EmpresaDominio;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\ImageManager;

/**
 * Identidade visual do PWA (manifest, prompt de instalacao e
 * apple-touch-icon) resolvida pelo dominio acessado: no dominio
 * personalizado de um tenant o app instalavel carrega o nome, as
 * cores e a logo da empresa; fora dele vale a marca DeClass.
 *
 * Os icones do tenant sao gerados uma unica vez por logo (o nome do
 * arquivo carrega o hash do logo_path) e servidos do disk publico —
 * como toda upload novo, eles mudam de URL quando a logo muda, o que
 * dispensa invalidacao de cache no service worker.
 */
class PwaBrandingService
{
    public const COR_PADRAO = '#0a1628';

    /**
     * [lado do canvas, proporcao ocupada pela logo, cor de fundo].
     * Icones "any" preservam transparencia; maskable e apple sao
     * opacos em branco (o maskable pode ser cortado em circulo pelo
     * launcher e o apple-touch-icon nao aceita transparencia).
     */
    private const DIMENSOES_ICONES = [
        'any_192' => [192, 0.92, 'rgba(255, 255, 255, 0)'],
        'any_512' => [512, 0.92, 'rgba(255, 255, 255, 0)'],
        'maskable_512' => [512, 0.6, '#ffffff'],
        'apple_180' => [180, 0.8, '#ffffff'],
    ];

    /**
     * Identidade do app para o host: nome, cor, icone do banner de
     * instalacao, apple-touch-icon e a lista de icones do manifest.
     */
    public function identidadeParaHost(?string $host): array
    {
        $empresa = EmpresaDominio::porHost($host);
        $icones = $empresa ? $this->iconesEmpresa($empresa) : null;

        if (! $empresa || ! $icones) {
            return $this->identidadePadrao();
        }

        $nome = trim((string) $empresa->nome) ?: 'DeClass';

        return [
            'nome' => $nome,
            'nome_curto' => $this->nomeCurto($nome),
            'cor' => $this->corValida($empresa->cor_primaria) ?: self::COR_PADRAO,
            'icone_192' => $icones['any_192'],
            'apple_touch' => $icones['apple_180'],
            'icons' => [
                ['src' => $icones['any_192'], 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => $icones['any_512'], 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => $icones['maskable_512'], 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];
    }

    /**
     * Manifest completo servido em /manifest.webmanifest.
     */
    public function manifestParaHost(?string $host): array
    {
        $identidade = $this->identidadeParaHost($host);

        return [
            'name' => $identidade['nome'],
            'short_name' => $identidade['nome_curto'],
            'description' => 'Portal da escola, da família e do professor: mensalidades, boletim, avisos e diário de classe.',
            'start_url' => '/portal',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => $identidade['cor'],
            'theme_color' => $identidade['cor'],
            'orientation' => 'portrait-primary',
            'lang' => 'pt-BR',
            'categories' => ['education', 'productivity'],
            'icons' => $identidade['icons'],
        ];
    }

    private function identidadePadrao(): array
    {
        return [
            'nome' => 'DeClass — Gestão Escolar',
            'nome_curto' => 'DeClass',
            'cor' => self::COR_PADRAO,
            'icone_192' => '/pwa/icon-192.png',
            'apple_touch' => '/pwa/icon-192.png',
            'icons' => [
                ['src' => '/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];
    }

    /**
     * Icones do tenant em URL publica, gerando-os na primeira vez —
     * ou null quando nao ha logo utilizavel (fallback para a marca
     * DeClass fica a cargo do chamador).
     */
    private function iconesEmpresa(Empresa $empresa): ?array
    {
        $logoPath = trim((string) ($empresa->logo_path ?? ''));
        $disk = Storage::disk('public');

        if ($logoPath === '' || ! $disk->exists($logoPath)) {
            return null;
        }

        $hash = substr(md5($logoPath), 0, 10);
        $prefixo = "pwa-icons/empresa-{$empresa->id}-{$hash}";

        $arquivos = [
            'any_192' => "{$prefixo}-any-192.png",
            'any_512' => "{$prefixo}-any-512.png",
            'maskable_512' => "{$prefixo}-maskable-512.png",
            'apple_180' => "{$prefixo}-apple-180.png",
        ];

        $completos = ! collect($arquivos)->contains(fn (string $arquivo) => ! $disk->exists($arquivo));

        if (! $completos) {
            if (! $this->gerarIcones($disk, $logoPath, $arquivos)) {
                return null;
            }

            $this->limparIconesAntigos($disk, $empresa, $arquivos);
        }

        // URL root-relative: Storage::url() embute o APP_URL absoluto, o que
        // apontaria os icones para o dominio central da plataforma quando o
        // manifest e acessado pelo dominio do tenant — icones de manifest
        // precisam ser same-origin com o app instalado.
        return array_map(fn (string $arquivo) => $this->urlRelativa($disk, $arquivo), $arquivos);
    }

    private function urlRelativa($disk, string $arquivo): string
    {
        $url = $disk->url($arquivo);

        return parse_url($url, PHP_URL_PATH) ?: $url;
    }

    private function gerarIcones($disk, string $logoPath, array $arquivos): bool
    {
        try {
            $manager = new ImageManager(new Driver());
            $logo = $manager->decodeBinary($disk->get($logoPath))->orient();

            foreach (self::DIMENSOES_ICONES as $chave => [$lado, $proporcao, $fundo]) {
                $interno = max(1, (int) round($lado * $proporcao));

                $icone = clone $logo;
                $icone->scale($interno, $interno);
                $icone->resizeCanvas($lado, $lado, $fundo);

                $disk->put($arquivos[$chave], (string) $icone->encode(new PngEncoder()));
            }

            return true;
        } catch (\Throwable $e) {
            Log::notice('PwaBranding: falha ao gerar icones do tenant', [
                'logo' => $logoPath,
                'erro' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Descarta geracoes de logos anteriores do tenant — os arquivos
     * vigentes (hash do logo_path atual) sao preservados.
     */
    private function limparIconesAntigos($disk, Empresa $empresa, array $arquivosVigentes): void
    {
        $prefixoEmpresa = "pwa-icons/empresa-{$empresa->id}-";

        foreach ($disk->files('pwa-icons') as $arquivo) {
            if (str_starts_with($arquivo, $prefixoEmpresa) && ! in_array($arquivo, $arquivosVigentes, true)) {
                $disk->delete($arquivo);
            }
        }
    }

    private function nomeCurto(string $nome): string
    {
        return mb_strlen($nome) > 24 ? rtrim(mb_substr($nome, 0, 23)).'…' : $nome;
    }

    private function corValida(?string $cor): ?string
    {
        $cor = trim((string) $cor);

        return preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $cor) ? $cor : null;
    }
}
